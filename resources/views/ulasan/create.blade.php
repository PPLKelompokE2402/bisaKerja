<x-layouts.employer title="Beri Ulasan Pekerja">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('ulasan.index') }}" class="inline-flex items-center text-sm font-medium text-brand-700 hover:underline">
                &larr; Kembali ke Ulasan Pekerja
            </a>
            <h1 class="mt-3 text-2xl font-semibold text-brand-700">Beri Ulasan Pekerja</h1>
            <p class="mt-1 text-sm text-gray-600">
                Bagikan penilaian dan masukan Anda setelah pekerja menyelesaikan tugasnya.
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-800" role="alert">
                <p class="text-sm font-semibold">Mohon periksa kembali isian formulir ulasan:</p>
                <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-red-700">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($eligibleApplications->isEmpty() && $selectedApplication === null)
            <div class="rounded-xl border border-gray-200 bg-white p-8 text-center shadow-sm">
                <h2 class="text-base font-semibold text-gray-900">Belum ada pekerjaan selesai yang siap diulas</h2>
                <p class="mt-1 text-sm text-gray-500">
                    Ulasan hanya dapat dikirimkan apabila lamaran telah diterima dan status pekerjaan sudah selesai.
                </p>
                <div class="mt-5 flex justify-center gap-3">
                    <a href="{{ route('ulasan.index') }}"
                       class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                        Kembali
                    </a>
                    <a href="{{ route('home', ['view' => 'pelamar-saya']) }}"
                       class="rounded-lg bg-brand-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-brand-800">
                        Lihat Pelamar Saya
                    </a>
                </div>
            </div>
        @else
            <form method="POST" action="{{ route('ulasan.store') }}" class="rounded-xl border border-gray-200 bg-white shadow-sm">
                @csrf

                <div class="space-y-6 p-6">
                    {{-- Pemilihan Pekerja & Lamaran --}}
                    <div>
                        <label for="id_lamaran" class="mb-1.5 block text-sm font-semibold text-brand-700">
                            Pekerja &amp; Pekerjaan yang Diselesaikan <span class="text-red-500">*</span>
                        </label>
                        <select id="id_lamaran"
                                name="id_lamaran"
                                required
                                class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-800 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none">
                            <option value="" disabled @selected(old('id_lamaran', $selectedApplication?->id_lamaran) === null)>
                                Pilih pekerja yang telah menyelesaikan tugas...
                            </option>
                            @foreach ($eligibleApplications as $app)
                                @php
                                    $worker = $app->pencari;
                                    $vacancy = $app->lowongan;
                                @endphp
                                <option value="{{ $app->id_lamaran }}"
                                        data-worker="{{ $worker?->nama ?? 'Pekerja' }}"
                                        data-job="{{ $vacancy?->judul ?? 'Pekerjaan' }}"
                                        data-location="{{ $vacancy?->lokasi ?? '-' }}"
                                        data-applied="{{ $app->tanggal_lamaran?->format('d M Y') ?? '-' }}"
                                        data-finished="{{ $app->tanggal_selesai?->format('d M Y') ?? 'Selesai' }}"
                                        @selected((string) old('id_lamaran', $selectedApplication?->id_lamaran) === (string) $app->id_lamaran)>
                                    {{ $worker?->nama ?? 'Pekerja' }} — {{ $vacancy?->judul ?? 'Pekerjaan' }}
                                </option>
                            @endforeach
                        </select>
                        @error('id_lamaran')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Ringkasan Informasi Lamaran Terpilih --}}
                    @php
                        $previewApp = $eligibleApplications->firstWhere('id_lamaran', (int) old('id_lamaran', $selectedApplication?->id_lamaran));
                    @endphp
                    <div id="selected-application-card"
                         class="rounded-xl border border-brand-600/20 bg-brand-50 p-4 text-sm {{ $previewApp ? '' : 'hidden' }}">
                        <p class="text-xs font-semibold uppercase tracking-wide text-brand-700">Ringkasan Tugas Pekerja</p>
                        <dl class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                            <div>
                                <dt class="text-xs text-gray-500">Nama Pekerja</dt>
                                <dd id="preview-worker" class="font-semibold text-gray-900">{{ $previewApp?->pencari?->nama ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Nama Pekerjaan</dt>
                                <dd id="preview-job" class="font-semibold text-gray-900">{{ $previewApp?->lowongan?->judul ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Lokasi</dt>
                                <dd id="preview-location" class="text-gray-700">{{ $previewApp?->lowongan?->lokasi ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Status Tugas</dt>
                                <dd id="preview-finished" class="font-medium text-emerald-700">
                                    Diterima &bull; {{ $previewApp?->tanggal_selesai?->format('d M Y') ?? 'Selesai' }}
                                </dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Input Rating Bintang 1-5 --}}
                    <div>
                        <span class="mb-1.5 block text-sm font-semibold text-brand-700">
                            Rating Penilaian (1–5 Bintang) <span class="text-red-500">*</span>
                        </span>
                        @include('ulasan.partials.star-rating-input', ['selected' => old('rating')])
                        @error('rating')
                            <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Input Komentar --}}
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
                                  placeholder="Tuliskan penilaian Anda mengenai kedisiplinan, hasil kerja, dan komunikasi pekerja..."
                                  class="w-full rounded-lg border border-gray-300 bg-white px-3.5 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-brand-600 focus:ring-2 focus:ring-brand-600/20 focus:outline-none">{{ old('komentar') }}</textarea>
                        <div class="mt-1 flex items-center justify-between text-xs text-gray-500">
                            <span>Minimal 5 karakter, maksimal 1000 karakter.</span>
                            <span id="komentar-counter">{{ mb_strlen((string) old('komentar', '')) }} / 1000</span>
                        </div>
                        @error('komentar')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-gray-200 px-6 py-4">
                    <p class="text-xs text-gray-500">Bidang bertanda (*) wajib diisi.</p>
                    <div class="flex gap-2">
                        <a href="{{ route('ulasan.index') }}"
                           class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-100">
                            Batal
                        </a>
                        <button type="submit"
                                class="rounded-lg bg-brand-700 px-5 py-2 text-sm font-semibold text-white transition hover:bg-brand-800">
                            Kirim Ulasan
                        </button>
                    </div>
                </div>
            </form>
        @endif
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const selectEl = document.getElementById('id_lamaran');
                const previewCard = document.getElementById('selected-application-card');
                const previewWorker = document.getElementById('preview-worker');
                const previewJob = document.getElementById('preview-job');
                const previewLocation = document.getElementById('preview-location');
                const previewFinished = document.getElementById('preview-finished');

                if (selectEl && previewCard) {
                    const syncPreview = () => {
                        const option = selectEl.options[selectEl.selectedIndex];
                        if (!option || !option.value) {
                            previewCard.classList.add('hidden');
                            return;
                        }
                        previewWorker.textContent = option.dataset.worker || '-';
                        previewJob.textContent = option.dataset.job || '-';
                        previewLocation.textContent = option.dataset.location || '-';
                        previewFinished.textContent = `Diterima • ${option.dataset.finished || 'Selesai'}`;
                        previewCard.classList.remove('hidden');
                    };
                    selectEl.addEventListener('change', syncPreview);
                }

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

