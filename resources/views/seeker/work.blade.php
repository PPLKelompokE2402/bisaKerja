<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pekerjaan Saya - bisaKerja</title>
    <link rel="stylesheet" href="{{ asset('css/seeker-applications.css') }}">
    <link rel="stylesheet" href="{{ asset('css/seeker-work.css') }}">
    <script src="{{ asset('js/seeker-work.js') }}" defer></script>
</head>
<body class="seeker-applications seeker-page seeker-work">
    <x-app-header />
    <div class="seeker-layout">
        <aside class="seeker-sidebar"><x-seeker.sidebar /></aside>
        <main class="seeker-content">
            <h1>Pekerjaan Saya</h1>
            <p class="seeker-description">Pantau dan perbarui status pekerjaan yang sudah menerima lamaranmu.</p>
            @if (session('success'))
                <p class="work-success" role="status">{{ session('success') }}</p>
            @endif
            @if (session('error') || $errors->any())
                <div class="seeker-error" role="alert">
                    @if (session('error'))<p>{{ session('error') }}</p>@endif
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif
            <p id="work-saving" class="seeker-loading" role="status" hidden>Menyimpan status pekerjaan...</p>
            @if ($loadError ?? false)
                <div class="seeker-error" role="alert">
                    <p>Data pekerjaan belum dapat dimuat. Silakan coba lagi.</p>
                    <a class="seeker-button" href="{{ route('seeker.work.index') }}">Coba lagi</a>
                </div>
            @else
                @foreach (['active' => ['Pekerjaan aktif', $active], 'history' => ['Riwayat pekerjaan', $history]] as $key => [$title, $applications])
                    <section class="seeker-section" id="work-{{ $key }}" aria-labelledby="work-{{ $key }}-title">
                        <h2 id="work-{{ $key }}-title">{{ $title }}</h2>
                        <p class="work-description">{{ $key === 'active' ? 'Pekerjaan yang belum dimulai atau sedang kamu kerjakan.' : 'Pekerjaan yang telah selesai atau dibatalkan tetap tersimpan di sini.' }}</p>
                        <div class="seeker-table-wrap" tabindex="0" role="region" aria-label="Tabel {{ strtolower($title) }}; geser untuk melihat seluruh kolom">
                            <table>
                                <caption class="seeker-sr-only">{{ $title }} milik akun Anda</caption>
                                <thead><tr><th scope="col">Pekerjaan</th><th scope="col">Upah</th><th scope="col">Pelaksanaan</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                                <tbody>
                                    @foreach ($applications as $application)
                                        @php
                                            $vacancy = $application->lowongan;
                                            $status = $application->status_pekerjaan ?? 'belum_mulai';
                                            $statusLabel = \App\Models\Lamaran::WORK_STATUS_LABELS[$status] ?? 'Status belum dikenali';
                                            $nextStatus = \App\Models\Lamaran::WORK_STATUS_TRANSITIONS[$status] ?? null;
                                        @endphp
                                        <tr id="work-row-{{ $application->getKey() }}">
                                            <td>
                                                <div class="seeker-job-name">
                                                    @if ($vacancy)<a href="{{ route('jobs.show', $vacancy->getKey()) }}">{{ $vacancy->judul }}</a>@else Lowongan tidak tersedia @endif
                                                </div>
                                                <div class="seeker-location">{{ $vacancy?->employer?->nama_usaha ?: ($vacancy?->employer?->nama ?? 'Penyedia tidak tersedia') }}</div>
                                                <div class="seeker-location">{{ $vacancy?->lokasi ?? 'Lokasi belum tersedia' }}</div>
                                            </td>
                                            <td class="seeker-wage">{{ $vacancy?->upah !== null ? 'Rp '.number_format((float) $vacancy->upah, 2, ',', '.') : 'Belum tersedia' }}</td>
                                            <td class="seeker-date">
                                                {{ $vacancy?->waktu_pekerjaan?->format('d/m/Y H:i') ?? 'Jadwal belum tersedia' }}
                                                @if ($application->tanggal_mulai)<div class="work-date-detail">Dimulai: {{ $application->tanggal_mulai->format('d/m/Y H:i') }}</div>@endif
                                                @if ($application->tanggal_selesai)<div class="work-date-detail">Selesai: {{ $application->tanggal_selesai->format('d/m/Y H:i') }}</div>@endif
                                            </td>
                                            <td><span class="seeker-badge work-badge-{{ array_key_exists($status, \App\Models\Lamaran::WORK_STATUS_LABELS) ? $status : 'unknown' }}">{{ $statusLabel }}</span></td>
                                            <td>
                                                @if ($nextStatus)
                                                    <form method="POST" action="{{ route('seeker.work.update', $application->getKey()) }}" class="work-status-form">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status_pekerjaan" value="{{ $nextStatus }}">
                                                        @if ($nextStatus === 'selesai')
                                                            <label class="work-confirmation"><input type="checkbox" name="konfirmasi_selesai" value="1" required> Saya memastikan pekerjaan sudah selesai.</label>
                                                        @endif
                                                        <button type="submit" class="seeker-button">{{ $nextStatus === 'berlangsung' ? 'Mulai Kerjakan' : 'Tandai Selesai' }}</button>
                                                    </form>
                                                @else
                                                    <span class="seeker-location">{{ $status === 'selesai' ? 'Pekerjaan selesai' : ($status === 'dibatalkan' ? 'Pekerjaan dibatalkan' : 'Hubungi penyedia') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            @if ($applications->isEmpty())
                                <p class="seeker-state">{{ $key === 'active' ? 'Belum ada pekerjaan aktif. Pekerjaan akan muncul setelah lamaranmu diterima.' : 'Belum ada riwayat pekerjaan.' }} <a href="{{ route('jobs.index') }}">Cari lowongan</a></p>
                            @endif
                        </div>
                        @if ($applications->hasPages())
                            <nav class="seeker-pagination" aria-label="Halaman {{ strtolower($title) }}">
                                <p>Halaman {{ $applications->currentPage() }} dari {{ $applications->lastPage() }} · {{ $applications->total() }} pekerjaan</p>
                                <div>
                                    @if (! $applications->onFirstPage())<a class="seeker-button" href="{{ $applications->previousPageUrl() }}#work-{{ $key }}">Sebelumnya</a>@endif
                                    @if ($applications->hasMorePages())<a class="seeker-button" href="{{ $applications->nextPageUrl() }}#work-{{ $key }}">Berikutnya</a>@endif
                                </div>
                            </nav>
                        @endif
                    </section>
                @endforeach
            @endif
        </main>
    </div>
</body>
</html>
