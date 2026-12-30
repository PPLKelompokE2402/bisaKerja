<?php

use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\LaporanAkunController as AdminLaporanAkunController;
use App\Http\Controllers\AdminProfileController;
use App\Http\Controllers\Api\AdminVerificationController;
use App\Http\Controllers\ApplicantDecisionController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Employer\JobVacancyController;
use App\Http\Controllers\Employer\JobVacancyStatusController;
use App\Http\Controllers\JobApplicationController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\LaporanAkunController;
use App\Http\Controllers\LaporanPekerjaController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProviderController;
use App\Http\Controllers\SeekerWorkController;
use App\Http\Controllers\UlasanController;
use App\Http\Controllers\WorkStatusController;
use App\Http\Middleware\EnsureJobSeekerAuthenticated;
use App\Http\Middleware\UseDemoEmployer;
use App\Models\JobVacancy;
use App\Models\KategoriPekerjaan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;

// Autentikasi menggunakan Sanctum token dan session
Route::post('/auth/session', function (Request $request) {
    $validated = $request->validate([
        'token' => ['required', 'string'],
    ]);

    $accessToken = PersonalAccessToken::findToken($validated['token']);

    if (
        ! $accessToken ||
        ! ($accessToken->tokenable instanceof User)
    ) {
        return response()->json([
            'message' => 'Token autentikasi tidak valid.',
        ], 401);
    }

    $user = $accessToken->tokenable;

    if ($user->status_akun === 'ditangguhkan') {
        return response()->json([
            'message' => 'Akun Anda sedang ditangguhkan.',
        ], 403);
    }

    Auth::guard('web')->login($user);

    $request->session()->regenerate();
    $request->session()->put('auth_token_id', $accessToken->getKey());

    return response()->json([
        'message' => 'Session berhasil dibuat.',
    ]);
});

Route::post('/logout', function (Request $request) {
    $user = $request->user();
    $tokenId = $request->session()->pull('auth_token_id');

    $accessToken = $tokenId !== null
        ? PersonalAccessToken::query()->find($tokenId)
        : (is_string($request->input('auth_token')) && $request->input('auth_token') !== ''
            ? PersonalAccessToken::findToken($request->input('auth_token'))
            : null);

    $tokenOwner = $accessToken?->tokenable;

    if (
        $user instanceof User &&
        $tokenOwner instanceof User &&
        $tokenOwner->is($user)
    ) {
        $accessToken->delete();
    }

    Auth::guard('web')->logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout');

// Halaman lamaran saya
Route::view('/lamaran-saya', 'seeker.applications')
    ->middleware(['auth', 'role:pencari_kerja', 'cache.headers:private;no_store'])
    ->name('seeker.applications');

Route::middleware(['auth', 'role:pencari_kerja', 'cache.headers:private;no_store'])->group(function () {
    Route::get('/pekerjaan-saya', [SeekerWorkController::class, 'index'])->name('seeker.work.index');
    Route::patch('/pekerjaan-saya/{lamaran}/status', [SeekerWorkController::class, 'update'])
        ->whereNumber('lamaran')
        ->name('seeker.work.update');
});

// Landing page
Route::get('/', function () {
    $jobs = JobVacancy::with(['employer', 'kategori'])
        ->where('status_lowongan', 'aktif')
        ->whereHas('employer', function ($employers) {
            $employers->where('status_akun', 'aktif')
                ->where('role', 'penyedia_pekerjaan');
        })
        ->latest('dibuat_pada')
        ->take(3)
        ->get();

    $categories = KategoriPekerjaan::where('status_kategori', 'aktif')
        ->orderBy('nama_kategori')
        ->get();

    return view('jobs.welcome', compact('jobs', 'categories'));
})->name('welcome');

// Daftar dan detail lowongan
Route::get('/lowongan', [JobController::class, 'index'])
    ->name('jobs.index');

Route::get('/lowongan/{id}', [JobController::class, 'show'])
    ->name('jobs.show');

Route::post('/lowongan/{vacancy}/lapor', [LaporanAkunController::class, 'store'])
    ->middleware(['auth', 'role:pencari_kerja', 'throttle:5,1'])
    ->name('jobs.reports.store');

// Pengajuan lamaran untuk pencari kerja
Route::middleware(['web', EnsureJobSeekerAuthenticated::class])->group(function () {
    Route::get('/lowongan/{id}/apply', [JobApplicationController::class, 'create'])
        ->name('jobs.apply');

    Route::post('/lowongan/{id}/apply', [JobApplicationController::class, 'store'])
        ->name('jobs.apply.store');
});

// Biodata penyedia pekerjaan
Route::middleware(['auth', 'role:penyedia_pekerjaan'])->group(function () {
    Route::get('/biodata-penyedia', [ProviderController::class, 'profile'])
        ->name('provider.biodata');

    Route::get('/biodata-penyedia/edit', [ProviderController::class, 'edit'])
        ->name('provider.profile.edit');

    Route::put('/biodata-penyedia', [ProviderController::class, 'store'])
        ->name('provider.profile.update');
});

Route::post('/biodata-penyedia', [ProviderController::class, 'store'])
    ->name('provider.biodata.store');

// Login dan registrasi
Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/register/role', function () {
    return view('auth.choose-role');
})->name('register.role');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::get('/register/provider/biodata', [ProviderController::class, 'create'])
    ->name('provider.create');

