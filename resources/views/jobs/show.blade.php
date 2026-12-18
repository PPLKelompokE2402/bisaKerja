
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Lowongan - bisaKerja</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 p-8">

    @php($canReportJob = auth()->check() && auth()->user()->role === 'pencari_kerja' && auth()->user()->status_akun === 'aktif')

    <div class="max-w-3xl mx-auto bg-white p-8 rounded-xl border shadow-sm space-y-6">

        @if (auth()->check() && auth()->user()->role === 'penyedia_pekerjaan')
            <a href="{{ route('welcome') }}"
               class="text-emerald-700 text-sm font-semibold hover:underline">
                ← Kembali ke Halaman Utama
            </a>
        @else
            <a href="{{ route('jobs.index') }}"
               class="text-emerald-700 text-sm font-semibold hover:underline">
                ← Kembali ke Pencarian
            </a>
        @endif

        <!-- Informasi Lowongan -->
        <div class="border-b pb-4">

            <h1 class="text-2xl font-bold text-gray-800">
                {{ $job->judul }}
            </h1>

            <p class="text-gray-600 font-medium mt-2">
                📍 {{ $job->lokasi }}
                @if($job->employer)
                    | {{ $job->employer->nama }}
                @endif
            </p>

            @if($job->kategori)
                <p class="text-sm text-emerald-700 font-semibold mt-2">
                    {{ $job->kategori->nama_kategori }}
                </p>
            @endif

            <div class="mt-4 text-emerald-700 font-bold text-xl">
                Rp {{ number_format((float) $job->upah, 0, ',', '.') }}
            </div>

            @if($job->waktu_pekerjaan)
                <p class="text-sm text-gray-500 mt-2">
                    Tanggal Pelaksanaan:
                    {{ $job->waktu_pekerjaan->format('d M Y') }}
                </p>
            @endif

        </div>

        <!-- Deskripsi -->
        <div>
            <h3 class="font-bold text-gray-800 mb-2">
                Deskripsi Pekerjaan
            </h3>

            <p class="text-gray-600 leading-relaxed whitespace-pre-line">
                {{ $job->deskripsi }}
            </p>
        </div>

        <!-- Notifikasi -->
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-lg text-sm">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-lg text-sm">
                {{ session('error') }}
            </div>
        @endif

        <!-- Tombol Lamaran & Chat -->
        <div class="pt-4 border-t flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-end">
            @if (auth()->check() && auth()->user()->role === 'pencari_kerja')
                <form method="POST" action="{{ route('chat.start') }}">
                    @csrf
                    <input type="hidden" name="id_lowongan" value="{{ $job->id_lowongan }}">
                    <button type="submit"
                        class="w-full sm:w-auto border border-emerald-700 text-emerald-700 hover:bg-emerald-50 font-semibold px-5 py-2.5 rounded-lg transition">
                        Chat Pemberi Kerja
                    </button>
                </form>
                @if (auth()->user()->status_akun === 'aktif')
                    <a href="{{ route('jobs.apply', $job->id_lowongan) }}"
                       class="w-full sm:w-auto text-center bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-6 py-2.5 rounded-lg transition">
                        Lamar Sekarang
                    </a>
                    <button type="button" id="open-report-modal" data-report-dialog-open
                        aria-haspopup="dialog" aria-controls="report-provider-dialog"
                        class="w-full sm:w-auto border border-red-700 text-red-700 hover:bg-red-50 font-semibold px-5 py-2.5 rounded-lg transition">
                        Laporkan Lowongan
                    </button>
                @else
                    <div class="w-full rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
                        @switch (auth()->user()->status_akun)
                            @case ('belum_lengkap')
                                Lengkapi profil Anda sebelum mengirim lamaran.
                                <a href="{{ route('profile.edit') }}" class="font-semibold underline">Lengkapi profil</a>
                                @break
                            @case ('menunggu_verifikasi')
                                Akun Anda sedang menunggu verifikasi Admin. Anda dapat melamar setelah akun aktif.
                                @break
                            @case ('ditolak')
                                Akun Anda ditolak oleh Admin. Hubungi Admin sebelum mengirim lamaran.
                                @break
                            @default
                                Akun Anda belum dapat mengirim lamaran. Silakan hubungi Admin.
                        @endswitch
                    </div>
                @endif
            @elseif (auth()->guest())
                <a href="{{ route('login') }}"
                   class="w-full sm:w-auto text-center border border-emerald-700 text-emerald-800 hover:bg-emerald-50 font-semibold px-6 py-2.5 rounded-lg transition">
                    Masuk sebagai Pencari Kerja untuk melamar
                </a>
            @else
                <p class="text-sm text-gray-600">Fitur lamaran hanya tersedia untuk Pencari Kerja dengan akun aktif.</p>
            @endif
        </div>

    </div>

    @if ($canReportJob)
        <dialog id="report-provider-dialog"
            @if ($errors->has('alasan') || $errors->has('deskripsi') || session('error')) data-open-on-load @endif
            aria-labelledby="report-provider-title"
            class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-2xl bg-white p-0 shadow-2xl backdrop:bg-black/50">
            <form method="POST" action="{{ route('jobs.reports.store', $job->id_lowongan) }}">
                @csrf

                <div class="flex items-start justify-between gap-4 border-b border-gray-200 px-5 py-4 sm:px-6 sm:py-5">
                    <div>
                        <h2 id="report-provider-title" class="text-lg font-bold text-gray-900 sm:text-xl">Laporkan Lowongan</h2>
                        <p class="mt-1 text-sm text-gray-600">Berikan informasi yang membantu Admin meninjau laporan Anda.</p>
                    </div>
                    <button type="button" data-report-dialog-close aria-label="Tutup formulir laporan"
                        class="rounded-lg px-2 text-2xl leading-none text-gray-500 hover:bg-gray-100 hover:text-gray-800">&times;</button>
                </div>

                <div class="space-y-5 px-5 py-5 sm:px-6">
                    @if (session('error'))
                        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                            {{ session('error') }}
                        </div>
                    @endif

                    <div>
                        <label for="report-reason" class="mb-1.5 block text-sm font-semibold text-gray-800">Alasan laporan</label>
                        <input id="report-reason" name="alasan" type="text" required maxlength="150"
                            value="{{ old('alasan') }}" autocomplete="off"
                            placeholder="Contoh: informasi pekerjaan mencurigakan"
                            class="w-full rounded-lg border border-gray-300 px-3.5 py-3 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">
                        <p class="mt-1.5 text-xs text-gray-500">Wajib diisi, maksimal 150 karakter.</p>
                        @error('alasan')
                            <p role="alert" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <label for="report-description" class="block text-sm font-semibold text-gray-800">Deskripsi kejadian</label>
                            <span id="report-description-count" class="text-xs text-gray-500" aria-live="polite">0 / 16.383</span>
                        </div>
                        <textarea id="report-description" name="deskripsi" rows="5" maxlength="16383"
                            placeholder="Ceritakan kejadian atau informasi yang perlu diketahui Admin."
                            class="w-full resize-y rounded-lg border border-gray-300 px-3.5 py-3 text-sm text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100">{{ old('deskripsi') }}</textarea>
                        <p class="mt-1.5 text-xs text-gray-500">Opsional, maksimal 16.383 karakter.</p>
                        @error('deskripsi')
                            <p role="alert" class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-gray-200 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                    <button type="button" data-report-dialog-close
                        class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-50">Batal</button>
                    <button type="submit"
                        class="rounded-lg bg-red-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-red-800">Kirim Laporan</button>
                </div>
            </form>
        </dialog>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const reportDialog = document.getElementById('report-provider-dialog');
            const openReportButton = document.querySelector('[data-report-dialog-open]');
            const description = document.getElementById('report-description');
            const descriptionCount = document.getElementById('report-description-count');

            if (reportDialog && openReportButton) {
                openReportButton.addEventListener('click', function () {
                    reportDialog.showModal();
                });

                reportDialog.querySelectorAll('[data-report-dialog-close]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        reportDialog.close();
                    });
                });

                reportDialog.addEventListener('click', function (event) {
                    if (event.target === reportDialog) {
                        reportDialog.close();
                    }
                });

                if (reportDialog.hasAttribute('data-open-on-load')) {
                    reportDialog.showModal();
                }
            }

            if (description && descriptionCount) {
                const updateDescriptionCount = function () {
                    descriptionCount.textContent = `${description.value.length.toLocaleString('id-ID')} / 16.383`;
                };

                description.addEventListener('input', updateDescriptionCount);
                updateDescriptionCount();
            }
        });
    </script>

</body>
</html>
