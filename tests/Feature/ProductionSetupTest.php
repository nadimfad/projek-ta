<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Dosen;
use App\Models\Kegiatan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\MasterKegiatanSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductionSetupTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        $this->artisan('migrate', ['--database' => 'sqlite'])->assertSuccessful();
    }

    public function test_both_seeders_only_add_missing_master_data(): void
    {
        $existing = Kegiatan::create(['jenis_kegiatan' => 'Seminar Proposal', 'deskripsi' => 'Deskripsi kampus']);
        Kegiatan::create(['jenis_kegiatan' => 'Kegiatan lain', 'deskripsi' => 'Tetap ada']);
        $this->seed(MasterKegiatanSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('kegiatans', 5);
        foreach (['Seminar Kerja Praktek', 'Seminar Proposal', 'Seminar Hasil/Sidang Tertutup', 'Seminar Akhir/Sidang Terbuka', 'Kegiatan lain'] as $jenis) {
            $this->assertDatabaseHas('kegiatans', ['jenis_kegiatan' => $jenis]);
        }
        $this->assertSame('Deskripsi kampus', $existing->fresh()->deskripsi);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('admins', 0);
    }

    public function test_new_admin_can_login_and_cannot_be_overwritten(): void
    {
        $password = Str::random(8);
        $this->identity()->expectsQuestion('Password (minimal 8 karakter)', $password)
            ->expectsQuestion('Konfirmasi password', $password)->assertSuccessful();

        $user = User::where('username', 'pengelola')->firstOrFail();
        $hash = $user->password;
        $this->assertSame('admin', $user->role);
        $this->assertSame('pengelola@example.test', $user->admin->email);
        $this->assertTrue(Hash::check($password, $hash));
        $this->assertTrue(Hash::check($password, $user->admin->password));
        $this->post('/login', ['username' => $user->username, 'password' => $password])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $this->identity(email: 'other@example.test')->assertFailed();
        $this->identity('other')->assertFailed();
        $this->seed(DatabaseSeeder::class);
        $this->assertSame($hash, $user->fresh()->password);
        $this->assertSame($hash, $user->admin()->firstOrFail()->password);
        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('admins', 1);
    }

    public function test_seven_character_password_is_rejected_without_creating_an_account(): void
    {
        $this->identity()->expectsQuestion('Password (minimal 8 karakter)', Str::random(7))
            ->expectsOutput('Password harus minimal 8 karakter dan maksimal 72 byte.')
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('admins', 0);
    }

    public function test_failed_confirmation_and_existing_lecturer_identities_create_no_records(): void
    {
        $this->identity()->expectsQuestion('Password (minimal 8 karakter)', Str::random(32))
            ->expectsQuestion('Konfirmasi password', Str::random(32))->assertFailed();
        Dosen::create(['nip' => '123456', 'nama' => 'Dosen', 'email' => 'dosen@example.test']);
        $this->identity('123456')->assertFailed();
        $this->identity(email: 'dosen@example.test')->assertFailed();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('admins', 0);
    }

    public function test_profile_insert_conflict_rolls_back_login_account(): void
    {
        $other = Admin::create(['username_admin' => 'lain', 'email' => 'lain@example.test', 'password' => Hash::make(Str::random(32))]);
        Admin::creating(function (Admin $admin) use ($other) {
            $admin->id_admin = $other->id_admin;
        });
        $password = Str::random(32);
        $this->identity()->expectsQuestion('Password (minimal 8 karakter)', $password)
            ->expectsQuestion('Konfirmasi password', $password)->assertFailed();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('admins', 1);
    }

    private function identity(string $username = 'pengelola', string $email = 'pengelola@example.test')
    {
        return $this->artisan('sigap:create-admin')
            ->expectsQuestion('Username (juga nama tampilan admin)', $username)
            ->expectsQuestion('Email admin', $email);
    }
}
