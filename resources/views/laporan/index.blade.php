@extends('laporan.layout')

@section('title', 'Laporan Saya')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-800">Daftar Laporan Saya</h2>
            <p class="text-slate-500 mt-1">Pantau laporan yang pernah Anda kirim.</p>
        </div>

        <div>
            <button type="button" onclick="openCreateReportModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-semibold hover:bg-blue-700 transition">
                Tambah Laporan
            </button>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="space-y-3 p-4 md:hidden">
            @forelse($laporans as $laporan)
                @php
                    $jenisKegiatanMobile = $laporan->kegiatan?->jenis_kegiatan;
                    $warnaKegiatanMobile = match ($jenisKegiatanMobile) {
                        'Seminar Kerja Praktek' => 'bg-blue-100 text-blue-700',
                        'Seminar Proposal' => 'bg-green-100 text-green-700',
                        'Seminar Hasil/Sidang Tertutup' => 'bg-yellow-100 text-yellow-700',
                        'Seminar Akhir/Sidang Terbuka' => 'bg-red-100 text-red-700',
                        default => 'bg-gray-100 text-gray-600',
                    };
                @endphp
                <div class="rounded-2xl border border-slate-100 bg-slate-50 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="truncate font-bold text-slate-800">{{ $laporan->nama_mahasiswa }}</p>
                            <p class="mt-1 text-xs font-medium text-slate-400">{{ $laporan->nim_mahasiswa }}</p>
                        </div>
                        <p class="whitespace-nowrap text-xs font-medium text-slate-400">{{ $laporan->tanggal_kegiatan }}</p>
                    </div>

                    <div class="mt-4">
                        <span class="inline-flex max-w-full whitespace-normal break-words rounded-lg px-2 py-1 text-[10px] font-bold uppercase leading-snug tracking-wide {{ $warnaKegiatanMobile }}">
                            {{ $jenisKegiatanMobile ?? '-' }}
                        </span>
                    </div>

                    <div class="mt-4 flex items-end justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-wide text-slate-400">Bentuk Gratifikasi</p>
                            <p class="mt-1 truncate text-sm text-slate-600">{{ $laporan->bentuk_gratifikasi }}</p>
                        </div>
                        <div class="flex shrink-0 gap-2">
                            @forelse($laporan->buktiLaporans->whereNotNull('file_path')->take(2) as $bukti)
                                <button type="button"
                                    onclick="openPhotoModal('{{ asset('storage/'.$bukti->file_path) }}')"
                                    class="h-10 w-10 overflow-hidden rounded-lg border border-slate-200 bg-white transition hover:ring-2 hover:ring-blue-400">
                                    <img src="{{ asset('storage/'.$bukti->file_path) }}" alt="Foto gratifikasi" class="h-full w-full object-cover">
                                </button>
                            @empty
                                <span class="text-sm text-slate-300">-</span>
                            @endforelse
                        </div>
                    </div>
                </div>
            @empty
                <p class="py-8 text-center text-sm text-slate-400">Belum ada laporan.</p>
            @endforelse
        </div>

        <div class="hidden overflow-x-auto md:block">
            <table class="w-full min-w-[820px] text-sm text-center">
                <thead class="bg-gray-50 text-gray-400 uppercase text-[11px] tracking-widest">
                    <tr>
                        <th class="px-6 py-4 text-center font-semibold">Mahasiswa</th>
                        <th class="px-6 py-4 text-center font-semibold">NIM</th>
                        <th class="px-6 py-4 text-center font-semibold">Kegiatan</th>
                        <th class="px-6 py-4 text-center font-semibold">Bentuk Gratifikasi</th>
                        <th class="px-6 py-4 text-center font-semibold">Foto</th>
                        <th class="px-6 py-4 text-center font-semibold">Tanggal</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-50">
                    @forelse($laporans as $laporan)
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-5 font-semibold text-gray-700 align-middle">{{ $laporan->nama_mahasiswa }}</td>
                        <td class="px-6 py-5 text-gray-500 align-middle">{{ $laporan->nim_mahasiswa }}</td>
                        <td class="px-6 py-5">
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
                            <span class="inline-flex justify-center px-3 py-1 rounded-lg text-[11px] font-bold uppercase tracking-wide {{ $warnaKegiatan }}">
                                {{ $jenisKegiatan ?? '-' }}
                            </span>
                        </td>
                        <td class="px-6 py-5 text-gray-500 align-middle">{{ $laporan->bentuk_gratifikasi }}</td>
                        <td class="px-6 py-5 text-gray-500">
                            <div class="flex flex-wrap justify-center gap-2">
                                @forelse($laporan->buktiLaporans->whereNotNull('file_path') as $bukti)
                                    <button type="button"
                                        onclick="openPhotoModal('{{ asset('storage/'.$bukti->file_path) }}')"
                                        class="h-10 w-10 overflow-hidden rounded-lg border border-gray-200 bg-gray-50 hover:ring-2 hover:ring-blue-400 transition"
                                        title="Review foto {{ $loop->iteration }}">
                                        <img src="{{ asset('storage/'.$bukti->file_path) }}" alt="Foto gratifikasi" class="h-full w-full object-cover">
                                    </button>
                                @empty
                                    <span class="text-gray-300">-</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="whitespace-nowrap px-6 py-5 text-gray-400 align-middle">{{ $laporan->tanggal_kegiatan }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-12 text-gray-400">Belum ada laporan.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="createReportModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/60 p-2 sm:p-4">
    <div id="createReportPanel" class="max-h-[92vh] w-full max-w-4xl overflow-y-auto rounded-3xl bg-white shadow-2xl">
        <div class="sticky top-0 z-10 border-b border-slate-100 bg-white px-4 py-4 sm:px-6 sm:py-5">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-xl font-bold text-slate-800">Tambah Laporan</h3>
                    <p class="mt-1 text-sm text-slate-400">Lengkapi laporan melalui 3 tahapan berikut.</p>
                </div>

                <button type="button" onclick="closeCreateReportModal()" class="rounded-xl bg-slate-100 px-4 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200">
                    Tutup
                </button>
            </div>

            <div class="mt-5 grid grid-cols-3 gap-2 text-center text-xs font-bold text-slate-400 sm:gap-3">
                <div id="stepIndicator1" class="rounded-full bg-blue-600 px-3 py-2 text-white">1. Identitas</div>
                <div id="stepIndicator2" class="rounded-full bg-slate-100 px-3 py-2">2. Kegiatan</div>
                <div id="stepIndicator3" class="rounded-full bg-slate-100 px-3 py-2">3. Bukti</div>
            </div>
        </div>

        <form id="createReportForm" action="{{ route('laporan.store') }}" method="POST" enctype="multipart/form-data" class="p-4 sm:p-6">
            @csrf

            <div id="reportStep1" class="report-step space-y-6">
                <div class="rounded-2xl border border-blue-100 bg-blue-50/60 p-4 sm:p-5">
                    <h4 id="seminarScheduleTitle" class="text-sm font-bold text-blue-800">Jadwal Seminar</h4>
                    <p id="seminarScheduleStatus" role="status" class="mt-3 hidden text-sm"></p>
                    <ul id="seminarScheduleList" aria-labelledby="seminarScheduleTitle" tabindex="-1" class="relative mt-3 hidden space-y-2"></ul>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-bold uppercase tracking-wide text-slate-400">Nama Dosen</label>
                        <input type="text" value="{{ auth()->user()->dosen?->nama }}" readonly class="w-full cursor-not-allowed rounded-2xl border border-slate-200 bg-slate-100 px-5 py-4 text-slate-500 outline-none">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-bold uppercase tracking-wide text-slate-400">Email Dosen</label>
                        <input type="email" value="{{ auth()->user()->dosen?->email }}" readonly class="w-full cursor-not-allowed rounded-2xl border border-slate-200 bg-slate-100 px-5 py-4 text-slate-500 outline-none">
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-bold uppercase tracking-wide text-slate-400">Nama Mahasiswa</label>
                        <input id="namaMahasiswaInput" type="text" name="nama_mahasiswa" value="{{ old('nama_mahasiswa') }}" readonly placeholder="Terisi setelah memilih data akademik" class="w-full cursor-not-allowed rounded-2xl border border-slate-200 bg-slate-100 px-5 py-4 text-slate-500 outline-none" required>
                        @error('nama_mahasiswa') <p data-report-error class="mt-2 text-sm text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-2 block text-sm font-bold uppercase tracking-wide text-slate-400">NIM Mahasiswa</label>
                        <input id="nimMahasiswaInput" type="text" name="nim_mahasiswa" value="{{ old('nim_mahasiswa') }}" readonly placeholder="Terisi setelah memilih data akademik" class="w-full cursor-not-allowed rounded-2xl border border-slate-200 bg-slate-100 px-5 py-4 text-slate-500 outline-none" required>
                        @error('nim_mahasiswa') <p data-report-error class="mt-2 text-sm text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-bold uppercase tracking-wide text-slate-400">Dosen Pembimbing 1</label>
                        <input id="pembimbing1Input" type="text" name="dosen_pembimbing_1" value="{{ old('dosen_pembimbing_1') }}" readonly placeholder="Terisi dari data akademik" class="w-full cursor-not-allowed rounded-2xl border border-slate-200 bg-slate-100 px-5 py-4 text-slate-500 outline-none">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-bold uppercase tracking-wide text-slate-400">Dosen Pembimbing 2</label>
                        <input id="pembimbing2Input" type="text" name="dosen_pembimbing_2" value="{{ old('dosen_pembimbing_2') }}" readonly placeholder="Terisi dari data akademik" class="w-full cursor-not-allowed rounded-2xl border border-slate-200 bg-slate-100 px-5 py-4 text-slate-500 outline-none">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-bold uppercase tracking-wide text-slate-400">Dosen Penguji 1</label>
                        <input id="penguji1Input" type="text" name="dosen_penguji_1" value="{{ old('dosen_penguji_1') }}" readonly placeholder="Terisi dari data akademik" class="w-full cursor-not-allowed rounded-2xl border border-slate-200 bg-slate-100 px-5 py-4 text-slate-500 outline-none">
                    </div>
                    <div>
                        <label class="mb-2 block text-sm font-bold uppercase tracking-wide text-slate-400">Dosen Penguji 2</label>
                        <input id="penguji2Input" type="text" name="dosen_penguji_2" value="{{ old('dosen_penguji_2') }}" readonly placeholder="Terisi dari data akademik" class="w-full cursor-not-allowed rounded-2xl border border-slate-200 bg-slate-100 px-5 py-4 text-slate-500 outline-none">
                    </div>
                </div>
            </div>

            <div id="reportStep2" class="report-step hidden space-y-6">
                <div>
                    <p class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-400">Jenis Kegiatan</p>
                    <input type="hidden" name="id_kegiatan" value="{{ old('id_kegiatan') }}">
                    <p id="reportActivityName" class="rounded-2xl border border-slate-200 bg-slate-100 px-5 py-4 text-slate-700">{{ $kegiatans->firstWhere('id_kegiatan', old('id_kegiatan'))?->jenis_kegiatan ?? '-' }}</p>
                    @error('id_kegiatan') <p data-report-error class="mt-2 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-sm font-bold uppercase tracking-wide text-slate-400">Bentuk Gratifikasi</label>
                        <select name="bentuk_gratifikasi" class="w-full rounded-2xl border border-slate-200 bg-slate-50 px-5 py-4 text-slate-700 outline-none focus:ring-2 focus:ring-blue-500" required>
                            <option value="">Pilih bentuk gratifikasi</option>
                            @foreach ($bentukGratifikasiOptions as $bentukGratifikasi)
                                <option value="{{ $bentukGratifikasi }}" @selected(old('bentuk_gratifikasi') === $bentukGratifikasi)>{{ $bentukGratifikasi }}</option>
                            @endforeach
                        </select>
                        @error('bentuk_gratifikasi') <p data-report-error class="mt-2 text-sm text-red-500">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="reportScheduleDisplay" class="mb-2 block text-sm font-bold uppercase tracking-wide text-slate-400">Tanggal dan Jam Kegiatan (WIB)</label>
                        <input id="reportActivityDate" type="hidden" name="jadwal_seminar" value="{{ old('jadwal_seminar') }}">
                        <input id="reportScheduleDisplay" name="jadwal_tampil" value="{{ old('jadwal_tampil') }}" readonly class="w-full rounded-2xl border border-slate-200 bg-slate-100 px-5 py-4 text-slate-700">
                        @error('jadwal_seminar') <p data-report-error class="mt-2 text-sm text-red-500">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div id="reportStep3" class="report-step hidden space-y-6">
                <div>
                    <p class="mb-2 text-sm font-bold uppercase tracking-wide text-slate-400">Bukti Foto</p>
                    <input id="reportPhotoInput" type="file" accept="image/*" multiple hidden>
                    <input id="reportCameraInput" type="file" accept="image/*" capture="environment" hidden>
                    <button id="addReportPhoto" type="button" aria-describedby="reportPhotoHelp" class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-sm font-semibold text-slate-700 hover:bg-blue-50 disabled:opacity-60">Tambah Foto</button>
                    <p id="reportPhotoHelp" class="mt-2 text-xs text-slate-500">Anda bisa mengunggah lebih dari satu foto. Foto di atas 2 MB akan dikompresi otomatis.</p>
                    <ul id="reportPhotoList" class="mt-3 space-y-2 text-sm text-slate-700"></ul>
                    <p id="reportPhotoStatus" role="status" class="mt-2 hidden text-xs font-semibold"></p>
                    @error('fotos') <p data-report-error class="mt-2 text-sm text-red-500">{{ $message }}</p> @enderror
                    @error('fotos.*') <p data-report-error class="mt-2 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>

            </div>

            <div class="mt-6 flex items-stretch gap-2 border-t border-slate-100 pt-4 sm:gap-3">
                <button type="button" onclick="closeCreateReportModal()" class="mr-auto min-h-[44px] rounded-xl bg-slate-100 px-2 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-200 sm:px-5">
                    Batal
                </button>
                <button type="button" id="prevReportStepButton" onclick="prevReportStep()" class="hidden min-h-[44px] min-w-0 rounded-xl border border-slate-200 bg-white px-2 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50 sm:px-5">
                    Sebelumnya
                </button>
                <button type="button" id="nextReportStepButton" onclick="nextReportStep()" class="min-h-[44px] min-w-0 rounded-xl bg-blue-600 px-2 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 sm:px-5">
                    Selanjutnya
                </button>
                <button type="submit" id="submitReportButton" class="hidden min-h-[44px] min-w-0 rounded-xl bg-blue-600 px-2 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 sm:px-5">
                    Simpan Laporan
                </button>
            </div>
        </form>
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

<script>
    const photoModal = document.getElementById('photoModal');
    const photoModalImage = document.getElementById('photoModalImage');
    const createReportModal = document.getElementById('createReportModal');
    const createReportPanel = document.getElementById('createReportPanel');
    const createReportForm = document.getElementById('createReportForm');
    const reportSteps = [
        document.getElementById('reportStep1'),
        document.getElementById('reportStep2'),
        document.getElementById('reportStep3'),
    ];
    const stepIndicators = [
        document.getElementById('stepIndicator1'),
        document.getElementById('stepIndicator2'),
        document.getElementById('stepIndicator3'),
    ];
    const prevReportStepButton = document.getElementById('prevReportStepButton');
    const nextReportStepButton = document.getElementById('nextReportStepButton');
    const submitReportButton = document.getElementById('submitReportButton');
    const seminarScheduleStatus = document.getElementById('seminarScheduleStatus');
    const seminarScheduleList = document.getElementById('seminarScheduleList');
    const visibleScheduleCount = 7;
    const namaMahasiswaInput = document.getElementById('namaMahasiswaInput');
    const nimMahasiswaInput = document.getElementById('nimMahasiswaInput');
    const pembimbing1Input = document.getElementById('pembimbing1Input');
    const pembimbing2Input = document.getElementById('pembimbing2Input');
    const penguji1Input = document.getElementById('penguji1Input');
    const penguji2Input = document.getElementById('penguji2Input');
    const reportActivityId = createReportForm.elements.namedItem('id_kegiatan');
    const reportActivityName = document.getElementById('reportActivityName');
    const reportActivityDate = document.getElementById('reportActivityDate');
    const reportScheduleDisplay = document.getElementById('reportScheduleDisplay');
    const bentukGratifikasiInput = createReportForm.elements.namedItem('bentuk_gratifikasi');
    const activityIds = {{ Illuminate\Support\Js::from($kegiatans->pluck('id_kegiatan', 'jenis_kegiatan')) }};
    const seminarDateFormat = new Intl.DateTimeFormat('id-ID', {
        dateStyle: 'medium',
        timeStyle: 'short',
        timeZone: 'Asia/Jakarta',
    });
    const reportPhotoInput = document.getElementById('reportPhotoInput');
    const reportCameraInput = document.getElementById('reportCameraInput');
    const addReportPhoto = document.getElementById('addReportPhoto');
    const reportPhotoList = document.getElementById('reportPhotoList');
    const reportPhotoStatus = document.getElementById('reportPhotoStatus');
    const reportPhotos = [];
    const maxPhotoBytes = 2 * 1024 * 1024;
    let currentReportStep = 1;
    let scheduleRequest = null;
    let reportDraftVersion = 0;
    let photosArePreparing = false;

    function openCreateReportModal(step = 1) {
        createReportModal.classList.remove('hidden');
        createReportModal.classList.add('flex');
        showReportStep(step);
        if (step === 1) {
            loadSeminarSchedules();
        }
    }

    function closeCreateReportModal() {
        createReportModal.classList.add('hidden');
        createReportModal.classList.remove('flex');

        reportDraftVersion++;
        scheduleRequest?.abort();
        scheduleRequest = null;
        clearSeminarSchedules();
        updateSeminarScheduleStatus();

        // A validation redirect can populate the form defaults with old input.
        createReportForm.reset();
        for (const field of [
            namaMahasiswaInput, nimMahasiswaInput, pembimbing1Input, pembimbing2Input,
            penguji1Input, penguji2Input, bentukGratifikasiInput, reportActivityDate, reportScheduleDisplay,
        ]) {
            field.value = '';
        }
        reportActivityId.value = '';
        reportActivityName.textContent = '-';
        createReportForm.querySelectorAll('[data-report-error]').forEach((message) => message.remove());
        reportPhotos.length = 0;
        renderReportPhotos();
        updatePhotoStatus();
        setPhotoPreparationState(false);
        showReportStep(1);
    }

    function showReportStep(step) {
        currentReportStep = step;

        reportSteps.forEach((element, index) => {
            element.classList.toggle('hidden', index + 1 !== step);
        });

        stepIndicators.forEach((element, index) => {
            const isActive = index + 1 === step;
            element.classList.toggle('bg-blue-600', isActive);
            element.classList.toggle('text-white', isActive);
            element.classList.toggle('bg-slate-100', !isActive);
            element.classList.toggle('text-slate-400', !isActive);
        });

        prevReportStepButton.classList.toggle('hidden', step === 1);
        nextReportStepButton.classList.toggle('hidden', step === 3);
        submitReportButton.classList.toggle('hidden', step !== 3);
        createReportPanel.scrollTop = 0;
    }

    function validateCurrentReportStep() {
        if (currentReportStep === 1 && !hasAcademicSelection()) {
            updateSeminarScheduleStatus('Pilih jadwal seminar dengan NIM yang tersedia.', 'error');
            seminarScheduleList.querySelector('button:not(:disabled)')?.focus();
            return false;
        }

        const fields = reportSteps[currentReportStep - 1].querySelectorAll('input, select, textarea');

        for (const field of fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }

        return true;
    }

    function hasAcademicSelection() {
        return namaMahasiswaInput.value && nimMahasiswaInput.value && reportActivityId.value && reportActivityDate.value;
    }

    function nextReportStep() {
        if (currentReportStep < 3 && validateCurrentReportStep()) {
            showReportStep(currentReportStep + 1);
        }
    }

    function prevReportStep() {
        if (currentReportStep > 1) {
            showReportStep(currentReportStep - 1);
        }
    }

    function updateSeminarScheduleStatus(message = '', type = 'info') {
        seminarScheduleStatus.textContent = message;
        seminarScheduleStatus.classList.toggle('hidden', message === '');
        seminarScheduleStatus.classList.toggle('text-blue-700', type === 'info');
        seminarScheduleStatus.classList.toggle('text-green-700', type === 'success');
        seminarScheduleStatus.classList.toggle('text-red-600', type === 'error');
    }

    function sizeSeminarScheduleList() {
        const isScrollable = seminarScheduleList.children.length > visibleScheduleCount;
        seminarScheduleList.classList.toggle('overflow-y-auto', isScrollable);
        seminarScheduleList.tabIndex = isScrollable ? 0 : -1;

        const lastVisible = seminarScheduleList.children[visibleScheduleCount - 1];
        seminarScheduleList.style.maxHeight = isScrollable
            ? `${lastVisible.offsetTop + lastVisible.offsetHeight}px`
            : '';
    }

    const scheduleResizeObserver = new ResizeObserver(sizeSeminarScheduleList);

    function fillAcademicData(record) {
        const scheduleLabel = seminarDateFormat.format(new Date(record.jadwal_seminar));
        if (hasAcademicSelection() && (nimMahasiswaInput.value !== record.nim_mahasiswa
            || reportActivityId.value !== String(activityIds[record.jenis_kegiatan])
            || reportScheduleDisplay.value !== scheduleLabel)) {
            reportDraftVersion++;
            bentukGratifikasiInput.value = '';
            reportPhotos.length = 0;
            renderReportPhotos();
            updatePhotoStatus();
            setPhotoPreparationState(false);
        }
        namaMahasiswaInput.value = record.nama_mahasiswa || '';
        nimMahasiswaInput.value = record.nim_mahasiswa || '';
        pembimbing1Input.value = record.dosen_pembimbing_1 || '';
        pembimbing2Input.value = record.dosen_pembimbing_2 || '';
        penguji1Input.value = record.dosen_penguji_1 || '';
        penguji2Input.value = record.dosen_penguji_2 || '';

        reportActivityId.value = activityIds[record.jenis_kegiatan];
        reportActivityName.textContent = record.jenis_kegiatan;
        reportActivityDate.value = record.jadwal_seminar;
        reportScheduleDisplay.value = scheduleLabel;
        updateSeminarScheduleStatus(`Dipilih: ${record.nama_mahasiswa}, ${record.jenis_kegiatan}, ${seminarDateFormat.format(new Date(record.jadwal_seminar))} WIB.`, 'success');
    }

    function displaySeminarSchedules(records) {
        if (records.length === 0) {
            updateSeminarScheduleStatus('Tidak ada jadwal seminar yang tersedia untuk dilaporkan.');
            return;
        }

        records.forEach((record) => {
            const item = document.createElement('li');
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'block w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-left transition hover:border-blue-300 hover:bg-blue-50 aria-pressed:border-blue-500 aria-pressed:bg-blue-50 disabled:opacity-60';
            button.disabled = !record.nim_mahasiswa || !activityIds[record.jenis_kegiatan];
            button.setAttribute('aria-pressed', 'false');

            const text = document.createElement('span');
            text.className = 'min-w-0';
            const name = document.createElement('span');
            name.className = 'block break-words text-sm font-semibold text-slate-700';
            name.textContent = record.nama_mahasiswa || 'Mahasiswa tanpa nama';
            const nim = document.createElement('span');
            nim.className = 'mt-1 block text-xs text-slate-500';
            nim.textContent = record.nim_mahasiswa || 'NIM tidak tersedia';
            text.append(name, nim);

            const activity = document.createElement('span');
            activity.className = 'mt-1 block break-words text-xs font-semibold text-blue-700';
            activity.textContent = `${record.jenis_kegiatan} · ${seminarDateFormat.format(new Date(record.jadwal_seminar))} WIB`;
            if (!activityIds[record.jenis_kegiatan]) {
                activity.textContent += ' · Jenis kegiatan belum tersedia di SIGAP';
            }

            button.append(text, activity);
            button.addEventListener('click', () => {
                seminarScheduleList.querySelector('[aria-pressed="true"]')?.setAttribute('aria-pressed', 'false');
                button.setAttribute('aria-pressed', 'true');
                fillAcademicData(record);
            });
            item.appendChild(button);
            seminarScheduleList.appendChild(item);
        });

        seminarScheduleList.classList.remove('hidden');
        sizeSeminarScheduleList();
        if (records.length > visibleScheduleCount) {
            Array.from(seminarScheduleList.children).slice(0, visibleScheduleCount)
                .forEach((row) => scheduleResizeObserver.observe(row));
        }
        updateSeminarScheduleStatus(`${records.length} jadwal tersedia. Seminar dapat dilaporkan hingga 24 jam setelah waktu terjadwal.`);
    }

    function clearSeminarSchedules() {
        scheduleResizeObserver.disconnect();
        seminarScheduleList.replaceChildren();
        seminarScheduleList.classList.add('hidden');
        seminarScheduleList.scrollTop = 0;
        sizeSeminarScheduleList();
    }

    async function loadSeminarSchedules() {
        if (scheduleRequest) {
            return;
        }

        const request = new AbortController();
        scheduleRequest = request;
        clearSeminarSchedules();
        updateSeminarScheduleStatus('Memuat jadwal seminar...');

        try {
            const response = await fetch(@js(route('laporan.academic-submissions')), {
                headers: { 'Accept': 'application/json' },
                cache: 'no-store',
                signal: request.signal,
            });
            const payload = await response.json();

            if (request.signal.aborted) {
                return;
            }

            if (!response.ok) {
                throw new Error(payload.message || 'Data akademik tidak dapat dimuat.');
            }

            displaySeminarSchedules(payload.data || []);
        } catch (error) {
            if (!request.signal.aborted) {
                updateSeminarScheduleStatus(error.message || 'Jadwal seminar tidak dapat dimuat.', 'error');
            }
        } finally {
            if (scheduleRequest === request) {
                scheduleRequest = null;
            }
        }
    }

    function updatePhotoStatus(message = '', type = 'info') {
        reportPhotoStatus.textContent = message;
        reportPhotoStatus.classList.toggle('hidden', message === '');
        reportPhotoStatus.classList.toggle('text-blue-600', type === 'info');
        reportPhotoStatus.classList.toggle('text-green-600', type === 'success');
        reportPhotoStatus.classList.toggle('text-red-500', type === 'error');
    }

    function setPhotoPreparationState(isPreparing) {
        photosArePreparing = isPreparing;
        addReportPhoto.disabled = isPreparing;
        submitReportButton.disabled = isPreparing;
        submitReportButton.classList.toggle('cursor-wait', isPreparing);
        submitReportButton.classList.toggle('opacity-60', isPreparing);
        submitReportButton.textContent = isPreparing ? 'Menyiapkan Foto...' : 'Simpan Laporan';
    }

    async function loadPhoto(file) {
        if ('createImageBitmap' in window) {
            return createImageBitmap(file, { imageOrientation: 'from-image' });
        }

        return new Promise((resolve, reject) => {
            const image = new Image();
            const url = URL.createObjectURL(file);

            image.onload = () => {
                URL.revokeObjectURL(url);
                resolve(image);
            };
            image.onerror = () => {
                URL.revokeObjectURL(url);
                reject(new Error('Foto tidak dapat dibaca.'));
            };
            image.src = url;
        });
    }

    function canvasToJpeg(canvas, quality) {
        return new Promise((resolve, reject) => {
            canvas.toBlob((blob) => {
                blob ? resolve(blob) : reject(new Error('Foto gagal dikompresi.'));
            }, 'image/jpeg', quality);
        });
    }

    async function compressPhotoInBrowser(file) {
        if (file.size <= maxPhotoBytes) {
            return file;
        }

        const image = await loadPhoto(file);
        const sourceWidth = image.width;
        const sourceHeight = image.height;
        let scale = Math.min(1, 1920 / Math.max(sourceWidth, sourceHeight));
        let quality = 0.82;
        let blob;

        try {
            for (let attempt = 0; attempt < 10; attempt++) {
                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(sourceWidth * scale));
                canvas.height = Math.max(1, Math.round(sourceHeight * scale));

                const context = canvas.getContext('2d');
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(image, 0, 0, canvas.width, canvas.height);
                blob = await canvasToJpeg(canvas, quality);

                if (blob.size <= maxPhotoBytes) {
                    break;
                }

                if (quality > 0.58) {
                    quality -= 0.1;
                } else {
                    scale *= 0.8;
                    quality = 0.76;
                }
            }
        } finally {
            if (typeof image.close === 'function') {
                image.close();
            }
        }

        if (!blob || blob.size > maxPhotoBytes) {
            throw new Error('Foto tidak dapat dikecilkan hingga maksimal 2 MB.');
        }

        const baseName = file.name.replace(/\.[^.]+$/, '') || 'foto';

        return new File([blob], `${baseName}.jpg`, {
            type: 'image/jpeg',
            lastModified: Date.now(),
        });
    }

    addReportPhoto.addEventListener('click', () => {
        const isMobile = navigator.userAgentData?.mobile || /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)
            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const useCamera = isMobile && window.confirm('Buka kamera sekarang? Pilih Batal untuk membuka galeri.');
        (useCamera ? reportCameraInput : reportPhotoInput).click();
    });

    function renderReportPhotos() {
        reportPhotoList.querySelectorAll('img').forEach((img) => URL.revokeObjectURL(img.src));
        reportPhotoList.replaceChildren();
        reportPhotos.forEach((file, index) => {
            const item = document.createElement('li');
            item.className = 'flex items-center gap-3';
            const preview = document.createElement('button');
            preview.type = 'button';
            preview.className = 'shrink-0 rounded-lg focus:ring-2 focus:ring-blue-500';
            preview.setAttribute('aria-label', `Perbesar foto ${file.name}`);
            const img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = `Pratinjau ${file.name}`;
            img.className = 'h-16 w-16 rounded-lg border border-slate-200 object-cover';
            preview.append(img);
            preview.addEventListener('click', () => openPhotoModal(img.src));
            const name = document.createElement('span');
            name.className = 'min-w-0 flex-1 break-all';
            name.textContent = file.name;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'shrink-0 rounded-lg px-2 py-1 font-semibold text-red-600 hover:bg-red-50';
            remove.textContent = 'Hapus';
            remove.setAttribute('aria-label', `Hapus ${file.name}`);
            remove.addEventListener('click', () => {
                reportPhotos.splice(index, 1);
                renderReportPhotos();
                updatePhotoStatus();
            });
            item.append(preview, name, remove);
            reportPhotoList.appendChild(item);
        });
    }

    async function addSelectedReportPhotos(event) {
        const input = event.currentTarget;
        const selectedFiles = Array.from(input.files);
        input.value = '';

        if (selectedFiles.length === 0 || createReportModal.classList.contains('hidden')) {
            return;
        }

        const draftVersion = reportDraftVersion;
        setPhotoPreparationState(true);
        updatePhotoStatus('Menyiapkan foto...');

        try {
            for (const file of selectedFiles) {
                const prepared = await compressPhotoInBrowser(file).catch(() => file);
                if (draftVersion !== reportDraftVersion) {
                    return;
                }
                reportPhotos.push(prepared);
            }
        } finally {
            if (draftVersion === reportDraftVersion) {
                renderReportPhotos();
                updatePhotoStatus(`${reportPhotos.length} foto dipilih.`, 'success');
                setPhotoPreparationState(false);
            }
        }
    }

    reportPhotoInput.addEventListener('change', addSelectedReportPhotos);
    reportCameraInput.addEventListener('change', addSelectedReportPhotos);

    createReportForm.addEventListener('formdata', ({ formData }) => {
        reportPhotos.forEach((file) => formData.append('fotos[]', file));
    });

    createReportForm.addEventListener('submit', function (event) {
        if (photosArePreparing) {
            event.preventDefault();
            updatePhotoStatus('Tunggu sebentar, foto masih disiapkan.', 'info');
            return;
        }

        if (!hasAcademicSelection()) {
            event.preventDefault();
            showReportStep(1);
            validateCurrentReportStep();
            return;
        }

        if (reportPhotos.length === 0) {
            event.preventDefault();
            showReportStep(3);
            updatePhotoStatus('Tambahkan minimal satu foto.', 'error');
            addReportPhoto.focus();
        }
    });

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

    photoModal.addEventListener('click', function (event) {
        if (event.target === photoModal) {
            closePhotoModal();
        }
    });

    createReportModal.addEventListener('click', function (event) {
        if (event.target === createReportModal) {
            closeCreateReportModal();
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            if (!photoModal.classList.contains('hidden')) {
                closePhotoModal();
                return;
            }

            if (!createReportModal.classList.contains('hidden')) {
                closeCreateReportModal();
            }
        }
    });

    @if ($errors->hasAny(['nama_mahasiswa', 'nim_mahasiswa', 'id_kegiatan', 'jadwal_seminar']))
        openCreateReportModal(1);
    @elseif ($errors->has('bentuk_gratifikasi'))
        openCreateReportModal(2);
    @elseif ($errors->has('fotos') || $errors->has('fotos.*'))
        openCreateReportModal(3);
    @elseif ($errors->any() || request()->boolean('create'))
        openCreateReportModal(1);
    @endif
</script>
@endsection
