@if ($user->role === 'penyedia_pekerjaan')
    <x-layouts.employer title="Chat">
        @include('chat.partials.workspace')
    </x-layouts.employer>
@else
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Chat - bisaKerja</title>
        <script src="https://cdn.tailwindcss.com"></script>
    </head>
    <body class="min-h-screen bg-[#f3faf5] font-sans text-gray-900 antialiased">
        <header class="flex h-16 items-center justify-between border-b border-gray-200 bg-white px-6 lg:px-10">
            <a href="{{ route('home') }}" class="text-xl font-bold text-[#1d704f]">bisaKerja</a>
            <div class="flex items-center gap-4">
                <span class="text-sm font-medium text-[#1d704f]">Pencari Kerja</span>
                @include('components.logout-form', ['buttonClass' => 'rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50'])
            </div>
        </header>

        <div class="flex min-h-[calc(100vh-4rem)]">
            <aside class="hidden w-64 shrink-0 border-r border-gray-200 bg-white px-5 py-6 md:block">
                <nav class="flex flex-col gap-1 text-sm">
                    <a href="{{ route('jobs.index') }}"
                        class="rounded-lg px-3 py-3 text-gray-700 transition hover:bg-gray-100">
                        Beranda
                    </a>
                    <a href="{{ route('seeker.applications') }}"
                        class="rounded-lg px-3 py-3 text-gray-700 transition hover:bg-gray-100">
                        Lamaran Saya
                    </a>
                    <a href="{{ route('chat.index') }}" aria-current="page"
                        class="rounded-lg bg-[#e3f4eb] px-3 py-3 font-medium text-[#1d704f]">
                        Chat
                    </a>
                    <a href="{{ route('profile.edit') }}"
                        class="rounded-lg px-3 py-3 text-gray-700 transition hover:bg-gray-100">
                        Profil
                    </a>
                </nav>
            </aside>

            <main class="min-w-0 flex-1 px-6 py-8 lg:px-8">
                @include('chat.partials.workspace')
            </main>
        </div>
    </body>
    </html>
@endif
