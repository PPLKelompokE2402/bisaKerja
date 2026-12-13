@php
    $isEmployer = $user->role === 'penyedia_pekerjaan';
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

<div class="mx-auto max-w-5xl">
    <h1 class="text-2xl font-semibold text-[#1d704f]">Chat</h1>
    <p class="mt-1 text-sm text-gray-600">{{ $subtitle }}</p>

    @if (session('error'))
        <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <div class="mt-5 flex h-[600px] overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <!-- Panel Kiri: Daftar Percakapan -->
        <section class="flex w-72 shrink-0 flex-col border-r border-gray-200 bg-white lg:w-80" aria-label="Daftar percakapan">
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
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 py-2 pr-3 pl-9 text-sm text-gray-800 placeholder:text-gray-400 focus:border-[#1d704f] focus:bg-white focus:outline-none">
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
                        $previewText = 'Belum ada pesan. Mulai percakapan...';
                        if ($lastMsg && $lastMsg->terlihatUntuk($user, $conv)) {
                            $previewText = $lastMsg->dihapus_semua ? 'Pesan ini telah dihapus' : $lastMsg->isi_pesan;
                        }
                    @endphp
                    <a href="{{ route('chat.index', ['percakapan' => $conv->id_percakapan]) }}"
                        data-conversation-item
                        data-search-text="{{ strtolower($counterpartName . ' ' . $jobTitle . ' ' . $previewText) }}"
                        class="flex items-start gap-3 px-4 py-3.5 transition hover:bg-gray-50 {{ $isActive ? 'bg-[#e3f4eb]' : '' }}">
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
                                {{ $previewText }}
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
                    <div class="flex min-w-0 items-center gap-3">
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
                            class="font-medium text-[#1d704f] underline hover:text-[#175b40]">
                            Ubah Rincian
                        </a>
                    </div>
                @endif

                <!-- Messages Area -->
                <div id="chat-messages"
                    data-conversation-id="{{ $activeConversation->id_percakapan }}"
                    data-messages-url="{{ route('chat.messages', $activeConversation->id_percakapan) }}"
                    class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                    @forelse ($messages as $msg)
                        @php
                            $isMine = (int) $msg->id_pengirim === (int) $user->getKey();
                            $isDeletedAll = (bool) $msg->dihapus_semua;
                            $isEdited = $msg->diedit_pada !== null && ! $isDeletedAll;
                        @endphp
                        <div class="group flex flex-col {{ $isMine ? 'items-end' : 'items-start' }}" data-message-id="{{ $msg->id_pesan }}">
                            <div class="flex max-w-[80%] items-end gap-1.5 {{ $isMine ? 'flex-row-reverse' : 'flex-row' }}">
                                <div data-message-bubble
                                    class="rounded-xl px-4 py-2.5 text-sm leading-relaxed {{ $isDeletedAll ? 'border border-gray-200 bg-gray-50 italic text-gray-400' : ($isMine ? 'bg-[#1d704f] text-white' : 'bg-[#f1f3f5] text-gray-800') }}">
                                    <span data-message-text>{{ $isDeletedAll ? 'Pesan ini telah dihapus' : $msg->isi_pesan }}</span>
                                </div>

                                <div class="relative shrink-0 opacity-0 transition-opacity group-hover:opacity-100 focus-within:opacity-100">
                                    <button type="button" data-msg-menu-toggle
                                        aria-label="Opsi pesan"
                                        class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                                        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M10 6a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Zm0 5.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Zm0 5.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Z" />
                                        </svg>
                                    </button>
                                    <div data-msg-menu hidden
                                        class="absolute bottom-7 z-20 w-44 rounded-lg border border-gray-200 bg-white py-1 text-xs shadow-lg {{ $isMine ? 'right-0' : 'left-0' }}">
                                        @if ($isMine && ! $isDeletedAll)
                                            <button type="button" data-action="edit"
                                                class="block w-full px-3 py-1.5 text-left text-gray-700 hover:bg-gray-50">
                                                Edit Pesan
                                            </button>
                                        @endif
                                        <button type="button" data-action="delete-me"
                                            class="block w-full px-3 py-1.5 text-left text-gray-700 hover:bg-gray-50">
                                            Hapus untuk Saya
                                        </button>
                                        @if ($isMine && ! $isDeletedAll)
                                            <button type="button" data-action="delete-everyone"
                                                class="block w-full px-3 py-1.5 text-left text-red-600 hover:bg-red-50">
                                                Hapus untuk Semua Orang
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <div class="mt-1 flex items-center gap-1.5 text-[11px] text-gray-400">
                                <span data-message-edited class="{{ $isEdited ? '' : 'hidden' }}">(diedit)</span>
                                <span>{{ $msg->waktu_kirim ? $msg->waktu_kirim->format('H.i') : '' }}</span>
                            </div>
                        </div>
                    @empty
                        <p id="chat-empty-state" class="py-12 text-center text-sm text-gray-400">
                            Belum ada pesan dalam percakapan ini. Kirim pesan pertama Anda di bawah.
                        </p>
                    @endforelse
                </div>

                <!-- Input Bar -->
                <div class="border-t border-gray-200 bg-white px-4 py-3">
                    <div id="chat-edit-banner" class="mb-2 hidden items-center justify-between rounded-lg bg-[#eaf6ef] px-3 py-1.5 text-xs text-[#1d704f]">
                        <span>Mengedit pesan...</span>
                        <button type="button" id="chat-edit-cancel" class="font-semibold underline hover:text-[#175b40]">Batal</button>
                    </div>
                    <form id="chat-send-form" method="POST"
                        action="{{ route('chat.messages.store', $activeConversation->id_percakapan) }}"
                        class="flex items-center gap-2.5">
                        @csrf
                        <button type="button" disabled title="Lampiran segera tersedia"
                            class="flex h-10 w-10 shrink-0 cursor-not-allowed items-center justify-center rounded-lg border border-gray-200 bg-gray-50 text-gray-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M21.44 11.05 12.25 20.24a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48" />
                            </svg>
                        </button>
                        <input type="text" id="chat-message-input" name="isi_pesan" required maxlength="2000"
                            autocomplete="off" placeholder="Ketik pesan..."
                            class="flex-1 rounded-lg border border-gray-200 px-3.5 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-[#1d704f] focus:outline-none">
                        <button type="submit" id="chat-send-button"
                            class="rounded-lg bg-[#1d704f] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#175b40]">
                            Kirim
                        </button>
                    </form>
                </div>
            @else
                <div class="flex flex-1 flex-col items-center justify-center p-8 text-center">
                    <div class="mb-3 flex h-14 w-14 items-center justify-center rounded-full bg-[#e3f4eb] text-[#1d704f]">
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

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const searchInput = document.getElementById('chat-search-input');
        const conversationItems = document.querySelectorAll('[data-conversation-item]');
        const messagesBox = document.getElementById('chat-messages');
        const sendForm = document.getElementById('chat-send-form');
        const messageInput = document.getElementById('chat-message-input');
        const sendButton = document.getElementById('chat-send-button');
        const editBanner = document.getElementById('chat-edit-banner');
        const editCancel = document.getElementById('chat-edit-cancel');
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const conversationId = messagesBox?.getAttribute('data-conversation-id') || '';

        let editingMessageId = null;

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

        const closeAllMenus = () => {
            document.querySelectorAll('[data-msg-menu]').forEach((menu) => {
                menu.hidden = true;
            });
        };

        const cancelEditMode = () => {
            editingMessageId = null;
            if (editBanner) {
                editBanner.classList.add('hidden');
                editBanner.classList.remove('flex');
            }
            if (sendButton) {
                sendButton.textContent = 'Kirim';
            }
            if (messageInput) {
                messageInput.value = '';
            }
        };

        if (editCancel) {
            editCancel.addEventListener('click', cancelEditMode);
        }

        const applyMessageState = (wrapper, msg) => {
            const bubble = wrapper.querySelector('[data-message-bubble]');
            const textEl = wrapper.querySelector('[data-message-text]');
            const editedEl = wrapper.querySelector('[data-message-edited]');
            const menuEl = wrapper.querySelector('[data-msg-menu]');

            if (textEl) {
                textEl.textContent = msg.dihapus_semua ? 'Pesan ini telah dihapus' : msg.isi_pesan;
            }

            if (bubble) {
                if (msg.dihapus_semua) {
                    bubble.className = 'rounded-xl px-4 py-2.5 text-sm leading-relaxed border border-gray-200 bg-gray-50 italic text-gray-400';
                } else {
                    bubble.className = `rounded-xl px-4 py-2.5 text-sm leading-relaxed ${
                        msg.is_mine ? 'bg-[#1d704f] text-white' : 'bg-[#f1f3f5] text-gray-800'
                    }`;
                }
            }

            if (editedEl) {
                if (msg.diedit && !msg.dihapus_semua) {
                    editedEl.classList.remove('hidden');
                } else {
                    editedEl.classList.add('hidden');
                }
            }

            if (menuEl && msg.dihapus_semua) {
                menuEl.querySelector('[data-action="edit"]')?.remove();
                menuEl.querySelector('[data-action="delete-everyone"]')?.remove();
            }
        };

        const createMessageElement = (msg) => {
            const wrapper = document.createElement('div');
            wrapper.className = `group flex flex-col ${msg.is_mine ? 'items-end' : 'items-start'}`;
            wrapper.setAttribute('data-message-id', String(msg.id_pesan));

            const row = document.createElement('div');
            row.className = `flex max-w-[80%] items-end gap-1.5 ${msg.is_mine ? 'flex-row-reverse' : 'flex-row'}`;

            const bubble = document.createElement('div');
            bubble.setAttribute('data-message-bubble', '');
            const textSpan = document.createElement('span');
            textSpan.setAttribute('data-message-text', '');
            bubble.appendChild(textSpan);

            const menuWrap = document.createElement('div');
            menuWrap.className = 'relative shrink-0 opacity-0 transition-opacity group-hover:opacity-100 focus-within:opacity-100';
            menuWrap.innerHTML = `
                <button type="button" data-msg-menu-toggle aria-label="Opsi pesan"
                    class="rounded p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10 6a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Zm0 5.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Zm0 5.5a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3Z" />
                    </svg>
                </button>
                <div data-msg-menu hidden class="absolute bottom-7 z-20 w-44 rounded-lg border border-gray-200 bg-white py-1 text-xs shadow-lg ${msg.is_mine ? 'right-0' : 'left-0'}">
                    ${msg.is_mine && !msg.dihapus_semua ? '<button type="button" data-action="edit" class="block w-full px-3 py-1.5 text-left text-gray-700 hover:bg-gray-50">Edit Pesan</button>' : ''}
                    <button type="button" data-action="delete-me" class="block w-full px-3 py-1.5 text-left text-gray-700 hover:bg-gray-50">Hapus untuk Saya</button>
                    ${msg.is_mine && !msg.dihapus_semua ? '<button type="button" data-action="delete-everyone" class="block w-full px-3 py-1.5 text-left text-red-600 hover:bg-red-50">Hapus untuk Semua Orang</button>' : ''}
                </div>
            `;

            row.appendChild(bubble);
            row.appendChild(menuWrap);

            const meta = document.createElement('div');
            meta.className = 'mt-1 flex items-center gap-1.5 text-[11px] text-gray-400';
            meta.innerHTML = `
                <span data-message-edited class="${msg.diedit && !msg.dihapus_semua ? '' : 'hidden'}">(diedit)</span>
                <span>${msg.waktu_format || ''}</span>
            `;

            wrapper.appendChild(row);
            wrapper.appendChild(meta);
            applyMessageState(wrapper, msg);

            return wrapper;
        };

        const syncMessage = (msg) => {
            if (!messagesBox) {
                return false;
            }
            const existing = messagesBox.querySelector(`[data-message-id="${msg.id_pesan}"]`);
            if (existing) {
                applyMessageState(existing, msg);
                return false;
            }
            const emptyState = document.getElementById('chat-empty-state');
            if (emptyState) {
                emptyState.remove();
            }
            messagesBox.appendChild(createMessageElement(msg));
            return true;
        };

        scrollToBottom();

        // Delegasi aksi menu pada bubble pesan (Edit, Hapus untuk Saya, Hapus untuk Semua Orang)
        document.addEventListener('click', async (event) => {
            const toggleBtn = event.target.closest('[data-msg-menu-toggle]');
            if (toggleBtn) {
                event.stopPropagation();
                const menu = toggleBtn.parentElement?.querySelector('[data-msg-menu]');
                const wasHidden = menu?.hidden;
                closeAllMenus();
                if (menu) {
                    menu.hidden = !wasHidden;
                }
                return;
            }

            const actionBtn = event.target.closest('[data-action]');
            if (actionBtn && messagesBox) {
                const wrapper = actionBtn.closest('[data-message-id]');
                const messageId = wrapper?.getAttribute('data-message-id');
                const action = actionBtn.getAttribute('data-action');
                closeAllMenus();

                if (!wrapper || !messageId || !conversationId) {
                    return;
                }

                if (action === 'edit') {
                    const currentText = wrapper.querySelector('[data-message-text]')?.textContent || '';
                    editingMessageId = messageId;
                    if (editBanner) {
                        editBanner.classList.remove('hidden');
                        editBanner.classList.add('flex');
                    }
                    if (sendButton) {
                        sendButton.textContent = 'Simpan';
                    }
                    if (messageInput) {
                        messageInput.value = currentText;
                        messageInput.focus();
                    }
                    return;
                }

                if (action === 'delete-me' || action === 'delete-everyone') {
                    const mode = action === 'delete-everyone' ? 'everyone' : 'me';
                    if (mode === 'everyone' && !window.confirm('Hapus pesan ini untuk semua orang?')) {
                        return;
                    }

                    try {
                        const response = await fetch(`/chat/${conversationId}/pesan/${messageId}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ mode }),
                        });

                        if (response.ok) {
                            if (mode === 'me') {
                                wrapper.remove();
                            } else {
                                const result = await response.json();
                                if (result.data) {
                                    applyMessageState(wrapper, result.data);
                                }
                            }
                        }
                    } catch (error) {
                        // Abaikan jika gagal sementara
                    }
                    return;
                }
            }

            closeAllMenus();
        });

        // Kirim atau simpan edit pesan via AJAX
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
                    const isEditing = editingMessageId !== null;
                    const url = isEditing
                        ? `/chat/${conversationId}/pesan/${editingMessageId}`
                        : sendForm.action;
                    const method = isEditing ? 'PATCH' : 'POST';

                    const response = await fetch(url, {
                        method,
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
                            const added = syncMessage(result.data);
                            if (added) {
                                scrollToBottom();
                            }
                        }
                        if (isEditing) {
                            cancelEditMode();
                        } else {
                            messageInput.value = '';
                        }
                    } else if (!isEditing) {
                        sendForm.submit();
                    }
                } catch (error) {
                    if (editingMessageId === null) {
                        sendForm.submit();
                    }
                } finally {
                    if (sendButton) {
                        sendButton.disabled = false;
                    }
                    messageInput.focus();
                }
            });
        }

        // Polling berkala untuk sinkronisasi pesan baru, editan, dan hapus semua orang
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
                        let hasNew = false;
                        items.forEach((msg) => {
                            if (syncMessage(msg)) {
                                hasNew = true;
                            }
                        });
                        if (hasNew) {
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
