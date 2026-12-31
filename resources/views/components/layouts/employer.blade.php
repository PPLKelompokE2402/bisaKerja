@props(['title' => 'bisaKerja', 'bodyAttributes' => ''])

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title }} - bisaKerja</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
        @stack('scripts')
    </head>
    <body class="min-h-screen bg-white font-sans text-gray-900 antialiased" {!! $bodyAttributes !!}>
        <x-app-header />

        <div class="flex min-h-[calc(100vh-4rem)]">
            <aside class="hidden w-64 shrink-0 border-r border-gray-200 bg-white px-5 py-6 md:block" aria-label="Navigasi penyedia pekerjaan">
                <nav class="flex flex-col gap-1 text-sm">
                    <a href="{{ route('home') }}"
                        @class([
                            'rounded-lg px-3 py-3 transition',
                            'bg-brand-100 font-medium text-brand-800' => request()->routeIs('home') && request()->query('view') !== 'pelamar-saya',
                            'text-gray-700 hover:bg-gray-100' => ! (request()->routeIs('home') && request()->query('view') !== 'pelamar-saya'),
                        ])>
                        Beranda
                    </a>
                    <a href="{{ route('employer.vacancies.index') }}"
                        @class([
                            'rounded-lg px-3 py-3 transition',
                            'bg-brand-100 font-medium text-brand-800' => request()->routeIs('employer.vacancies.*'),
                            'text-gray-700 hover:bg-gray-100' => ! request()->routeIs('employer.vacancies.*'),
                        ])>
                        Lowongan Saya
                    </a>
                    @if (auth()->user()?->isEmployer())
                        <a href="{{ route('home', ['view' => 'pelamar-saya']) }}"
                            @class([
                                'rounded-lg px-3 py-3 transition',
                                'bg-brand-100 font-medium text-brand-800' => request()->routeIs('provider.applicants.*') || (request()->routeIs('home') && request()->query('view') === 'pelamar-saya'),
                                'text-gray-700 hover:bg-gray-100' => ! (request()->routeIs('provider.applicants.*') || (request()->routeIs('home') && request()->query('view') === 'pelamar-saya')),
                            ])>
                            Pelamar Saya
                        </a>
                    @endif
                    <a href="{{ route('chat.index') }}"
                        @class([
                            'rounded-lg px-3 py-3 transition',
                            'bg-brand-100 font-medium text-brand-800' => request()->routeIs('chat.*'),
                            'text-gray-700 hover:bg-gray-100' => ! request()->routeIs('chat.*'),
                        ])>
                        Chat
                    </a>
                    @if (auth()->user()?->isEmployer())
                        <a href="{{ route('ulasan.index') }}"
                            @class([
                                'rounded-lg px-3 py-3 transition',
                                'bg-brand-100 font-medium text-brand-800' => request()->routeIs('ulasan.*'),
                                'text-gray-700 hover:bg-gray-100' => ! request()->routeIs('ulasan.*'),
                            ])>
                            Ulasan Pekerja
                        </a>
                    @endif
                    <a href="{{ route('provider.biodata') }}"
                        @class([
                            'rounded-lg px-3 py-3 transition',
                            'bg-brand-100 font-medium text-brand-800' => request()->routeIs('provider.biodata', 'provider.profile.*'),
                            'text-gray-700 hover:bg-gray-100' => ! request()->routeIs('provider.biodata', 'provider.profile.*'),
                        ])>
                        Profil
                    </a>
                </nav>
            </aside>

            <main class="min-w-0 flex-1 bg-brand-50 px-6 py-8 lg:px-8">
                <nav class="mb-6 flex flex-wrap gap-3 border-b border-gray-200 pb-3 text-sm md:hidden" aria-label="Navigasi seluler penyedia pekerjaan">
                    <a href="{{ route('home') }}" class="{{ request()->routeIs('home') && request()->query('view') !== 'pelamar-saya' ? 'font-semibold text-brand-800' : 'text-gray-600' }}">Beranda</a>
                    <a href="{{ route('employer.vacancies.index') }}" class="{{ request()->routeIs('employer.vacancies.*') ? 'font-semibold text-brand-800' : 'text-gray-600' }}">Lowongan Saya</a>
                    @if (auth()->user()?->isEmployer())
                        <a href="{{ route('home', ['view' => 'pelamar-saya']) }}" class="{{ request()->routeIs('provider.applicants.*') ? 'font-semibold text-brand-800' : 'text-gray-600' }}">Pelamar Saya</a>
                    @endif
                    <a href="{{ route('chat.index') }}" class="{{ request()->routeIs('chat.*') ? 'font-semibold text-brand-800' : 'text-gray-600' }}">Chat</a>
                    @if (auth()->user()?->isEmployer())
                        <a href="{{ route('ulasan.index') }}" class="{{ request()->routeIs('ulasan.*') ? 'font-semibold text-brand-800' : 'text-gray-600' }}">Ulasan Pekerja</a>
                    @endif
                    <a href="{{ route('provider.biodata') }}" class="{{ request()->routeIs('provider.biodata', 'provider.profile.*') ? 'font-semibold text-brand-800' : 'text-gray-600' }}">Profil</a>
                </nav>

                @if (session('error'))
                    <div class="mb-6 rounded-lg border border-red-300 bg-white px-4 py-3 text-sm text-red-800" role="alert">
                        {{ session('error') }}
                    </div>
                @endif

                @if (session('status'))
                    <div class="mb-6 rounded-lg border border-brand-600/30 bg-white px-4 py-3 text-sm text-brand-800" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </body>
</html>

