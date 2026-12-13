@pushOnce('scripts')
    <script src="{{ asset('js/provider-navigation.js') }}" defer></script>
@endPushOnce

@php($homeBodyAttrs = 'data-provider-navigation data-login="' . e(route('login')) . '"')
<x-layouts.employer title="Beranda" :body-attributes="$homeBodyAttrs">
    <div class="mx-auto flex max-w-4xl flex-col items-center justify-center rounded-xl border border-gray-200 bg-white px-6 py-16 text-center shadow-sm">
        <h1 class="text-2xl font-semibold text-brand-700">Selamat Datang di bisaKerja!</h1>
        <p class="mt-2 text-sm text-gray-600">Anda berhasil masuk sebagai Pemberi Kerja.</p>

        <div class="mt-6 inline-block rounded-full bg-amber-100 px-4 py-2 text-xs font-medium text-amber-800" id="accountStatus">
            Memeriksa status akun...
        </div>
        <p id="provider-navigation-notice" class="mt-3 text-sm text-gray-600" role="status" hidden></p>

        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('employer.vacancies.index') }}"
                class="rounded-lg bg-brand-700 px-5 py-2.5 text-sm font-medium text-white transition hover:bg-brand-800">
                Kelola Lowongan Saya
            </a>
            <a href="{{ route('chat.index') }}"
                class="rounded-lg border border-brand-700 px-5 py-2.5 text-sm font-medium text-brand-700 transition hover:bg-brand-50">
                Buka Chat
            </a>
            <a href="{{ route('welcome') }}"
                class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                Lihat Halaman Utama
            </a>
        </div>
    </div>

    <script>
        const user = JSON.parse(sessionStorage.getItem('user') || '{}');
        const statusElement = document.getElementById('accountStatus');
        const serverStatus = @json(auth()->user()?->status_akun);
        const status = user.status_akun || serverStatus;

        if (statusElement) {
            if (status === 'menunggu_verifikasi') {
                statusElement.textContent = 'Akun Anda sedang menunggu verifikasi Admin.';
            } else if (status === 'aktif') {
                statusElement.className = 'mt-6 inline-block rounded-full bg-brand-100 px-4 py-2 text-xs font-medium text-brand-800';
                statusElement.textContent = 'Akun Anda sudah terverifikasi.';
            }
        }
    </script>
</x-layouts.employer>
