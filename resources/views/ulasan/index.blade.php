@use('Illuminate\Support\Str')

<x-layouts.employer title="Ulasan Pekerja">
    <div class="mx-auto max-w-5xl space-y-8">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-semibold text-brand-700">Ulasan Pekerja</h1>
                <p class="mt-1 text-sm text-gray-600">
                    Berikan penilaian dan ulasan untuk pekerja yang telah menyelesaikan tugas pada lowongan Anda.
                </p>
            </div>

            @if ($pendingReviews->isNotEmpty())
                <a href="{{ route('ulasan.create') }}"
                   class="inline-flex items-center justify-center rounded-lg bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800">
                    + Beri Ulasan
                </a>
            @endif
        </div>

        {{-- Ringkasan Statistik Ulasan --}}
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-3" aria-label="Ringkasan ulasan">
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-xs font-medium text-gray-500">Total Ulasan Diberikan</h2>
                <p class="mt-2 text-2xl font-bold text-brand-700">{{ $totalReviews }}</p>
            </article>
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-xs font-medium text-gray-500">Rata-rata Rating Diberikan</h2>
                <p class="mt-2 text-2xl font-bold text-brand-700">
                    {{ $averageGivenRating !== null ? $averageGivenRating . ' / 5' : '—' }}
                </p>
            </article>
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-xs font-medium text-gray-500">Pekerja Siap Diulas</h2>
                <p class="mt-2 text-2xl font-bold text-brand-700">{{ $pendingReviews->count() }}</p>
            </article>
        </section>

        {{-- Daftar Pekerja Selesai yang Belum Diulas --}}
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm" aria-labelledby="pending-reviews-title">
            <div class="flex flex-col justify-between gap-2 border-b border-gray-100 pb-4 sm:flex-row sm:items-center">
                <div>
                    <h2 id="pending-reviews-title" class="text-lg font-semibold text-brand-700">
                        Pekerjaan Selesai Menunggu Ulasan
                    </h2>
                    <p class="text-xs text-gray-500">
                        Hanya pekerja dengan lamaran berstatus diterima dan pekerjaan selesai yang dapat diberi ulasan.
                    </p>
                </div>
            </div>

            @if ($pendingReviews->isNotEmpty())
                <div class="mt-4 divide-y divide-gray-100">
                    @foreach ($pendingReviews as $item)
                        @php
                            $worker = $item->pencari;
                            $vacancy = $item->lowongan;
                            $workerName = $worker?->nama ?? 'Pekerja';
                            $initials = collect(preg_split('/\s+/', trim($workerName)) ?: [])
                                ->filter()
                                ->take(2)
                                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('') ?: 'P';
                        @endphp
                        <div class="flex flex-col justify-between gap-4 py-4 sm:flex-row sm:items-center">
                            <div class="flex items-center gap-3.5">
                                @if (filled($worker?->foto_profil))
                                    <img src="{{ asset('storage/' . $worker->foto_profil) }}"
                                         alt="Foto {{ $workerName }}"
                                         class="h-11 w-11 shrink-0 rounded-full border border-gray-200 object-cover">
                                @else
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">
                                        {{ $initials }}
                                    </div>
                                @endif
                                <div>
                                    <p class="text-sm font-semibold text-gray-900">{{ $workerName }}</p>
                                    <p class="text-xs font-medium text-brand-700">
                                        {{ $vacancy?->judul ?? 'Pekerjaan' }}
                                        @if ($vacancy?->lokasi)
                                            <span class="font-normal text-gray-500">&bull; {{ $vacancy->lokasi }}</span>
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs text-gray-500">
                                        Status: <span class="font-medium text-emerald-700">Selesai</span>
                                        @if ($item->tanggal_selesai)
                                            &bull; Selesai pada {{ $item->tanggal_selesai->format('d M Y') }}
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <a href="{{ route('ulasan.create', ['lamaran' => $item->id_lamaran]) }}"
                               class="inline-flex items-center justify-center rounded-lg border border-brand-700 bg-white px-4 py-2 text-xs font-semibold text-brand-700 transition hover:bg-brand-50">
                                Beri Ulasan
                            </a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-4 rounded-lg border border-dashed border-gray-200 bg-brand-50/50 px-4 py-6 text-center text-sm text-gray-600">
                    Saat ini tidak ada pekerja selesai yang menunggu ulasan Anda.
                </div>
            @endif
        </section>

        {{-- Daftar Riwayat Ulasan yang Pernah Dibuat --}}
        <section class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm" aria-labelledby="reviews-history-title">
            <div class="border-b border-gray-100 pb-4">
                <h2 id="reviews-history-title" class="text-lg font-semibold text-brand-700">
                    Riwayat Ulasan Saya
                </h2>
                <p class="text-xs text-gray-500">
                    Daftar ulasan yang telah Anda berikan kepada pekerja.
                </p>
            </div>

            @if ($reviews->isNotEmpty())
                <div class="mt-4 divide-y divide-gray-200">
                    @foreach ($reviews as $review)
                        @php
                            $worker = $review->penerimaUlasan;
                            $vacancy = $review->lamaran?->lowongan;
                            $workerName = $worker?->nama ?? 'Pekerja';
                            $initials = collect(preg_split('/\s+/', trim($workerName)) ?: [])
                                ->filter()
                                ->take(2)
                                ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
                                ->implode('') ?: 'P';
                        @endphp
                        <article class="flex flex-col justify-between gap-4 py-5 md:flex-row md:items-start">
                            <div class="flex min-w-0 flex-1 gap-3.5">
                                @if (filled($worker?->foto_profil))
                                    <img src="{{ asset('storage/' . $worker->foto_profil) }}"
                                         alt="Foto {{ $workerName }}"
                                         class="h-12 w-12 shrink-0 rounded-full border border-gray-200 object-cover">
                                @else
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-brand-100 text-sm font-bold text-brand-800">
                                        {{ $initials }}
                                    </div>
                                @endif

                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                        <h3 class="text-base font-semibold text-gray-900">{{ $workerName }}</h3>
                                        @include('ulasan.partials.star-rating-display', ['rating' => $review->rating, 'size' => 'sm'])
                                    </div>

                                    <p class="text-xs font-medium text-brand-700">
                                        Pekerjaan: {{ $vacancy?->judul ?? 'Lowongan' }}
                                        @if ($review->tanggal_ulasan)
                                            <span class="font-normal text-gray-400">&bull; {{ $review->tanggal_ulasan->format('d M Y, H:i') }}</span>
                                        @endif
                                    </p>

                                    <p class="text-sm leading-relaxed text-gray-700">
                                        {{ Str::limit($review->komentar, 220) }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <a href="{{ route('ulasan.show', $review) }}"
                                   class="rounded-lg border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                    Detail
                                </a>
                                <a href="{{ route('ulasan.edit', $review) }}"
                                   class="rounded-lg border border-brand-600/40 bg-brand-50 px-3 py-1.5 text-xs font-medium text-brand-800 transition hover:bg-brand-100">
                                    Edit
                                </a>
                                <form id="delete-form-{{ $review->id_ulasan }}"
                                      method="POST"
                                      action="{{ route('ulasan.destroy', $review) }}"
                                      class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="button"
                                            data-delete-review-trigger
                                            data-form-id="delete-form-{{ $review->id_ulasan }}"
                                            data-worker-name="{{ $workerName }}"
                                            class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 transition hover:bg-red-100">
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($reviews->hasPages())
                    <div class="mt-6 border-t border-gray-100 pt-4">
                        {{ $reviews->links() }}
                    </div>
                @endif
            @else
                <div class="mt-6 rounded-xl border border-dashed border-gray-300 bg-brand-50/40 px-6 py-12 text-center">
                    <svg class="mx-auto h-10 w-10 text-brand-700/50" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                    </svg>
                    <h3 class="mt-3 text-base font-semibold text-gray-900">Belum ada ulasan</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Ulasan yang Anda berikan kepada pekerja setelah menyelesaikan pekerjaan akan tampil di sini.
                    </p>
                    @if ($pendingReviews->isNotEmpty())
                        <a href="{{ route('ulasan.create') }}"
                           class="mt-4 inline-flex items-center rounded-lg bg-brand-700 px-4 py-2 text-xs font-semibold text-white transition hover:bg-brand-800">
                            Tulis Ulasan Pertama
                        </a>
                    @endif
                </div>
            @endif
        </section>
    </div>

    @include('ulasan.partials.delete-modal')
</x-layouts.employer>

