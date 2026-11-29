<nav aria-label="Navigasi pencari kerja">
    <a href="{{ route('jobs.index') }}" @if (request()->routeIs('jobs.index')) aria-current="page" @endif>
        Beranda
    </a>
    <a href="{{ route('seeker.applications') }}" @if (request()->routeIs('seeker.applications')) aria-current="page" @endif>
        Lamaran Saya
    </a>
    <span class="seeker-disabled-menu" aria-disabled="true" @if (request()->is('chat') || request()->is('chat/*')) aria-current="page" @endif>
        Chat (Belum tersedia)
    </span>
    <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.edit')) aria-current="page" @endif>
        Profil
    </a>
</nav>
