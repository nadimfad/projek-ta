@extends('admin.layout')

@section('title', 'Seluruh Laporan')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Seluruh Laporan Dosen</h2>
            <p class="text-sm text-gray-400 mt-1">Semua laporan yang dikirim oleh dosen tersimpan di halaman ini.</p>
        </div>

        <form method="GET" action="{{ route('admin.laporan.index') }}" class="flex flex-wrap items-end gap-3">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari laporan..." class="w-full md:w-[260px] rounded-lg border-gray-200 text-sm shadow-sm">

            <select name="id_kegiatan" class="border-gray-200 rounded-lg shadow-sm text-sm">
                <option value="">Semua Kegiatan</option>
                @foreach($kegiatans as $kegiatan)
                    <option value="{{ $kegiatan->id_kegiatan }}" {{ request('id_kegiatan') == $kegiatan->id_kegiatan ? 'selected' : '' }}>
                        {{ $kegiatan->jenis_kegiatan }}
                    </option>
                @endforeach
            </select>

            @include('admin.partials.filter-rentang-tanggal')
            <button class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-blue-700 transition">Filter</button>
            <a href="{{ route('admin.laporan.index') }}" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-50">Reset</a>
        </form>
        @foreach (['date_from', 'date_to'] as $field)
            @error($field)<p role="alert" class="text-sm text-red-600">{{ $message }}</p>@enderror
        @endforeach
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div>
            <table class="w-full table-fixed text-xs text-center xl:text-sm">
                <thead class="bg-gray-50 text-gray-400 uppercase text-[11px] tracking-widest">
                    <tr>
                        <th class="w-[20%] px-2 py-4 text-center font-semibold">Dosen</th>
                        <th class="w-[16%] px-2 py-4 text-center font-semibold">Mahasiswa</th>
                        <th class="w-[10%] px-2 py-4 text-center font-semibold">NIM</th>
                        <th class="w-[22%] px-2 py-4 text-center font-semibold">Kegiatan</th>
                        <th class="w-[15%] px-2 py-4 text-center font-semibold">Bentuk</th>
                        <th class="w-[10%] px-2 py-4 text-center font-semibold">Tanggal</th>
                        <th class="w-[7%] px-2 py-4 text-center font-semibold">Detail</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-50">
                    @forelse($laporans as $laporan)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-2 py-4 font-semibold text-gray-700 align-middle">
                            <p class="truncate" title="{{ $laporan->dosen?->nama ?? '-' }}">{{ $laporan->dosen?->nama ?? '-' }}</p>
                        </td>
                        <td class="px-2 py-4 text-gray-500 align-middle">
                            <p class="truncate" title="{{ $laporan->nama_mahasiswa }}">{{ $laporan->nama_mahasiswa }}</p>
                        </td>
                        <td class="px-2 py-4 text-gray-500 align-middle">
                            <p class="truncate" title="{{ $laporan->nim_mahasiswa }}">{{ $laporan->nim_mahasiswa }}</p>
                        </td>
                        <td class="px-2 py-4 align-middle">
                            @php
                                $jenisKegiatan = $laporan->kegiatan?->jenis_kegiatan;
                                $warnaKegiatan = match ($jenisKegiatan) {
                                    'Seminar Kerja Praktek' => 'bg-blue-100 text-blue-700',
                                    'Seminar Proposal' => 'bg-green-100 text-green-700',
                                    'Seminar Hasil/Sidang Tertutup' => 'bg-yellow-100 text-yellow-700',
                                    'Seminar Akhir/Sidang Terbuka' => 'bg-red-100 text-red-700',
                                    default => 'bg-gray-100 text-gray-600',
                                };
                            @endphp
                            <span class="inline-flex max-w-full justify-center whitespace-normal break-words rounded-lg px-2 py-1 text-[10px] font-bold uppercase tracking-wide leading-snug {{ $warnaKegiatan }}">
                                {{ $jenisKegiatan ?? '-' }}
                            </span>
                        </td>
                        <td class="px-2 py-4 text-gray-500 align-middle">
                            <p class="truncate" title="{{ $laporan->bentuk_gratifikasi }}">{{ $laporan->bentuk_gratifikasi }}</p>
                        </td>
                        <td class="whitespace-nowrap px-2 py-4 text-gray-400 align-middle">{{ $laporan->tanggal_kegiatan }}</td>
                        <td class="px-2 py-4 align-middle">
                            @php
                                $detailData = [
                                    'dosen' => $laporan->dosen?->nama ?? '-',
                                    'mahasiswa' => $laporan->nama_mahasiswa,
                                    'nim' => $laporan->nim_mahasiswa,
                                    'kegiatan' => $laporan->kegiatan?->jenis_kegiatan ?? '-',
                                    'bentuk' => $laporan->bentuk_gratifikasi,
                                    'tanggal' => $laporan->jadwal_detail,
                                    'fotos' => $laporan->buktiLaporans
                                        ->whereNotNull('file_path')
                                        ->map(fn ($bukti) => asset('storage/'.$bukti->file_path))
                                        ->values(),
                                ];
                            @endphp
                            <button type="button"
                                data-detail='@json($detailData)'
                                onclick="openDetailModal(JSON.parse(this.dataset.detail))"
                                class="rounded-lg bg-blue-50 px-2 py-2 text-[11px] font-bold text-blue-700 hover:bg-blue-100 transition">
                                Detail
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-12 text-gray-400">Belum ada laporan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($laporans->hasPages())
            <div class="flex flex-col gap-4 border-t border-gray-100 px-5 py-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-medium text-gray-500">
                    Menampilkan {{ $laporans->firstItem() }}-{{ $laporans->lastItem() }} dari {{ $laporans->total() }} data
                </p>

                <div class="flex items-center justify-center gap-2">
                    @if ($laporans->onFirstPage())
                        <span class="rounded-xl border border-gray-200 bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-400">
                            Sebelumnya
                        </span>
                    @else
                        <a href="{{ $laporans->previousPageUrl() }}" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-600 shadow-sm transition hover:border-blue-200 hover:bg-blue-50 hover:text-blue-700">
                            Sebelumnya
                        </a>
                    @endif

                    <span class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white shadow-sm">
                        {{ $laporans->currentPage() }} / {{ $laporans->lastPage() }}
                    </span>

                    @if ($laporans->hasMorePages())
                        <a href="{{ $laporans->nextPageUrl() }}" class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-2 text-sm font-semibold text-blue-700 shadow-sm transition hover:bg-blue-600 hover:text-white">
                            Selanjutnya
                        </a>
                    @else
                        <span class="rounded-xl border border-gray-200 bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-400">
                            Selanjutnya
                        </span>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>