Route::post('/register/provider/biodata', [ProviderController::class, 'store'])
    ->name('provider.store');

// Home pengguna
Route::get('/home', function (Request $request) {
    $user = $request->user();

    if (! $user instanceof User) {
        return redirect()->route('login');
    }

    return match ($user->role) {
        'pencari_kerja' => redirect()->route('jobs.index'),
        'penyedia_pekerjaan' => $request->query('view') === 'pelamar-saya'
            ? view('provider.applicants')
            : view('jobs.home'),
        'admin' => redirect()->route('admin.dashboard'),
        default => abort(403),
    };
})->middleware('auth')->name('home');

// Halaman Admin
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])
            ->name('dashboard');

        Route::get('/verifikasi', function () {
            return view('admin.verifikasi');
        })->name('verifikasi');

        Route::get('/pengguna', function () {
            return view('admin.pengguna');
        })->name('pengguna');

        Route::get('/laporan', [AdminLaporanAkunController::class, 'index'])
            ->name('reports.index');

        Route::get('/laporan/{report}', [AdminLaporanAkunController::class, 'show'])
            ->whereNumber('report')
            ->name('reports.show');

        Route::post('/laporan/{report}/catatan', [AdminLaporanAkunController::class, 'storeNote'])
            ->whereNumber('report')
            ->name('reports.notes.store');

        Route::patch('/laporan/{report}/status', [AdminLaporanAkunController::class, 'updateStatus'])
            ->whereNumber('report')
            ->name('reports.status.update');

        Route::delete('/laporan/{report}', [AdminLaporanAkunController::class, 'destroy'])
            ->whereNumber('report')
            ->name('reports.destroy');

        Route::get('/laporan-pekerja/{workerReport}', [AdminLaporanAkunController::class, 'showWorker'])
            ->whereNumber('workerReport')
            ->name('reports.worker.show');

        Route::post('/laporan-pekerja/{workerReport}/catatan', [AdminLaporanAkunController::class, 'storeWorkerNote'])
            ->whereNumber('workerReport')
            ->name('reports.worker.notes.store');

        Route::patch('/laporan-pekerja/{workerReport}/status', [AdminLaporanAkunController::class, 'updateWorkerStatus'])
            ->whereNumber('workerReport')
            ->name('reports.worker.status.update');

        Route::delete('/laporan-pekerja/{workerReport}', [AdminLaporanAkunController::class, 'destroyWorker'])
            ->whereNumber('workerReport')
            ->name('reports.worker.destroy');

        Route::get('/pengguna/{id}/cv', [AdminVerificationController::class, 'downloadCv'])
            ->whereNumber('id')
            ->name('users.cv');

        // Draft US-18 (SCRUM-87): Pengelolaan Profil Akun Admin
        Route::get('/profil', [AdminProfileController::class, 'edit'])
            ->name('profile.edit');

        Route::put('/profil', [AdminProfileController::class, 'update'])
            ->name('profile.update');

        Route::prefix('kategori')->name('kategori.')->group(function () {
            Route::get('/', [AdminCategoryController::class, 'index'])->name('index');
            Route::post('/', [AdminCategoryController::class, 'store'])->name('store');
            Route::put('/{kategori}', [AdminCategoryController::class, 'update'])->name('update');
            Route::delete('/{kategori}', [AdminCategoryController::class, 'destroy'])->name('destroy');
        });
    });

