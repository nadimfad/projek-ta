<?php

namespace Tests\Feature;

use App\Http\Middleware\RoleMiddleware;
use App\Models\Dosen;
use App\Models\Kegiatan;
use App\Models\Laporan;
use App\Models\User;
use App\Services\AcademicSubmissionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReportWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        $this->artisan('migrate', ['--database' => 'sqlite']);
        $this->withoutVite();
    }

    public function test_dashboard_requires_an_authorized_active_role_after_login(): void
    {
        $this->assertSame(RoleMiddleware::class, app('router')->getMiddleware()['role']);
        $this->get('/dashboard')->assertRedirect(route('login'));

        // The dashboard uses MySQL date functions; provide them only on the in-memory connection.
        $pdo = DB::connection()->getPdo();
        $pdo->sqliteCreateFunction('YEAR', fn ($date) => (int) substr($date, 0, 4), 1);
        $pdo->sqliteCreateFunction('MONTH', fn ($date) => (int) substr($date, 5, 2), 1);

        $password = \Illuminate\Support\Str::random(24);
        $admin = User::create(['username' => 'operator', 'password' => Hash::make($password), 'role' => 'admin']);
        $this->post('/login', ['username' => $admin->username, 'password' => $password])
            ->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertOk()->assertViewIs('admin.dashboard');

        foreach (['kajur', 'dosen'] as $role) {
            $user = User::create(['username' => $role, 'password' => Hash::make($password), 'role' => $role]);
            $this->actingAs($user)->withSession(['active_role' => $role]);
            if ($role === 'kajur') {
                $this->get('/dashboard')->assertOk()->assertViewIs('admin.dashboard');
                $this->get('/admin/users')->assertForbidden();
                $this->withSession(['active_role' => 'dosen']);
            }
            $this->get('/dashboard')->assertForbidden();
        }
    }

    public function test_inactive_accounts_cannot_login_and_history_is_preserved(): void
    {
        foreach (['dosen', 'kajur'] as $role) {
            $user = User::create(['username' => $role, 'password' => Hash::make('test-pass'), 'role' => $role]);
            $dosen = Dosen::create(['nip' => $user->username, 'nama' => $role, 'email' => "$role@example.test", 'status' => 'non_aktif']);
            $report = $this->report($dosen, '2026-05-20');
            $this->from('/login')->post('/login', ['username' => $dosen->email, 'password' => 'test-pass'])
                ->assertRedirect('/login')->assertSessionHasErrors('account_status');
            $this->assertGuest();
            $this->get('/login')->assertSee('Akun Anda sedang dinonaktifkan');
            $this->assertDatabaseHas('laporans', ['id_laporan' => $report->id_laporan]);
            $this->post('/login', ['username' => $user->username, 'password' => 'wrong'])
                ->assertSessionHasErrors('username')->assertSessionDoesntHaveErrors('account_status');
        }
    }

    public function test_report_date_filter_includes_both_endpoints_for_both_roles(): void
    {
        $dosen = Dosen::create(['nip' => '123', 'nama' => 'Dosen', 'email' => 'test@example.test']);
        foreach (['19', '20', '30', '31'] as $day) {
            $this->report($dosen, '2026-05-'.$day);
        }
        foreach (['admin', 'kajur'] as $role) {
            $user = User::create(['username' => $role, 'role' => $role, 'password' => Hash::make('test-pass')]);
            $this->actingAs($user)->get('/admin/laporan?date_from=2026-05-20&date_to=2026-05-30')
                ->assertOk()->assertViewHas('laporans', fn ($rows) => $rows->pluck('tanggal_kegiatan')->sort()->values()->all() === ['2026-05-20', '2026-05-30'])
                ->assertDontSee('Catatan lama');
            $this->get('/admin/laporan')->assertViewHas('laporans', fn ($rows) => $rows->total() === 4);
        }
    }

    public function test_schedule_includes_previous_month_only_within_24_hours(): void
    {
        CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-01 09:00:00', 'Asia/Jakarta'));
        try {
            config(['services.academic_submission.url' => 'https://academic.test', 'services.academic_submission.key' => 'test']);
            $times = ['2026-11-30 08:59:59', '2026-11-30 09:00:00', '2026-12-31 23:59:59', '2027-01-01 00:00:00'];
            Http::fake(['*' => Http::response(['data' => [[
                'name' => 'Mahasiswa', 'submissions' => array_map(fn ($time) => ['type' => 'proposal', 'schedule' => $time], $times),
            ]]])]);
            $rows = app(AcademicSubmissionService::class)->search();
            $this->assertSame(['2026-11-30T09:00:00+07:00', '2026-12-31T23:59:59+07:00'], array_column($rows, 'jadwal_seminar'));
            Http::assertSent(fn ($request) => $request['start_time'] === $times[1] && $request['end_time'] === $times[2]);
        } finally {
            CarbonImmutable::setTestNow();
        }
    }

    public function test_details_show_the_selected_schedule_for_all_roles_not_the_submission_time(): void
    {
        Storage::fake('public');
        $dosen = Dosen::create(['nip' => '321', 'nama' => 'Pelapor', 'email' => 'pelapor@example.test']);
        $user = User::create(['username' => $dosen->nip, 'role' => 'dosen', 'password' => Hash::make('test-pass')]);
        $legacy = $this->report($dosen, '2026-12-01');
        $this->actingAs($user)->post('/laporan', [
            'id_kegiatan' => $legacy->id_kegiatan, 'nama_mahasiswa' => 'Mahasiswa', 'nim_mahasiswa' => '101',
            'bentuk_gratifikasi' => 'Barang', 'jadwal_seminar' => '2026-12-02T08:45:00+07:00',
            'fotos' => [UploadedFile::fake()->image('bukti.jpg')],
        ])->assertRedirect('/laporan')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('laporans', ['tanggal_kegiatan' => '2026-12-02', 'jam_seminar' => '08:45:00']);
        $this->get('/history')->assertOk()->assertSee('2026-12-02, 08:45 WIB')->assertSee('2026-12-01, jam belum tercatat');
        foreach (['admin', 'kajur'] as $role) {
            $viewer = User::create(['username' => $role, 'role' => $role, 'password' => Hash::make('test-pass')]);
            $this->actingAs($viewer)->get('/admin/laporan')
                ->assertOk()->assertSee('2026-12-02, 08:45 WIB')->assertSee('2026-12-01, jam belum tercatat');
        }
    }

    private function report(Dosen $dosen, string $date): Laporan
    {
        return Laporan::create([
            'id_dosen' => $dosen->id_dosen, 'id_kegiatan' => Kegiatan::firstOrCreate(['jenis_kegiatan' => 'Seminar Proposal'])->id_kegiatan,
            'nama_mahasiswa' => 'Mahasiswa', 'nim_mahasiswa' => '123', 'bentuk_gratifikasi' => 'Barang',
            'tanggal_kegiatan' => $date, 'keterangan' => 'Catatan lama',
        ]);
    }
}
