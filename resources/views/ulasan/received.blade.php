

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ulasan Saya - bisaKerja</title>
    <link rel="stylesheet" href="{{ asset('css/seeker-applications.css') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="seeker-page min-h-screen bg-[#f3faf5] font-sans text-gray-800 antialiased">
    <x-app-header />

    <div class="seeker-layout">
        <aside class="seeker-sidebar">
            <x-seeker.sidebar />
        </aside>

        <main class="seeker-content">
            <div class="mx-auto max-w-4xl space-y-6">
                <div>
                    <h1 class="text-2xl font-bold text-brand-800 sm:text-3xl">Ulasan Saya</h1>
                    <p class="mt-1.5 text-sm text-[#718477]">
                        Lihat penilaian dan komentar dari penyedia pekerjaan setelah Anda menyelesaikan tugas.
                    </p>
                </div>

                @if (session('status'))
                    <div class="rounded-xl border border-brand-600/30 bg-white px-4 py-3 text-sm text-brand-800 shadow-sm" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="rounded-xl border border-red-300 bg-white px-4 py-3 text-sm text-red-800 shadow-sm" role="alert">
                        {{ session('error') }}
                    </div>
                @endif

                {{-- Ringkasan Rating Pekerja --}}
                <section class="grid grid-cols-1 gap-4 sm:grid-cols-2" aria-label="Ringkasan ulasan diterima">
                    <article class="rounded-2xl border border-[#e0ebe2] bg-white p-5 shadow-sm">
                        <h2 class="text-xs font-medium text-[#718477]">Total Ulasan Diterima</h2>
                        <p class="mt-2 text-2xl font-bold text-brand-800">{{ $totalReviews }}</p>
                    </article>
                    <article class="rounded-2xl border border-[#e0ebe2] bg-white p-5 shadow-sm">
                        <h2 class="text-xs font-medium text-[#718477]">Rata-rata Rating Anda</h2>
                        <div class="mt-2 flex items-center gap-3">
                            <span class="text-2xl font-bold text-brand-800">
                                {{ $averageRating !== null ? $averageRating . ' / 5' : '—' }}
                            </span>
                            @if ($averageRating !== null)
                                @include('ulasan.partials.star-rating-display', ['rating' => $averageRating, 'size' => 'sm', 'showText' => false])
                            @endif
                        </div>
                    </article>
                </section>

                {{-- Daftar Ulasan Diterima (Read-Only) --}}
                <section class="rounded-2xl border border-[#e0ebe2] bg-white p-6 shadow-sm" aria-label="Daftar ulasan diterima">
                    @if ($reviews->isNotEmpty())
                        <div class="divide-y divide-[#e8eee9]">
                            @foreach ($reviews as $review)
                                @php
                                    $provider = $review->pemberiUlasan;
                                    $vacancy = $review->lamaran?->lowongan;
                                    $providerDisplay = $provider?->nama_usaha ?: ($provider?->nama ?? 'Penyedia Pekerjaan');
                                    $initials = collect(preg_split('/\s+/', trim($providerDisplay)) ?: [])
                                        ->filter()
                                        ->take(2)
                                        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                        ->implode('') ?: 'PK';
                                @endphp
                                <article class="py-5 first:pt-0 last:pb-0">
                                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                                        <div class="flex items-center gap-3">
                                            @if (filled($provider?->foto_profil))
                                                <img src="{{ asset('storage/' . $provider->foto_profil) }}"
                                                     alt="Foto {{ $providerDisplay }}"
                                                     class="h-11 w-11 shrink-0 rounded-full border border-[#dce8df] object-cover">
                                            @else
                                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                                                    {{ $initials }}
                                                </div>
                                            @endif
                                            <div>
                                                <h2 class="text-base font-semibold text-gray-900">{{ $providerDisplay }}</h2>
                                                <p class="text-xs font-medium text-brand-700">
                                                    {{ $vacancy?->judul ?? 'Pekerjaan' }}
                                                    @if ($vacancy?->lokasi)
                                                        <span class="font-normal text-[#718477]">&bull; {{ $vacancy->lokasi }}</span>
                                                    @endif
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex flex-col items-start gap-1 sm:items-end">
                                            @include('ulasan.partials.star-rating-display', ['rating' => $review->rating, 'size' => 'sm'])
                                            @if ($review->tanggal_ulasan)
                                                <span class="text-xs text-[#718477]">
                                                    {{ $review->tanggal_ulasan->format('d M Y, H:i') }}
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="mt-3 rounded-xl border border-[#e8eee9] bg-[#f8fcfa] p-4 text-sm leading-relaxed whitespace-pre-line text-gray-700">{{ $review->komentar }}</div>
                                </article>
                            @endforeach
                        </div>

                        @if ($reviews->hasPages())
                            <div class="mt-6 border-t border-[#e8eee9] pt-4">
                                {{ $reviews->links() }}
                            </div>
                        @endif
                    @else
                        <div class="rounded-xl border border-dashed border-[#c8e6d2] bg-[#f8fcfa] px-6 py-12 text-center">
                            <svg class="mx-auto h-10 w-10 text-brand-700/50" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                            </svg>
                            <h2 class="mt-3 text-base font-semibold text-brand-800">Belum ada ulasan yang diterima</h2>
                            <p class="mt-1 text-sm text-[#718477]">
                                Ulasan dari penyedia pekerjaan akan tampil di sini setelah Anda menyelesaikan pekerjaan.
                            </p>
                        </div>
                    @endif
                </section>
            </div>
        </main>
    </div>
</body>
</html>
