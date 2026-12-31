@php
    $applicant = $lamaran->pencari;
    $vacancy = $lamaran->lowongan;
    $statusBadgeClass = match ($lamaran->status_lamaran) {
        'diterima' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'ditolak' => 'border-red-200 bg-red-50 text-red-700',
        default => 'border-amber-200 bg-amber-50 text-amber-800',
    };
    $normalizedWorkStatus = $lamaran->status_pekerjaan ?: 'belum_mulai';
    $workStatusLabel = match ($normalizedWorkStatus) {
        'selesai' => 'Selesai',
        'berlangsung' => 'Berlangsung',
        'dibatalkan' => 'Dibatalkan',
        default => 'Belum Mulai',
    };
    $workStatusBadgeClass = match ($normalizedWorkStatus) {
        'selesai' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'berlangsung' => 'border-sky-200 bg-sky-50 text-sky-800',
        'dibatalkan' => 'border-red-200 bg-red-50 text-red-700',
        default => 'border-gray-200 bg-gray-100 text-gray-700',
    };
    $canUpdateWorkStatus = $lamaran->status_lamaran === 'diterima'
        && in_array($normalizedWorkStatus, ['belum_mulai', 'berlangsung'], true);
@endphp

<x-layouts.employer title="Detail Pelamar">
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('home', ['view' => 'pelamar-saya']) }}"
                   class="inline-flex items-center text-sm font-medium text-brand-700 hover:underline">
                    &larr; Kembali ke Pelamar Saya
                </a>
                <h1 class="mt-2 text-2xl font-semibold text-brand-700">Detail Pelamar</h1>
                <p class="mt-1 text-sm text-gray-600">
                    Tinjau profil pelamar dan tentukan keputusan lamaran pada lowongan Anda.
                </p>
            </div>

            <span class="inline-flex items-center rounded-lg border px-3 py-1.5 text-xs font-semibold {{ $statusBadgeClass }}">
                Status: {{ $statusLabel }}
            </span>
        </div>

        <article class="rounded-xl border border-gray-200 bg-white shadow-sm">
            {{-- Header Profil Pelamar --}}
            <div class="flex flex-col gap-5 border-b border-gray-200 p-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    @if ($hasPhoto && $applicant?->foto_profil)
                        <img src="{{ asset('storage/' . $applicant->foto_profil) }}"
                             alt="Foto profil {{ $applicant->nama }}"
                             class="h-16 w-16 shrink-0 rounded-full border border-gray-200 object-cover">
                    @else
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-800">
                            {{ mb_strtoupper(mb_substr($applicant?->nama ?? 'P', 0, 1)) }}
                        </div>
                    @endif

                    <div>
                        <h2 class="text-lg font-semibold text-gray-900">{{ $applicant?->nama ?? 'Pelamar' }}</h2>
                        <p class="text-sm font-medium text-brand-700">{{ $vacancy?->judul ?? 'Lowongan Pekerjaan' }}</p>
                        @if ($vacancy?->lokasi)
                            <p class="mt-0.5 text-xs text-gray-500">{{ $vacancy->lokasi }}</p>
                        @endif
                    </div>
                </div>

                @if ($lamaran->status_lamaran === 'menunggu')
                    <div class="flex flex-wrap items-center gap-2.5">
                        <form id="accept-application-form"
                              method="POST"
                              action="{{ route('provider.applications.accept', $lamaran) }}">
                            @csrf
                            <button type="button"
                                    data-decision-trigger="accept"
                                    data-form-id="accept-application-form"
                                    class="rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800">
                                Terima Pelamar
                            </button>
                        </form>

                        <form id="reject-application-form"
                              method="POST"
                              action="{{ route('provider.applications.reject', $lamaran) }}">
                            @csrf
                            <button type="button"
                                    data-decision-trigger="reject"
                                    data-form-id="reject-application-form"
                                    class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-700">
                                Tolak Pelamar
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            @if ($lamaran->status_lamaran !== 'menunggu')
                <div class="border-b border-gray-200 bg-brand-50/60 px-6 py-3 text-xs text-gray-700">
                    Lamaran ini sudah berstatus <strong>{{ $statusLabel }}</strong> dan tidak dapat diproses ulang.
                </div>
            @endif

            {{-- Informasi Lengkap Pelamar & Lamaran --}}
            <div class="p-6">
                <dl class="grid grid-cols-1 gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-gray-500">Email</dt>
                        <dd class="mt-1 text-gray-900">{{ $applicant?->email ?: 'Tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500">Nomor Telepon</dt>
                        <dd class="mt-1 text-gray-900">{{ $applicant?->nomor_telepon ?: 'Tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500">Tanggal Lahir / Umur</dt>
                        <dd class="mt-1 text-gray-900">
                            @if ($applicant?->tanggal_lahir)
                                {{ $applicant->tanggal_lahir->format('d M Y') }} ({{ $applicant->tanggal_lahir->age }} tahun)
                            @else
                                Tidak tersedia
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500">Tanggal Melamar</dt>
                        <dd class="mt-1 text-gray-900">{{ $lamaran->tanggal_lamaran?->format('d M Y, H:i') ?? 'Tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500">Tempat Tinggal</dt>
                        <dd class="mt-1 text-gray-900">{{ $applicant?->alamat ?: 'Tidak tersedia' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500">Status Pekerjaan</dt>
                        <dd class="mt-1 font-medium text-gray-900">{{ $workStatusLabel }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-gray-500">Pesan Lamaran</dt>
                        <dd class="mt-1 rounded-lg border border-gray-100 bg-gray-50 p-3 whitespace-pre-line text-gray-800">{{ $lamaran->pesan_lamaran ?: 'Tidak ada pesan lamaran.' }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs font-medium text-gray-500">Tentang Pelamar</dt>
                        <dd class="mt-1 whitespace-pre-line text-gray-800">{{ $applicant?->deskripsi_diri ?: 'Belum diisi' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500">Keahlian</dt>
                        <dd class="mt-1 whitespace-pre-line text-gray-800">{{ $applicant?->keahlian ?: 'Belum diisi' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-gray-500">Pengalaman Kerja</dt>
                        <dd class="mt-1 whitespace-pre-line text-gray-800">{{ $applicant?->pengalaman_kerja ?: 'Belum diisi' }}</dd>
                    </div>
                </dl>
            </div>
        </article>

        {{-- Informasi Status Pekerjaan & Tindakan Penyelesaian (US-11) --}}
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm" aria-labelledby="work-status-heading">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h2 id="work-status-heading" class="text-lg font-semibold text-brand-700">Informasi Status Pekerjaan</h2>
                    <p class="mt-1 text-xs text-gray-500">
                        Pantau perkembangan tugas pekerja dan tandai selesai setelah tugas dituntaskan.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center rounded-lg border px-3 py-1 text-xs font-semibold {{ $statusBadgeClass }}">
                        Lamaran: {{ $statusLabel }}
                    </span>
                    <span class="inline-flex items-center rounded-lg border px-3 py-1 text-xs font-semibold {{ $workStatusBadgeClass }}">
                        Pekerjaan: {{ $workStatusLabel }}
                    </span>
                </div>
            </div>

            <div class="mt-4 border-t border-gray-100 pt-4">
                @if ($lamaran->status_lamaran !== 'diterima')
                    <p class="text-sm text-gray-600">
                        Status pekerjaan hanya dapat diperbarui apabila status lamaran sudah <strong>Diterima</strong>.
                    </p>
                @elseif ($normalizedWorkStatus === 'belum_mulai')
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <p class="text-sm text-gray-600">
                            Pekerjaan belum dimulai. Mulai pekerjaan terlebih dahulu apabila pekerja telah siap bertugas.
                        </p>
                        <form id="start-work-form"
                              method="POST"
                              action="{{ route('provider.applications.work.start', $lamaran) }}">
                            @csrf
                            <button type="button"
                                    data-decision-trigger="start-work"
                                    data-form-id="start-work-form"
                                    class="rounded-lg border border-brand-700 bg-white px-4 py-2.5 text-sm font-semibold text-brand-700 transition hover:bg-brand-50">
                                Mulai Pekerjaan
                            </button>
                        </form>
                    </div>
                @elseif ($normalizedWorkStatus === 'berlangsung')
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <p class="text-sm text-gray-600">
                            Pekerjaan sedang berlangsung. Tandai selesai setelah pekerja menyelesaikan tugasnya.
                        </p>
                        <form id="complete-work-form"
                              method="POST"
                              action="{{ route('provider.applications.work.complete', $lamaran) }}">
                            @csrf
                            <button type="button"
                                    data-decision-trigger="complete-work"
                                    data-form-id="complete-work-form"
                                    class="rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800">
                                Tandai Pekerjaan Selesai
                            </button>
                        </form>
                    </div>
                @elseif ($normalizedWorkStatus === 'selesai')
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                        <p class="text-sm text-emerald-800">
                            Pekerjaan telah selesai{{ $lamaran->tanggal_selesai ? ' pada ' . $lamaran->tanggal_selesai->format('d M Y, H:i') : '' }} dan memenuhi syarat untuk diberikan ulasan.
                        </p>
                        @if (! $lamaran->ulasan()->exists())
                            <a href="{{ route('ulasan.create', ['lamaran' => $lamaran->id_lamaran]) }}"
                               class="inline-flex items-center justify-center rounded-lg bg-brand-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-800">
                                Beri Ulasan Pekerja
                            </a>
                        @endif
                        <button type="button"
                            id="report-worker-btn"
                            class="inline-flex items-center justify-center rounded-lg border border-red-600 px-4 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50">
                            Laporkan Pekerja
                        </button>
                        
                    </div>
                @elseif ($normalizedWorkStatus === 'dibatalkan')
                    <p class="text-sm text-red-700">
                        Pekerjaan berstatus <strong>Dibatalkan</strong> dan tidak dapat ditandai selesai.
                    </p>
                @endif
            </div>
        </section>
    </div>
    {{-- Modal Laporan Pekerja --}}
<dialog id="report-worker-dialog"
        class="m-auto w-full max-w-md rounded-xl border border-gray-200 p-0 shadow-xl backdrop:bg-black/40">

    <div class="p-6">
        <h2 class="text-lg font-semibold text-gray-900">
            Laporkan Pekerja
        </h2>

        <p class="mt-2 text-sm text-gray-500">
            Jelaskan permasalahan yang Anda alami dengan pekerja ini.
            Laporan akan ditinjau oleh admin.
        </p>

        <form id="report-worker-form"
      action="{{ route('provider.applications.report.store', ['lamaran' => $lamaran->id_lamaran]) }}"
      method="POST"
      class="mt-5"
enctype="multipart/form-data">
            @csrf

            <div>
                <label class="block text-sm font-semibold text-gray-700">
                    Alasan Laporan
                </label>

                <select name="alasan"
                        required
                        class="mt-2 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">

                    <option value="">Pilih alasan laporan</option>
                    <option value="Tidak menyelesaikan pekerjaan">
                        Tidak menyelesaikan pekerjaan
                    </option>
                    <option value="Perilaku tidak pantas">
                        Perilaku tidak pantas
                    </option>
                    <option value="Penipuan">
                        Penipuan
                    </option>
                    <option value="Lainnya">
                        Lainnya
                    </option>
                </select>
            </div>

            <div class="mt-4">
                <label class="block text-sm font-semibold text-gray-700">
                    Deskripsi Laporan
                </label>

                <textarea name="deskripsi"
                          rows="4"
                          required
                          placeholder="Ceritakan permasalahan secara detail..."
                          class="mt-2 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"></textarea>
            </div>
            <div class="mt-4">
    <label class="block text-sm font-semibold text-gray-700">
        Bukti Pendukung (Opsional)
    </label>

    <input 
        type="file"
        name="bukti"
        accept=".jpg,.jpeg,.png,.pdf"
        class="mt-2 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm"
    >

    <p class="mt-1 text-xs text-gray-500">
        Format: JPG, JPEG, PNG, atau PDF. Maksimal 2 MB.
    </p>
</div>
            <div class="mt-6 flex justify-end gap-3">
                <button type="button"
                        id="cancel-report-btn"
                        class="rounded-lg border border-gray-300 px-4 py-2 text-sm">
                    Batal
                </button>

                <button type="submit"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">
                    Kirim Laporan
                </button>
            </div>
        </form>
    </div>
</dialog>
    <script>
        document.getElementById('report-worker-btn')?.addEventListener('click', function () {
            document.getElementById('report-worker-dialog').showModal();
            });

        document.getElementById('cancel-report-btn')?.addEventListener('click', function () {
            document.getElementById('report-worker-dialog').close();
            });
    </script>
    @if ($lamaran->status_lamaran === 'menunggu' || $canUpdateWorkStatus)
        <dialog id="decision-confirm-dialog"
                aria-labelledby="decision-confirm-title"
                class="m-auto w-full max-w-md rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-black/40">
            <div class="p-6">
                <h2 id="decision-confirm-title" class="text-base font-semibold text-gray-900">Konfirmasi Keputusan</h2>
                <p id="decision-confirm-message" class="mt-2 text-sm text-gray-600"></p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button"
                            id="decision-confirm-cancel"
                            class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Batal
                    </button>
                    <button type="button"
                            id="decision-confirm-submit"
                            class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-800">
                        Konfirmasi
                    </button>
                </div>
            </div>
        </dialog>

        @push('scripts')
            <script>
                document.addEventListener('DOMContentLoaded', () => {
                    const dialog = document.getElementById('decision-confirm-dialog');
                    const titleEl = document.getElementById('decision-confirm-title');
                    const messageEl = document.getElementById('decision-confirm-message');
                    const cancelBtn = document.getElementById('decision-confirm-cancel');
                    const submitBtn = document.getElementById('decision-confirm-submit');
                    const applicantName = @json($applicant?->nama ?? 'pelamar ini');
                    const jobTitle = @json($vacancy?->judul ?? 'lowongan ini');
                    let activeForm = null;

                    if (!dialog || !cancelBtn || !submitBtn) return;

                    document.querySelectorAll('[data-decision-trigger]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const action = btn.getAttribute('data-decision-trigger');
                            const formId = btn.getAttribute('data-form-id');
                            activeForm = formId ? document.getElementById(formId) : null;

                            @if ($lamaran->status_lamaran === 'menunggu')
                            if (action === 'accept') {
                                titleEl.textContent = 'Konfirmasi Penerimaan Pelamar';
                                messageEl.textContent = `Apakah Anda yakin ingin menerima ${applicantName} untuk pekerjaan "${jobTitle}"?`;
                                submitBtn.textContent = 'Ya, Terima Pelamar';
                                submitBtn.className = 'rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-800';
                            } else if (action === 'reject') {
                                titleEl.textContent = 'Konfirmasi Penolakan Pelamar';
                                messageEl.textContent = `Apakah Anda yakin ingin menolak lamaran ${applicantName} untuk pekerjaan "${jobTitle}"?`;
                                submitBtn.textContent = 'Ya, Tolak Pelamar';
                                submitBtn.className = 'rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700';
                            }
                            @else
                            if (action === 'start-work') {
                                titleEl.textContent = 'Konfirmasi Mulai Pekerjaan';
                                messageEl.textContent = `Apakah Anda yakin ingin memulai pekerjaan "${jobTitle}" bersama ${applicantName}?`;
                                submitBtn.textContent = 'Ya, Mulai Pekerjaan';
                                submitBtn.className = 'rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-800';
                            } else {
                                titleEl.textContent = 'Konfirmasi Penyelesaian Pekerjaan';
                                messageEl.textContent = `Apakah Anda yakin pekerjaan "${jobTitle}" oleh ${applicantName} sudah benar-benar selesai?`;
                                submitBtn.textContent = 'Ya, Tandai Selesai';
                                submitBtn.className = 'rounded-lg bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-800';
                            }
                            @endif

                            if (typeof dialog.showModal === 'function') {
                                dialog.showModal();
                            } else if (activeForm && window.confirm(messageEl.textContent)) {
                                activeForm.submit();
                            }
                        });
                    });

                    cancelBtn.addEventListener('click', () => {
                        activeForm = null;
                        dialog.close();
                    });

                    submitBtn.addEventListener('click', () => {
                        if (activeForm) {
                            activeForm.submit();
                        }
                        dialog.close();
                    });
                });
            </script>
        @endpush
    @endif
</x-layouts.employer>

