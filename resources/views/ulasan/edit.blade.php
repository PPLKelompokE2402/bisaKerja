<x-layouts.employer title="Edit Ulasan Pekerja">
    @php
        $worker = $ulasan->penerimaUlasan;
        $vacancy = $ulasan->lamaran?->lowongan;
    @endphp

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('ulasan.show', $ulasan) }}" class="inline-flex items-center text-sm font-medium text-brand-700 hover:underline">
                &larr; Kembali ke Detail Ulasan
            </a>
            <h1 class="mt-3 text-2xl font-semibold text-brand-700">Edit Ulasan Pekerja</h1>
            <p class="mt-1 text-sm text-gray-600">
                Perbarui rating atau komentar ulasan yang telah Anda berikan.
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800" role="alert">
                <p class="text-sm font-semibold">Mohon periksa kembali perubahan ulasan Anda:</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('ulasan.update', $ulasan) }}" class="rounded-xl border border-gray-200 bg-white shadow-sm">
            @csrf
            @method('PUT')

            <div class="space-y-6 p-6">
                {{-- Informasi Pekerja & Pekerjaan (Read-Only) --}}
                <div class="rounded-xl border border-brand-600/20 bg-brand-50 p-4 text-sm">
                    <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">Pekerja yang Diulas</p>
                    <dl class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-gray-500">Nama Pekerja</dt>
                            <dd class="font-semibold text-gray-900">{{ $worker?->nama ?? 'Pekerja' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Pekerjaan</dt>
                            <dd class="font-semibold text-gray-900">{{ $vacancy?->judul ?? 'Pekerjaan' }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Rating Bintang 1-5 --}}
                <div>
                    <span class="mb-1.5 block text-sm font-semibold text-brand-700">
                        Rating Penilaian (1–5 Bintang) <span class="text-red-500">*</span>
                    </span>
                    @include('ulasan.partials.star-rating-input', ['selected' => $ulasan->rating])
                    @error('rating')
                        <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Komentar --}}
                <div>
                    <label for="komentar" class="mb-1.5 block text-sm font-semibold text-brand-700">
                        Komentar / Ulasan <span class="text-red-500">*</span>
                    </label>
                    <textarea id="komentar"
                              name="komentar"
                              rows="5"
                              minlength="5"
                              maxlength="1000"
                              required
                              placeholder="Tuliskan penilaian Anda terhadap kinerja pekerja..."
                              class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none">{{ old('komentar', $ulasan->komentar) }}</textarea>
                    <div class="mt-1 flex items-center justify-between text-xs text-gray-500">
                        <span>Minimal 5 karakter, maksimal 1000 karakter.</span>
                        <span id="komentar-counter">{{ mb_strlen((string) old('komentar', $ulasan->komentar)) }} / 1000</span>
                    </div>
                    @error('komentar')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="flex items-center justify-between border-t border-gray-200 px-6 py-4">
                <p class="text-xs text-gray-500">Bidang bertanda (*) wajib diisi.</p>
                <div class="flex gap-2">
                    <a href="{{ route('ulasan.show', $ulasan) }}"
                       class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100">
                        Batal
                    </a>
                    <button type="submit"
                            class="rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-800">
                        Simpan Perubahan
                    </button>
                </div>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const commentInput = document.getElementById('komentar');
                const counterEl = document.getElementById('komentar-counter');
                if (commentInput && counterEl) {
                    commentInput.addEventListener('input', () => {
                        counterEl.textContent = `${commentInput.value.length} / 1000`;
                    });
                }
            });
        </script>
    @endpush
</x-layouts.employer>
