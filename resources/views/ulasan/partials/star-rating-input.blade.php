@props([
    'selected' => null,
])

@php
    $selectedRating = (int) old('rating', $selected ?? 0);
    $labels = [
        1 => 'Sangat Kurang',
        2 => 'Kurang',
        3 => 'Cukup Baik',
        4 => 'Baik',
        5 => 'Sangat Baik',
    ];
@endphp

<div class="space-y-2" data-star-rating>
    <div class="flex flex-wrap items-center gap-2" role="radiogroup" aria-label="Pilih rating bintang 1 sampai 5">
        @for ($star = 1; $star <= 5; $star++)
            <label for="rating-{{ $star }}"
                   data-star-label="{{ $star }}"
                   class="group relative inline-flex cursor-pointer items-center justify-center rounded-lg border px-2.5 py-2 transition focus-within:ring-2 focus-within:ring-brand-600/30 {{ $star <= $selectedRating ? 'border-amber-300 bg-amber-50' : 'border-gray-200 bg-white hover:border-amber-300 hover:bg-amber-50/50' }}">
                <input type="radio"
                       id="rating-{{ $star }}"
                       name="rating"
                       value="{{ $star }}"
                       @checked($selectedRating === $star)
                       required
                       class="sr-only">
                <svg data-star-icon="{{ $star }}"
                     class="h-7 w-7 transition {{ $star <= $selectedRating ? 'text-amber-400' : 'text-gray-300 group-hover:text-amber-300' }}"
                     viewBox="0 0 20 20"
                     fill="currentColor"
                     aria-hidden="true">
                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.957a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.368 2.448a1 1 0 00-.364 1.118l1.286 3.957c.3.921-.755 1.688-1.54 1.118l-3.368-2.448a1 1 0 00-1.176 0l-3.368 2.448c-.784.57-1.838-.197-1.539-1.118l1.285-3.957a1 1 0 00-.364-1.118L2.063 9.384c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.951-.69l1.285-3.957z" />
                </svg>
                <span class="ml-1 text-xs font-semibold text-gray-700">{{ $star }}</span>
            </label>
        @endfor

        <span id="rating-caption" class="ml-1 text-sm font-medium text-brand-700">
            {{ $selectedRating >= 1 && $selectedRating <= 5 ? $selectedRating . ' Bintang — ' . $labels[$selectedRating] : 'Pilih 1 sampai 5 bintang' }}
        </span>
    </div>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const labelsMap = {
                    1: '1 Bintang — Sangat Kurang',
                    2: '2 Bintang — Kurang',
                    3: '3 Bintang — Cukup Baik',
                    4: '4 Bintang — Baik',
                    5: '5 Bintang — Sangat Baik',
                };

                document.querySelectorAll('[data-star-rating]').forEach((container) => {
                    const radios = container.querySelectorAll('input[type="radio"][name="rating"]');
                    const caption = container.querySelector('#rating-caption');

                    const paintStars = (activeValue) => {
                        for (let i = 1; i <= 5; i++) {
                            const labelEl = container.querySelector(`[data-star-label="${i}"]`);
                            const iconEl = container.querySelector(`[data-star-icon="${i}"]`);
                            if (!labelEl || !iconEl) continue;

                            const isActive = i <= activeValue;
                            labelEl.classList.toggle('border-amber-300', isActive);
                            labelEl.classList.toggle('bg-amber-50', isActive);
                            labelEl.classList.toggle('border-gray-200', !isActive);
                            labelEl.classList.toggle('bg-white', !isActive);

                            iconEl.classList.toggle('text-amber-400', isActive);
                            iconEl.classList.toggle('text-gray-300', !isActive);
                        }
                    };

                    const getSelectedValue = () => {
                        const checked = container.querySelector('input[type="radio"][name="rating"]:checked');
                        return checked ? Number.parseInt(checked.value, 10) : 0;
                    };

                    radios.forEach((radio) => {
                        radio.addEventListener('change', () => {
                            const val = Number.parseInt(radio.value, 10);
                            paintStars(val);
                            if (caption) {
                                caption.textContent = labelsMap[val] || 'Pilih 1 sampai 5 bintang';
                            }
                        });
                    });

                    for (let i = 1; i <= 5; i++) {
                        const labelEl = container.querySelector(`[data-star-label="${i}"]`);
                        if (!labelEl) continue;

                        labelEl.addEventListener('mouseenter', () => paintStars(i));
                        labelEl.addEventListener('mouseleave', () => paintStars(getSelectedValue()));
                    }
                });
            });
        </script>
    @endpush
@endonce