<div id="photoModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-black/70 p-4">
    <div class="relative max-h-[90vh] w-full max-w-4xl">
        <button type="button" onclick="closePhotoModal()" class="absolute -top-10 right-0 rounded-lg bg-white/90 px-3 py-1 text-sm font-semibold text-gray-700 hover:bg-white">
            Tutup
        </button>
        <img id="photoModalImage" src="" alt="Preview foto gratifikasi" class="max-h-[90vh] w-full rounded-2xl object-contain bg-white shadow-2xl">
    </div>
</div>

<div id="detailModal" role="dialog" aria-modal="true" aria-labelledby="detailTitle" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-3 sm:p-6">
    <div class="flex max-h-[90dvh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
        <header class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
            <h3 id="detailTitle" class="text-lg font-bold text-gray-800">Detail Laporan</h3>
            <button type="button" onclick="closeDetailModal()" class="rounded-lg p-2 text-gray-500 hover:bg-gray-100" aria-label="Tutup detail laporan" title="Tutup">
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </header>
        <div class="min-h-0 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
            <section class="border-l-4 border-blue-600 pl-3">
                <h4 id="detailKegiatan" class="break-words font-bold text-gray-800"></h4>
                <p id="detailTanggal" class="mt-1 text-sm text-gray-600"></p>
            </section>
            <dl class="grid grid-cols-1 gap-x-5 gap-y-4 border-y border-gray-100 py-4 text-sm sm:grid-cols-2">
                @foreach (['Dosen' => 'Dosen pelapor', 'Bentuk' => 'Bentuk gratifikasi', 'Mahasiswa' => 'Mahasiswa', 'Nim' => 'NIM'] as $id => $label)
                    <div class="min-w-0">
                        <dt class="text-gray-500">{{ $label }}</dt>
                        <dd id="detail{{ $id }}" class="mt-1 font-semibold text-gray-800 [overflow-wrap:anywhere]"></dd>
                    </div>
                @endforeach
            </dl>
            <section>
                <h4 class="text-sm font-semibold text-gray-700">Bukti foto</h4>
                <div id="detailFotos" class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-4"></div>
            </section>
        </div>
    </div>
</div>

<script>
    const detailModal = document.getElementById('detailModal');
    const photoModal = document.getElementById('photoModal');
    const photoModalImage = document.getElementById('photoModalImage');

    function openPhotoModal(src) {
        photoModalImage.src = src;
        photoModal.classList.remove('hidden');
        photoModal.classList.add('flex');
    }

    function closePhotoModal() {
        photoModal.classList.add('hidden');
        photoModal.classList.remove('flex');
        photoModalImage.src = '';
    }

    function openDetailModal(data) {
        document.getElementById('detailDosen').innerText = data.dosen;
        document.getElementById('detailMahasiswa').innerText = data.mahasiswa;
        document.getElementById('detailNim').innerText = data.nim;
        document.getElementById('detailKegiatan').innerText = data.kegiatan;
        document.getElementById('detailTanggal').innerText = data.tanggal;
        document.getElementById('detailBentuk').innerText = data.bentuk;

        const fotos = document.getElementById('detailFotos');
        fotos.innerHTML = '';

        if (data.fotos.length === 0) {
            fotos.innerHTML = '<p class="col-span-full text-sm text-gray-400">Tidak ada foto.</p>';
        } else {
            data.fotos.forEach((src) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'block overflow-hidden rounded-xl border border-gray-200 bg-white hover:ring-2 hover:ring-blue-400 transition';
                button.innerHTML = `<img src="${src}" alt="Foto laporan" class="h-32 w-full object-cover">`;
                button.addEventListener('click', () => openPhotoModal(src));
                fotos.appendChild(button);
            });
        }

        detailModal.classList.remove('hidden');
        detailModal.classList.add('flex');
    }

    function closeDetailModal() {
        detailModal.classList.add('hidden');
        detailModal.classList.remove('flex');
    }

    detailModal.addEventListener('click', function (event) {
        if (event.target === detailModal) {
            closeDetailModal();
        }
    });

    photoModal.addEventListener('click', function (event) {
        if (event.target === photoModal) {
            closePhotoModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            if (!photoModal.classList.contains('hidden')) {
                closePhotoModal();
                return;
            }

            if (!detailModal.classList.contains('hidden')) {
                closeDetailModal();
            }
        }
    });
</script>
@endsection
