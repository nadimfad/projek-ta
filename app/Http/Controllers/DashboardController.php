<?php

namespace App\Http\Controllers;

use App\Models\Dosen;
use App\Models\Kegiatan;
use App\Models\Laporan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $totalLaporan = Laporan::count();
        $laporanMingguIni = Laporan::whereBetween('tanggal_kegiatan', [
            now()->startOfWeek()->toDateString(),
            now()->endOfWeek()->toDateString(),
        ])->count();
        $laporanBulanIni = Laporan::whereBetween('tanggal_kegiatan', [
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
        ])->count();
        $totalDosenPelapor = Laporan::whereNotNull('id_dosen')->distinct('id_dosen')->count('id_dosen');

        $currentMonth = CarbonImmutable::now('Asia/Jakarta')->startOfMonth();
        $startMonth = $currentMonth->subMonths(11);
        // The semester cycle starts in February and repeats every six months.
        $monthsIntoSemester = ($currentMonth->month + 4) % 6;
        $currentSemester = $currentMonth->subMonths($monthsIntoSemester);
        $firstSemester = $currentSemester->subMonths(30);

        $monthly = Laporan::select(
            DB::raw('YEAR(tanggal_kegiatan) as tahun'),
            DB::raw('MONTH(tanggal_kegiatan) as bulan'),
            DB::raw('COUNT(*) as total')
        )
            ->whereBetween('tanggal_kegiatan', [
                $firstSemester->toDateString(),
                $currentSemester->addMonths(5)->endOfMonth()->toDateString(),
            ])
            ->groupBy('tahun', 'bulan')
            ->get()
            ->keyBy(fn ($item) => $item->tahun.'-'.str_pad($item->bulan, 2, '0', STR_PAD_LEFT));

        $labelBulanan = [];
        $dataBulanan = [];

        for ($i = 0; $i < 12; $i++) {
            $month = $startMonth->addMonths($i);
            $key = $month->format('Y-m');

            $labelBulanan[] = $month->translatedFormat('M Y');
            $dataBulanan[] = $monthly[$key]->total ?? 0;
        }

        $labelSemester = [];
        $dataSemester = [];

        for ($i = 0; $i < 6; $i++) {
            $start = $firstSemester->addMonths($i * 6);
            $end = $start->addMonths(5);
            $labelSemester[] = $start->month === 8
                ? ['Gasal', "Agu {$start->year} - Jan {$end->year}"]
                : ['Genap', "Feb - Jul {$start->year}"];

            $total = 0;
            for ($month = $start; $month <= $end; $month = $month->addMonth()) {
                $total += $monthly[$month->format('Y-m')]->total ?? 0;
            }
            $dataSemester[] = $total;
        }

        $laporanTerbaru = Laporan::with(['dosen', 'kegiatan', 'buktiLaporans'])
            ->latest()
            ->take(10)
            ->get();

        $dosenPelapor = Dosen::withCount('laporans')
            ->orderByDesc('laporans_count')
            ->orderBy('nama')
            ->paginate(5, ['*'], 'dosen_page')
            ->withQueryString();

        $userCounts = User::selectRaw('role, COUNT(*) as total')->groupBy('role')->pluck('total', 'role');
        $totalAdmin = $userCounts->get('admin', 0);
        $totalDosen = $userCounts->get('dosen', 0);
        $totalKajur = $userCounts->get('kajur', 0);
        $totalPengguna = $userCounts->sum();
        $totalDosenAktif = Dosen::where('status', 'aktif')->count();
        $totalDosenNonAktif = Dosen::where('status', 'non_aktif')->count();
        $totalDosenCuti = Dosen::where('status', 'cuti')->count();

        return view('admin.dashboard', compact(
            'totalLaporan',
            'laporanMingguIni',
            'laporanBulanIni',
            'totalDosenPelapor',
            'labelBulanan',
            'dataBulanan',
            'labelSemester',
            'dataSemester',
            'laporanTerbaru',
            'dosenPelapor',
            'totalAdmin',
            'totalDosen',
            'totalKajur',
            'totalPengguna',
            'totalDosenAktif',
            'totalDosenNonAktif',
            'totalDosenCuti'
        ));
    }

    public function statistik(Request $request): View
    {
        $request->validate([
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        $query = Laporan::query();

        if ($request->id_kegiatan) {
            $query->where('laporans.id_kegiatan', $request->id_kegiatan);
        }

        $query = $this->applyDashboardDateFilter($query, $request);

        $totalLaporan = (clone $query)->count();
        $totalDosen = Dosen::count();
        $totalKegiatan = Kegiatan::count();

        $kegiatanChart = (clone $query)
            ->join('kegiatans', 'laporans.id_kegiatan', '=', 'kegiatans.id_kegiatan')
            ->select('kegiatans.jenis_kegiatan', DB::raw('COUNT(*) as total'))
            ->groupBy('kegiatans.jenis_kegiatan')
            ->get();

        $labelKegiatan = $kegiatanChart->pluck('jenis_kegiatan');
        $dataKegiatan = $kegiatanChart->pluck('total');

        $dosenChart = (clone $query)
            ->join('dosens', 'laporans.id_dosen', '=', 'dosens.id_dosen')
            ->select('dosens.nama', DB::raw('COUNT(*) as total'))
            ->groupBy('dosens.id_dosen', 'dosens.nama')
            ->orderByDesc('total')
            ->take(8)
            ->get();

        $labelDosen = $dosenChart->pluck('nama');
        $dataDosen = $dosenChart->pluck('total');

        $hariChart = (clone $query)->select(
            DB::raw('DAYOFWEEK(tanggal_kegiatan) as hari'),
            DB::raw('COUNT(*) as total')
        )
            ->whereRaw('DAYOFWEEK(tanggal_kegiatan) BETWEEN 2 AND 6')
            ->groupBy('hari')
            ->get()
            ->keyBy('hari');

        $labelHari = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];
        $dataHari = [];

        for ($i = 2; $i <= 6; $i++) {
            $dataHari[] = $hariChart[$i]->total ?? 0;
        }

        $bentukGratifikasiChart = (clone $query)
            ->whereNotNull('bentuk_gratifikasi')
            ->where('bentuk_gratifikasi', '!=', '')
            ->select('bentuk_gratifikasi', DB::raw('COUNT(*) as total'))
            ->groupBy('bentuk_gratifikasi')
            ->orderByDesc('total')
            ->take(8)
            ->get();

        $labelBentukGratifikasi = $bentukGratifikasiChart->pluck('bentuk_gratifikasi');
        $dataBentukGratifikasi = $bentukGratifikasiChart->pluck('total');
        $kegiatans = Kegiatan::orderBy('jenis_kegiatan')->get();

        return view('admin.statistik', compact(
            'totalLaporan',
            'totalDosen',
            'totalKegiatan',
            'labelKegiatan',
            'dataKegiatan',
            'labelDosen',
            'dataDosen',
            'labelHari',
            'dataHari',
            'labelBentukGratifikasi',
            'dataBentukGratifikasi',
            'kegiatans'
        ));
    }

    public function dosenPelapor(Request $request): View
    {
        $dosenPelapor = Dosen::withCount('laporans')
            ->orderByDesc('laporans_count')
            ->orderBy('nama')
            ->paginate(5, ['*'], 'dosen_page')
            ->withQueryString();

        return view('admin.partials.dosen-pelapor', compact('dosenPelapor'));
    }

    private function applyDashboardDateFilter($query, Request $request)
    {
        if ($request->filled('date_from')) {
            $query->whereDate('tanggal_kegiatan', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('tanggal_kegiatan', '<=', $request->date_to);
        }

        return $query;
    }

    public function getData(Request $request)
    {
        $query = Laporan::query();

        if ($request->id_kegiatan) {
            $query->where('laporans.id_kegiatan', $request->id_kegiatan);
        }

        $monthly = (clone $query)->select(
            DB::raw('MONTH(tanggal_kegiatan) as bulan'),
            DB::raw('COUNT(*) as total')
        )
            ->groupBy('bulan')
            ->orderBy('bulan')
            ->get();

        $dataBulanan = array_fill(0, 12, 0);

        foreach ($monthly as $item) {
            $dataBulanan[$item->bulan - 1] = $item->total;
        }

        $kegiatanChart = (clone $query)
            ->join('kegiatans', 'laporans.id_kegiatan', '=', 'kegiatans.id_kegiatan')
            ->select('kegiatans.jenis_kegiatan', DB::raw('COUNT(*) as total'))
            ->groupBy('kegiatans.jenis_kegiatan')
            ->get();

        return response()->json([
            'total' => (clone $query)->count(),
            'latest' => (clone $query)->with(['dosen', 'kegiatan'])->latest()->take(10)->get(),
            'dataBulanan' => $dataBulanan,
            'labelKegiatan' => $kegiatanChart->pluck('jenis_kegiatan'),
            'dataKegiatan' => $kegiatanChart->pluck('total'),
        ]);
    }
}
