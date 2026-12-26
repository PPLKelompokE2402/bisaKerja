<nav aria-label="Navigasi pencari kerja">
    <a href="{{ route('jobs.index') }}" @if (request()->routeIs('jobs.index')) aria-current="page" @endif>
        Beranda
    </a>
    <a href="{{ route('seeker.applications') }}" @if (request()->routeIs('seeker.applications')) aria-current="page" @endif>
        Lamaran Saya
    </a>
    <a href="{{ route('seeker.work.index') }}" @if (request()->routeIs('seeker.work.*')) aria-current="page" @endif>
        Pekerjaan Saya
    </a>
    <a href="{{ route('chat.index') }}" @if (request()->routeIs('chat.*')) aria-current="page" @endif>
        Chat
    </a>
    <a href="{{ route('seeker.reviews.index') }}" @if (request()->routeIs('seeker.reviews.*')) aria-current="page" @endif>
        Ulasan Saya
    </a>
    <a href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.edit')) aria-current="page" @endif>
        Profil
    </a>
</nav>
