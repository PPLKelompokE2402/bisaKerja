@php
    $isEmployer = $user->role === 'penyedia_pekerjaan';
    $roleLabel = $isEmployer ? 'Pemberi Kerja' : 'Pencari Kerja';
    $subtitle = $isEmployer
        ? 'Komunikasi langsung dengan pelamar dan pekerja harian'
        : 'Komunikasi langsung dengan pemberi pekerjaan';

    $initials = function (?string $name): string {
        $clean = trim((string) $name);
        if ($clean === '') {
            return 'U';
        }
        $parts = preg_split('/\s+/', $clean) ?: [];
        if (count($parts) >= 2) {
            return strtoupper(mb_substr($parts[0], 0, 1) . mb_substr($parts[1], 0, 1));
        }

        return strtoupper(mb_substr($clean, 0, 2));
    };
@endphp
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
    <!-- Header -->
    <header class="flex h-16 items-center justify-between border-b border-gray-200 bg-white px-6 lg:px-10">
        <a href="{{ route('home') }}" class="text-xl font-bold text-[#1f6b48]">bisaKerja</a>
        <div class="flex items-center gap-4">
            <span class="text-sm font-medium text-[#1f6b48]">{{ $roleLabel }}</span>
            @include('components.logout-form', ['buttonClass' => 'rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50'])
        </div>
    </header>

    <div class="flex min-h-[calc(100vh-4rem)]">
        <!-- Sidebar -->
        <aside class="hidden w-56 shrink-0 border-r border-gray-200 bg-white px-4 py-6 md:block">
            <nav class="flex flex-col gap-1.5 text-sm">
                @if ($isEmployer)
                    <a href="{{ route('employer.vacancies.index') }}"
                        class="rounded-lg px-3 py-2.5 text-gray-700 transition hover:bg-gray-100">
                        Lowongan Saya
                    </a>
                    <a href="{{ route('home', ['view' => 'pelamar-saya']) }}"
                        class="rounded-lg px-3 py-2.5 text-gray-700 transition hover:bg-gray-100">
                        Pelamar
                    </a>
                    <a href="{{ route('chat.index') }}" aria-current="page"
                        class="rounded-lg bg-[#e8f5ee] px-3 py-2.5 font-semibold text-[#1f6b48]">
                        Chat
                    </a>
                    <a href="{{ route('provider.biodata') }}"
                        class="rounded-lg px-3 py-2.5 text-gray-700 transition hover:bg-gray-100">
                        Profil
                    </a>
                @else
                    <a href="{{ route('jobs.index') }}"
                        class="rounded-lg px-3 py-2.5 text-gray-700 transition hover:bg-gray-100">
                        Beranda
                    </a>
                    <a href="{{ route('seeker.applications') }}"
                        class="rounded-lg px-3 py-2.5 text-gray-700 transition hover:bg-gray-100">
                        Lamaran Saya
                    </a>
                    <a href="{{ route('chat.index') }}" aria-current="page"
                        class="rounded-lg bg-[#e8f5ee] px-3 py-2.5 font-semibold text-[#1f6b48]">
                        Chat
                    </a>
                    <a href="{{ route('profile.edit') }}"
                        class="rounded-lg px-3 py-2.5 text-gray-700 transition hover:bg-gray-100">
                        Profil
                    </a>
                @endif
            </nav>
        </aside>

        <!-- Main Content -->
        <main class="min-w-0 flex-1 px-6 py-6 lg:px-10">
            <div class="mx-auto max-w-6xl">
                <h1 class="text-2xl font-bold text-[#1f6b48]">Chat</h1>
                <p class="mt-1 text-sm text-gray-600">{{ $subtitle }}</p>

                @if (session('error'))
                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        {{ session('error') }}
                    </div>
                @endif

                <div class="mt-5 flex h-[600px] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <!-- Panel Kiri: Daftar Percakapan -->
                    <section class="flex w-80 shrink-0 flex-col border-r border-gray-200 bg-white" aria-label="Daftar percakapan">
                        <div class="border-b border-gray-200 p-3">
                            <form method="GET" action="{{ route('chat.index') }}" class="relative">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <circle cx="11" cy="11" r="7" />
                                        <path d="m20 20-3.5-3.5" />
                                    </svg>
                                </span>
                                <input type="text" id="chat-search-input" name="search" value="{{ $search }}"
                                    placeholder="Cari percakapan..."
                                    class="w-full rounded-lg border border-gray-200 bg-gray-50 py-2 pr-3 pl-9 text-sm text-gray-800 placeholder:text-gray-400 focus:border-[#1f6b48] focus:bg-white focus:outline-none">
                            </form>
                        </div>

                        <div id="conversation-list" class="flex-1 divide-y divide-gray-100 overflow-y-auto">
                            @forelse ($conversations as $conv)
                                @php
                                    $counterpart = $conv->lawanBicaraUntuk($user);
                                    $counterpartName = $counterpart?->nama ?? $counterpart?->username ?? 'Pengguna';
                                    $lastMsg = $conv->pesanTerakhir;
                                    $lastTime = $lastMsg?->waktu_kirim ?? $conv->dibuat_pada;
                                    $isActive = $activeConversation && (int) $activeConversation->id_percakapan === (int) $conv->id_percakapan;
                                    $jobTitle = $conv->lowongan?->judul ?? 'Lowongan Pekerjaan';
                                @endphp
                                <a href="{{ route('chat.index', ['percakapan' => $conv->id_percakapan]) }}"
                                    data-conversation-item
                                    data-search-text="{{ strtolower($counterpartName . ' ' . $jobTitle . ' ' . ($lastMsg?->isi_pesan ?? '')) }}"
                                    class="flex items-start gap-3 px-4 py-3.5 transition hover:bg-gray-50 {{ $isActive ? 'bg-[#eaf6ef]' : '' }}">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-200 text-xs font-semibold text-gray-700">
                                        {{ $initials($counterpartName) }}
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-baseline justify-between gap-2">
                                            <p class="truncate text-sm font-semibold text-gray-900">{{ $counterpartName }}</p>
                                            <span class="shrink-0 text-[11px] text-gray-400">
                                                {{ $lastTime ? $lastTime->format('H.i') : '' }}
                                            </span>
                                        </div>
                                        <p class="truncate text-xs font-medium text-sky-600">
                                            {{ $isEmployer ? 'Pelamar — ' . $jobTitle : $jobTitle }}
                                        </p>
                                        <p class="mt-0.5 truncate text-xs text-gray-500">
                                            {{ $lastMsg?->isi_pesan ?? 'Belum ada pesan. Mulai percakapan...' }}
                                        </p>
                                    </div>
                                </a>
                            @empty
                                <div class="px-4 py-10 text-center text-xs text-gray-500">
                                    Belum ada percakapan.
                                </div>
                            @endforelse
                        </div>
                    </section>

                    <!-- Panel Kanan: Ruang Obrolan -->
                    <section class="flex min-w-0 flex-1 flex-col bg-white" aria-label="Ruang percakapan">
                        @if ($activeConversation)
                            @php
                                $partner = $activeConversation->lawanBicaraUntuk($user);
                                $partnerName = $partner?->nama ?? $partner?->username ?? 'Pengguna';
                                $job = $activeConversation->lowongan;
                                $partnerRoleText = $isEmployer ? 'Pelamar' : 'Pemberi Kerja';
                            @endphp
                            <!-- Chat Header -->
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-5 py-3.5">
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-200 text-xs font-semibold text-gray-700">
                                        {{ $initials($partnerName) }}
                                    </div>
                                    <div class="min-w-0">
                                        <h2 class="truncate text-sm font-bold text-gray-900">{{ $partnerName }}</h2>
                                        <p class="truncate text-xs text-gray-500">
                                            {{ $partnerRoleText }} &mdash; {{ $job?->judul ?? 'Lowongan' }}
                                            @if ($job?->lokasi)
                                                ({{ $job->lokasi }})
                                            @endif
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    @if ($isEmployer && $job)
                                        <a href="{{ route('home', ['view' => 'pelamar-saya']) }}"
                                            class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                            Lihat Profil
                                        </a>
                                        <a href="{{ route('employer.vacancies.edit', $job->id_lowongan) }}"
                                            class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                            Detail Lowongan
                                        </a>
                                    @elseif ($job)
                                        <a href="{{ route('jobs.show', $job->id_lowongan) }}"
                                            class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs font-medium text-gray-700 transition hover:bg-gray-50">
                                            Lihat Detail Lowongan
                                        </a>
                                    @endif
                                    <button type="button" disabled title="Fitur laporan akan segera tersedia"
                                        class="cursor-not-allowed rounded-md border border-gray-200 bg-gray-50 px-3 py-1.5 text-xs font-medium text-gray-500">
                                        Laporkan
                                    </button>
                                </div>
                            </div>

                            @if ($isEmployer && $job)
                                <div class="flex items-center justify-between border-b border-gray-100 bg-gray-50/70 px-5 py-2 text-xs text-gray-600">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span>
                                            Jadwal:
                                            <strong class="text-gray-800">
                                                {{ $job->waktu_pekerjaan ? $job->waktu_pekerjaan->format('d M Y, H:i') : 'Fleksibel' }}
                                            </strong>
                                        </span>
                                        <span>&bull;</span>
                                        <span>
                                            Upah:
                                            <strong class="text-gray-800">Rp {{ number_format((float) $job->upah, 0, ',', '.') }}</strong>
                                        </span>
                                    </div>
                                    <a href="{{ route('employer.vacancies.edit', $job->id_lowongan) }}"
                                        class="font-medium text-[#1f6b48] underline hover:text-[#164e34]">
                                        Ubah Rincian
                                    </a>
                                </div>
                            @endif

                            <!-- Messages Area -->
                            <div id="chat-messages"
                                data-messages-url="{{ route('chat.messages', $activeConversation->id_percakapan) }}"
                                class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                                @forelse ($messages as $msg)
                                    @php
                                        $isMine = (int) $msg->id_pengirim === (int) $user->getKey();
                                    @endphp
                                    <div class="flex flex-col {{ $isMine ? 'items-end' : 'items-start' }}" data-message-id="{{ $msg->id_pesan }}">
                                        <div class="max-w-[75%] rounded-xl px-4 py-2.5 text-sm leading-relaxed {{ $isMine ? 'bg-[#1f6b48] text-white' : 'bg-[#f1f3f5] text-gray-800' }}">
                                            {{ $msg->isi_pesan }}
                                        </div>
                                        <span class="mt-1 text-[11px] text-gray-400">
                                            {{ $msg->waktu_kirim ? $msg->waktu_kirim->format('H.i') : '' }}
                                        </span>
                                    </div>
                                @empty
                                    <p id="chat-empty-state" class="py-12 text-center text-sm text-gray-400">
                                        Belum ada pesan dalam percakapan ini. Kirim pesan pertama Anda di bawah.
                                    </p>
                                @endforelse
                            </div>

                            <!-- Input Bar -->
                            <form id="chat-send-form" method="POST"
                                action="{{ route('chat.messages.store', $activeConversation->id_percakapan) }}"
                                class="flex items-center gap-2.5 border-t border-gray-200 bg-white px-4 py-3">
                                @csrf
                                <button type="button" disabled title="Lampiran segera tersedia"
                                    class="flex h-10 w-10 shrink-0 cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 bg-gray-50 text-gray-400">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path d="M21.44 11.05 12.25 20.24a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48" />
                                    </svg>
                                </button>
                                <input type="text" id="chat-message-input" name="isi_pesan" required maxlength="2000"
                                    autocomplete="off" placeholder="Ketik pesan..."
                                    class="flex-1 rounded-lg border border-gray-200 px-3.5 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-[#1f6b48] focus:outline-none">
                                <button type="submit" id="chat-send-button"
                                    class="rounded-lg bg-[#1f6b48] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#185438]">
                                    Kirim
                                </button>
                            </form>
                        @else
                            <div class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                                <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-[#e8f5ee] text-[#1f6b48]">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                                    </svg>
                                </div>
                                <h2 class="text-base font-semibold text-gray-800">Belum Ada Percakapan Dipilih</h2>
                                <p class="mt-1 max-w-sm text-sm text-gray-500">
                                    @if ($isEmployer)
                                        Pilih percakapan di sebelah kiri atau mulai chat dengan pelamar dari daftar pelamar.
                                    @else
                                        Pilih percakapan di sebelah kiri atau buka detail lowongan untuk menghubungi pemberi pekerjaan.
                                    @endif
                                </p>
                            </div>
                        @endif
                    </section>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.getElementById('chat-search-input');
            const conversationItems = document.querySelectorAll('[data-conversation-item]');
            const messagesBox = document.getElementById('chat-messages');
            const sendForm = document.getElementById('chat-send-form');
            const messageInput = document.getElementById('chat-message-input');
            const sendButton = document.getElementById('chat-send-button');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            // Filter daftar percakapan secara langsung di sisi klien
            if (searchInput && conversationItems.length > 0) {
                searchInput.addEventListener('input', () => {
                    const keyword = searchInput.value.trim().toLowerCase();
                    conversationItems.forEach((item) => {
                        const haystack = item.getAttribute('data-search-text') || '';
                        item.style.display = haystack.includes(keyword) ? '' : 'none';
                    });
                });
            }

            const scrollToBottom = () => {
                if (messagesBox) {
                    messagesBox.scrollTop = messagesBox.scrollHeight;
                }
            };

            const createMessageElement = (msg) => {
                const wrapper = document.createElement('div');
                wrapper.className = `flex flex-col ${msg.is_mine ? 'items-end' : 'items-start'}`;
                wrapper.setAttribute('data-message-id', String(msg.id_pesan));

                const bubble = document.createElement('div');
                bubble.className = `max-w-[75%] rounded-xl px-4 py-2.5 text-sm leading-relaxed ${
                    msg.is_mine ? 'bg-[#1f6b48] text-white' : 'bg-[#f1f3f5] text-gray-800'
                }`;
                bubble.textContent = msg.isi_pesan;

                const time = document.createElement('span');
                time.className = 'mt-1 text-[11px] text-gray-400';
                time.textContent = msg.waktu_format || '';

                wrapper.appendChild(bubble);
                wrapper.appendChild(time);

                return wrapper;
            };

            const appendMessageIfMissing = (msg) => {
                if (!messagesBox) {
                    return;
                }
                const existing = messagesBox.querySelector(`[data-message-id="${msg.id_pesan}"]`);
                if (existing) {
                    return;
                }
                const emptyState = document.getElementById('chat-empty-state');
                if (emptyState) {
                    emptyState.remove();
                }
                messagesBox.appendChild(createMessageElement(msg));
            };

            scrollToBottom();

            // Kirim pesan via AJAX agar ruang obrolan tetap responsif
            if (sendForm && messageInput && messagesBox) {
                sendForm.addEventListener('submit', async (event) => {
                    event.preventDefault();
                    const isiPesan = messageInput.value.trim();
                    if (!isiPesan) {
                        return;
                    }

                    if (sendButton) {
                        sendButton.disabled = true;
                    }

                    try {
                        const response = await fetch(sendForm.action, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ isi_pesan: isiPesan }),
                        });

                        if (response.ok) {
                            const result = await response.json();
                            if (result.data) {
                                appendMessageIfMissing(result.data);
                                scrollToBottom();
                            }
                            messageInput.value = '';
                        } else {
                            sendForm.submit();
                        }
                    } catch (error) {
                        sendForm.submit();
                    } finally {
                        if (sendButton) {
                            sendButton.disabled = false;
                        }
                        messageInput.focus();
                    }
                });
            }

            // Polling berkala untuk menerima pesan baru dari lawan bicara
            if (messagesBox) {
                const messagesUrl = messagesBox.getAttribute('data-messages-url');
                if (messagesUrl) {
                    setInterval(async () => {
                        try {
                            const response = await fetch(messagesUrl, {
                                headers: { 'Accept': 'application/json' },
                            });
                            if (!response.ok) {
                                return;
                            }
                            const result = await response.json();
                            const items = result.data || [];
                            const prevCount = messagesBox.querySelectorAll('[data-message-id]').length;
                            items.forEach(appendMessageIfMissing);
                            const nextCount = messagesBox.querySelectorAll('[data-message-id]').length;
                            if (nextCount > prevCount) {
                                scrollToBottom();
                            }
                        } catch (error) {
                            // Abaikan sementara jika koneksi polling terputus
                        }
                    }, 4000);
                }
            }
        });
    </script>
</body>
</html>
