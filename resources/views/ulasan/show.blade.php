<x-layouts.employer title="Detail Ulasan Pekerja">
    @php
        $worker = $ulasan->penerimaUlasan;
        $vacancy = $ulasan->lamaran?->lowongan;
        $workerName = $worker?->nama ?? 'Pekerja';
        $initials = collect(preg_split('/\s+/', trim($workerName)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('') ?: 'P';
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('ulasan.index') }}" class="inline-flex items-center text-sm font-medium text-brand-700 hover:underline">
                    &larr; Kembali ke Ulasan Pekerja
                </a>
                <h1 class="mt-3 text-2xl font-semibold text-brand-700">Detail Ulasan Pekerja</h1>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('ulasan.edit', $ulasan) }}"
                   class="rounded-lg border border-brand-700 bg-white px-4 py-2 text-sm font-semibold text-brand-700 transition hover:bg-brand-50">
                    Edit Ulasan
                </a>
                <form id="delete-form-detail-{{ $ulasan->id_ulasan }}"
                      method="POST"
                      action="{{ route('ulasan.destroy', $ulasan) }}"
                      class="inline">
                    @csrf
                    @method('DELETE')
                    <button type="button"
                            data-delete-review-trigger
                            data-form-id="delete-form-detail-{{ $ulasan->id_ulasan }}"
                            data-worker-name="{{ $workerName }}"
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-red-700">
                        Hapus Ulasan
                    </button>
                </form>
            </div>
        </div>

        <article class="rounded-xl border border-gray-200 bg-white shadow-sm">
            {{-- Informasi Pekerja & Lowongan --}}
            <div class="border-b border-gray-200 p-6">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center">
                    @if (filled($worker?->foto_profil))
                        <img src="{{ asset('storage/' . $worker->foto_profil) }}"
                             alt="Foto {{ $workerName }}"
                             class="h-16 w-16 shrink-0 rounded-full border border-gray-200 object-cover">
                    @else
                        <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-800">
                            {{ $initials }}
                        </div>
                    @endif

                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg font-semibold text-gray-900">{{ $workerName }}</h2>
                        <p class="text-sm font-medium text-brand-700">{{ $vacancy?->judul ?? 'Pekerjaan' }}</p>
                        @if (filled($worker?->keahlian))
                            <p class="mt-1 text-xs text-gray-500">Keahlian: {{ $worker->keahlian }}</p>
                        @endif
                    </div>
                </div>

                <dl class="mt-5 grid grid-cols-1 gap-4 rounded-xl border border-gray-100 bg-brand-50/60 p-4 text-sm sm:grid-cols-3">
                    <div>
                        <dt class="text-xs text-gray-500">Lokasi Pekerjaan</dt>
                        <dd class="mt-0.5 font-medium text-gray-800">{{ $vacancy?->lokasi ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Upah Pekerjaan</dt>
                        <dd class="mt-0.5 font-medium text-gray-800">
                            {{ $vacancy?->upah !== null ? 'Rp ' . number_format((float) $vacancy->upah, 0, ',', '.') : '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs text-gray-500">Tanggal Ulasan</dt>
                        <dd class="mt-0.5 font-medium text-gray-800">
                            {{ $ulasan->tanggal_ulasan?->format('d M Y, H:i') ?? '-' }}
                        </dd>
                    </div>
                </dl>
            </div>

            {{-- Penilaian & Komentar --}}
            <div class="space-y-4 p-6">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Rating Penilaian</h3>
                    <div class="mt-2 flex items-center gap-3">
                        @include('ulasan.partials.star-rating-display', ['rating' => $ulasan->rating, 'size' => 'lg', 'showText' => false])
                        <span class="text-base font-bold text-gray-900">{{ $ulasan->rating }} dari 5 bintang</span>
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Komentar Ulasan</h3>
                    <div class="mt-2 rounded-xl border border-gray-200 bg-gray-50/70 p-4 text-sm leading-relaxed whitespace-pre-line text-gray-800">{{ $ulasan->komentar }}</div>
                </div>
            </div>
        </article>
    </div>

    @include('ulasan.partials.delete-modal')
</x-layouts.employer>
