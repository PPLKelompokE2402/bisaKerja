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
        <link rel="stylesheet" href="{{ asset('css/seeker-applications.css') }}">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="seeker-page min-h-screen bg-[#f3faf5] font-sans text-gray-800 antialiased">
        <x-app-header />

        <div class="seeker-layout">
            <aside class="seeker-sidebar">
                <x-seeker.sidebar />
            </aside>

            <main class="seeker-content">
                @include('chat.partials.workspace')
            </main>
        </div>
    </body>
    </html>
@endif