// Pengelolaan lowongan oleh pemberi kerja
Route::prefix('pemberi-kerja')
    ->name('employer.')
    ->middleware([UseDemoEmployer::class])
    ->group(function () {
        Route::get('lowongan', [JobVacancyController::class, 'index'])
            ->name('vacancies.index');

        Route::middleware(['role:penyedia_pekerjaan', 'verified.account'])->group(function () {
            Route::post('lowongan', [JobVacancyController::class, 'store'])
                ->name('vacancies.store');

            Route::get('lowongan/{vacancy}/kelola', [JobVacancyController::class, 'edit'])
                ->name('vacancies.edit');

            Route::put('lowongan/{vacancy}', [JobVacancyController::class, 'update'])
                ->name('vacancies.update');

            Route::delete('lowongan/{vacancy}', [JobVacancyController::class, 'destroy'])
                ->name('vacancies.destroy');

            Route::patch('lowongan/{vacancy}/status', [JobVacancyStatusController::class, 'update'])
                ->name('vacancies.status.update');
        });
    });

// Profil pencari kerja
Route::middleware(['web', EnsureJobSeekerAuthenticated::class])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::put('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');
});

// Fitur Mengelola Percakapan & Pesan (SCRUM-65 / US-06)
Route::middleware(['auth', 'role:pencari_kerja,penyedia_pekerjaan'])
    ->prefix('chat')
    ->name('chat.')
    ->group(function () {
        Route::get('/', [ChatController::class, 'index'])
            ->name('index');

        Route::post('/mulai', [ChatController::class, 'start'])
            ->name('start');

        Route::get('/{percakapan}/pesan', [ChatController::class, 'messages'])
            ->whereNumber('percakapan')
            ->name('messages');

        Route::post('/{percakapan}/pesan', [ChatController::class, 'storeMessage'])
            ->whereNumber('percakapan')
            ->name('messages.store');

        Route::patch('/{percakapan}/pesan/{pesan}', [ChatController::class, 'updateMessage'])
            ->whereNumber(['percakapan', 'pesan'])
            ->name('messages.update');

        Route::delete('/{percakapan}/pesan/{pesan}', [ChatController::class, 'destroyMessage'])
            ->whereNumber(['percakapan', 'pesan'])
            ->name('messages.destroy');
    });

// Fitur Ulasan Pekerja (US-09) — Penyedia Pekerjaan
Route::middleware(['auth', 'role:penyedia_pekerjaan'])
    ->prefix('ulasan')
    ->name('ulasan.')
    ->group(function () {
        Route::get('/', [UlasanController::class, 'index'])
            ->name('index');

        Route::get('/buat', [UlasanController::class, 'create'])
            ->name('create');

        Route::post('/', [UlasanController::class, 'store'])
            ->name('store');

        Route::get('/{ulasan}', [UlasanController::class, 'show'])
            ->whereNumber('ulasan')
            ->name('show');

        Route::get('/{ulasan}/edit', [UlasanController::class, 'edit'])
            ->whereNumber('ulasan')
            ->name('edit');

        Route::match(['put', 'patch'], '/{ulasan}', [UlasanController::class, 'update'])
            ->whereNumber('ulasan')
            ->name('update');

        Route::delete('/{ulasan}', [UlasanController::class, 'destroy'])
            ->whereNumber('ulasan')
            ->name('destroy');
    });

// Fitur Ulasan Pekerja (US-09) — Pencari Kerja (Read-Only)
Route::middleware(['auth', 'role:pencari_kerja'])
    ->get('/ulasan-saya', [UlasanController::class, 'received'])
    ->name('seeker.reviews.index');

// Fitur Penerimaan & Penolakan Pelamar (Penyedia Pekerjaan)
Route::middleware(['auth', 'role:penyedia_pekerjaan'])
    ->prefix('lamaran')
    ->name('provider.applications.')
    ->group(function () {
        Route::get('/{lamaran}', [ApplicantDecisionController::class, 'show'])
            ->whereNumber('lamaran')
            ->name('show');

        Route::post('/{lamaran}/terima', [ApplicantDecisionController::class, 'accept'])
            ->whereNumber('lamaran')
            ->name('accept');

        Route::post('/{lamaran}/tolak', [ApplicantDecisionController::class, 'reject'])
            ->whereNumber('lamaran')
            ->name('reject');

        // Fitur Update Status Pekerjaan (US-11 — Penyedia Pekerjaan)
        Route::post('/{lamaran}/mulai-pekerjaan', [WorkStatusController::class, 'start'])
            ->whereNumber('lamaran')
            ->name('work.start');

        Route::post('/{lamaran}/selesaikan-pekerjaan', [WorkStatusController::class, 'complete'])
            ->whereNumber('lamaran')
            ->name('work.complete');
        // Fitur Melaporkan Pekerja
        Route::post('/{lamaran}/lapor', [LaporanPekerjaController::class, 'store'])
            ->whereNumber('lamaran')
            ->name('report.store');
    });
