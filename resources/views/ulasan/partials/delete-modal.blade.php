<dialog id="delete-review-dialog"
        aria-labelledby="delete-review-title"
        class="m-auto w-full max-w-md rounded-xl border border-gray-200 bg-white p-0 shadow-xl backdrop:bg-black/40">
    <div class="p-6">
        <div class="flex items-start gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-red-100 text-red-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
                </svg>
            </div>
            <div>
                <h2 id="delete-review-title" class="text-base font-semibold text-gray-900">Hapus Ulasan Pekerja?</h2>
                <p id="delete-review-message" class="mt-1 text-sm text-gray-600">
                    Ulasan yang dihapus tidak dapat dikembalikan. Data lamaran dan pekerjaan tetap tersimpan.
                </p>
            </div>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <button type="button"
                    id="cancel-delete-review"
                    class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                Batal
            </button>
            <button type="button"
                    id="confirm-delete-review"
                    class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-red-700">
                Ya, Hapus Ulasan
            </button>
        </div>
    </div>
</dialog>

@once
    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const dialog = document.getElementById('delete-review-dialog');
                const messageEl = document.getElementById('delete-review-message');
                const cancelBtn = document.getElementById('cancel-delete-review');
                const confirmBtn = document.getElementById('confirm-delete-review');
                let targetForm = null;

                if (!dialog || !cancelBtn || !confirmBtn) return;

                document.querySelectorAll('[data-delete-review-trigger]').forEach((button) => {
                    button.addEventListener('click', () => {
                        const formId = button.getAttribute('data-form-id');
                        const workerName = button.getAttribute('data-worker-name') || 'pekerja ini';
                        targetForm = formId ? document.getElementById(formId) : button.closest('form');

                        if (messageEl) {
                            messageEl.textContent = `Yakin ingin menghapus ulasan untuk ${workerName}? Data pekerjaan, lamaran, dan pekerja tidak akan terhapus.`;
                        }

                        if (typeof dialog.showModal === 'function') {
                            dialog.showModal();
                        } else if (targetForm && window.confirm(messageEl?.textContent || 'Yakin ingin menghapus ulasan ini?')) {
                            targetForm.submit();
                        }
                    });
                });

                cancelBtn.addEventListener('click', () => {
                    targetForm = null;
                    dialog.close();
                });

                confirmBtn.addEventListener('click', () => {
                    if (targetForm) {
                        targetForm.submit();
                    }
                    dialog.close();
                });
            });
        </script>
    @endpush
@endonce

