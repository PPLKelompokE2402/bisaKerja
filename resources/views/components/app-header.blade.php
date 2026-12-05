@props([
    'user' => null,
    'showLogout' => true,
])

@php
    $user = $user ?? auth()->user();
    $roleLabel = match ($user?->role) {
        'pencari_kerja' => 'Pencari Kerja',
        'penyedia_pekerjaan' => 'Penyedia Pekerjaan',
        'admin' => 'Admin',
        default => null,
    };
    $profileUrl = match ($user?->role) {
        'pencari_kerja' => route('profile.edit'),
        'penyedia_pekerjaan' => route('provider.biodata'),
        'admin' => route('admin.dashboard'),
        default => null,
    };
    $logoUrl = match ($user?->role) {
        'pencari_kerja' => route('jobs.index'),
        'penyedia_pekerjaan' => route('welcome'),
        'admin' => route('admin.dashboard'),
        default => route('welcome'),
    };
@endphp

@once
    <style>
        .app-header {
            min-height: 87px;
            padding: 16px 5.55%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            background: #fff;
            border-bottom: 1px solid #ccd1ce;
            font: 14px/1.5 Arial, sans-serif;
        }

        .app-header a {
            text-decoration: none;
        }

        .app-header a.app-header-logo {
            flex-shrink: 0;
            color: #1d704f;
            font-size: 27px;
            font-weight: 700;
            line-height: 1.2;
        }

        .app-header-right,
        .app-header a.app-header-profile {
            display: flex;
            align-items: center;
        }

        .app-header-right {
            gap: 16px;
        }

        .app-header-profile {
            gap: 12px;
            color: #1d704f;
            font-size: 16px;
            font-weight: 600;
            line-height: 1.5;
        }

        .app-header a.app-header-profile:hover .app-header-role {
            text-decoration: underline;
            text-underline-offset: 3px;
        }

        .app-header-avatar,
        .app-header-avatar-fallback {
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            border-radius: 50%;
        }

        .app-header-avatar {
            object-fit: cover;
        }

        .app-header-avatar-fallback {
            display: grid;
            place-items: center;
            overflow: hidden;
            background: #e9f4ee;
            color: #1d704f;
        }

        .app-header-avatar-fallback svg {
            width: 25px;
            height: 25px;
        }

        .app-header-logout-form {
            margin: 0;
        }

        .app-header-logout {
            padding: 9px 13px;
            border: 1px solid #cbded2;
            border-radius: 8px;
            background: #fff;
            color: #1d704f;
            font: inherit;
            cursor: pointer;
        }

        .app-header-logout:hover {
            background: #e9f4ee;
        }

        .app-header-guest-actions {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .app-header-navigation {
            display: flex;
            align-items: center;
            justify-content: center;
            flex: 1;
            min-width: 0;
        }

        .app-header-navigation a {
            color: #61796a;
            font-size: 14px;
        }

        .app-header-navigation a:hover,
        .app-header-navigation a.active {
            color: #347650;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .app-header {
                min-height: 68px;
                padding: 12px 5%;
                gap: 12px;
                flex-wrap: wrap;
            }

            .app-header-logo {
                font-size: 23px;
            }

            .app-header-right {
                gap: 10px;
            }

            .app-header-profile {
                gap: 8px;
                font-size: 13px;
            }

            .app-header-avatar,
            .app-header-avatar-fallback {
                width: 36px;
                height: 36px;
                flex-basis: 36px;
            }

            .app-header-navigation {
                order: 3;
                width: 100%;
                flex-basis: 100%;
            }
        }

        @media (max-width: 480px) {
            .app-header {
                padding-right: 16px;
                padding-left: 16px;
            }

            .app-header-right {
                gap: 8px;
            }

            .app-header-profile {
                gap: 6px;
                font-size: 12px;
            }

            .app-header-logout {
                padding: 8px 10px;
                font-size: 12px;
            }
        }
    </style>
@endonce

<header class="app-header">
    <a href="{{ $logoUrl }}" class="app-header-logo">bisaKerja</a>

    @if (isset($navigation))
        <div class="app-header-navigation">{{ $navigation }}</div>
    @endif

    <div class="app-header-right">
        @if ($user && $roleLabel && $profileUrl)
            <a href="{{ $profileUrl }}" class="app-header-profile" aria-label="Profil {{ $roleLabel }}">
                @if (filled($user->foto_profil))
                    <img
                        src="{{ asset('storage/'.$user->foto_profil) }}"
                        alt="Foto profil {{ $user->nama }}"
                        class="app-header-avatar"
                    >
                @else
                    <span class="app-header-avatar-fallback" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                            <circle cx="12" cy="8" r="3.5" />
                            <path d="M5 21a7 7 0 0 1 14 0" />
                        </svg>
                    </span>
                @endif
                <span class="app-header-role">{{ $roleLabel }}</span>
            </a>

            @if ($showLogout)
                <form method="POST" action="{{ route('logout') }}" class="app-header-logout-form" onsubmit="this.elements.auth_token.value = sessionStorage.getItem('auth_token') || ''; sessionStorage.removeItem('auth_token'); sessionStorage.removeItem('user');">
                    @csrf
                    <input type="hidden" name="auth_token" value="">
                    <button type="submit" class="app-header-logout">Keluar</button>
                </form>
            @endif
        @elseif (isset($guestActions))
            <div class="app-header-guest-actions">{{ $guestActions }}</div>
        @else
            <div class="app-header-guest-actions">
                <a href="{{ route('login') }}" class="app-header-logout">Masuk</a>
                <a href="{{ route('register.role') }}" class="app-header-logout">Daftar</a>
            </div>
        @endif
    </div>
</header>
