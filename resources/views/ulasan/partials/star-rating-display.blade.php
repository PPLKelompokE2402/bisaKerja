@props([
    'rating' => 0,
    'size' => 'md',
    'showText' => true,
])

@php
    $numericRating = max(0, min(5, (int) round((float) $rating)));
    $iconSize = match ($size) {
        'sm' => 'h-4 w-4',
        'lg' => 'h-6 w-6',
        default => 'h-5 w-5',
    };
@endphp

<div class="inline-flex items-center gap-1.5" aria-label="Rating {{ $rating }} dari 5 bintang">
    <div class="flex items-center gap-0.5">
        @for ($i = 1; $i <= 5; $i++)
            <svg class="{{ $iconSize }} {{ $i <= $numericRating ? 'text-amber-400' : 'text-gray-300' }}"
                 viewBox="0 0 20 20"
                 fill="currentColor"
                 aria-hidden="true">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.368-2.448a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.838-.197-1.539-1.118l1.285-3.957a1 1 0 00-.364-1.118L2.063 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.285-3.957z" />
            </svg>
        @endfor
    </div>

    @if ($showText)
        <span class="text-xs font-semibold text-gray-700">{{ $rating }}/5</span>
    @endif
</div>

