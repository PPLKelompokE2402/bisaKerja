
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Lowongan - bisaKerja</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 p-8">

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
        <div class="pt-4 border-t flex items-center justify-end gap-3">
            @if (auth()->check() && auth()->user()->role === 'pencari_kerja')
                <form method="POST" action="{{ route('chat.start') }}">
                    @csrf
                    <input type="hidden" name="id_lowongan" value="{{ $job->id_lowongan }}">
                    <button type="submit"
                        class="inline-block border border-emerald-700 text-emerald-700 hover:bg-emerald-50 font-semibold px-5 py-2.5 rounded-lg transition">
                        Chat Pemberi Kerja
                    </button>
                </form>
                @if (auth()->user()->status_akun === 'aktif')
                    <a href="{{ route('jobs.apply', $job->id_lowongan) }}"
                       class="inline-block bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-6 py-2.5 rounded-lg transition">
                        Lamar Sekarang
                    </a>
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
                   class="inline-block border border-emerald-700 text-emerald-800 hover:bg-emerald-50 font-semibold px-6 py-2.5 rounded-lg transition">
                    Masuk sebagai Pencari Kerja untuk melamar
                </a>
            @else
                <p class="text-sm text-gray-600">Fitur lamaran hanya tersedia untuk Pencari Kerja dengan akun aktif.</p>
            @endif
        </div>

    </div>

</body>
</html>
