<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUlasanRequest;
use App\Http\Requests\UpdateUlasanRequest;
use App\Models\Lamaran;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UlasanController extends Controller
{
    /**
     * Display the provider's given reviews and completed applications awaiting review.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Ulasan::class);

        /** @var User $user */
        $user = $request->user();

        $reviews = Ulasan::query()
            ->ownedByProvider($user)
            ->with([
                'penerimaUlasan:id_pengguna,nama,foto_profil,keahlian',
                'lamaran:id_lamaran,id_lowongan,id_pencari,status_lamaran,status_pekerjaan,tanggal_selesai',
                'lamaran.lowongan:id_lowongan,judul,lokasi,waktu_pekerjaan,upah',
            ])
            ->orderByDesc('tanggal_ulasan')
            ->orderByDesc('id_ulasan')
            ->paginate(10);

        $pendingReviews = Lamaran::query()
            ->eligibleForReviewByProvider($user)
            ->whereDoesntHave('ulasan', function (Builder $query) use ($user): void {
                $query->where('id_pemberi_ulasan', $user->getKey());
            })
            ->with([
                'pencari:id_pengguna,nama,foto_profil,keahlian',
                'lowongan:id_lowongan,judul,lokasi,waktu_pekerjaan,upah',
            ])
            ->orderByDesc('tanggal_selesai')
            ->orderByDesc('id_lamaran')
            ->get();

        $totalReviews = Ulasan::query()->ownedByProvider($user)->count();
        $averageGivenRating = $totalReviews > 0
            ? round((float) Ulasan::query()->ownedByProvider($user)->avg('rating'), 1)
            : null;

        return view('ulasan.index', compact(
            'reviews',
            'pendingReviews',
            'totalReviews',
            'averageGivenRating',
        ));
    }

    /**
     * Show the form for creating a new worker review.
     */
    public function create(Request $request): View|RedirectResponse
    {
        Gate::authorize('create', Ulasan::class);

        /** @var User $user */
        $user = $request->user();

        $eligibleApplications = Lamaran::query()
            ->eligibleForReviewByProvider($user)
            ->whereDoesntHave('ulasan', function (Builder $query) use ($user): void {
                $query->where('id_pemberi_ulasan', $user->getKey());
            })
            ->with([
                'pencari:id_pengguna,nama,foto_profil,keahlian',
                'lowongan:id_lowongan,judul,lokasi,waktu_pekerjaan,upah',
            ])
            ->orderByDesc('tanggal_selesai')
            ->orderByDesc('id_lamaran')
            ->get();

        $selectedApplication = null;

        if ($request->filled('lamaran')) {
            $candidate = Lamaran::with([
                'pencari:id_pengguna,nama,foto_profil,keahlian',
                'lowongan:id_lowongan,id_penyedia,judul,lokasi,waktu_pekerjaan,upah',
            ])->findOrFail((int) $request->query('lamaran'));

            Gate::authorize('createForApplication', [Ulasan::class, $candidate]);

            if (! $candidate->isEligibleForReview()) {
                return redirect()
                    ->route('ulasan.index')
                    ->with('error', 'Ulasan hanya dapat diberikan jika lamaran sudah diterima dan pekerjaan telah selesai.');
            }

            $alreadyReviewed = Ulasan::query()
                ->where('id_lamaran', $candidate->getKey())
                ->where('id_pemberi_ulasan', $user->getKey())
                ->exists();

            if ($alreadyReviewed) {
                return redirect()
                    ->route('ulasan.index')
                    ->with('error', 'Anda sudah memberikan ulasan untuk pekerjaan ini.');
            }

            $selectedApplication = $candidate;
        } elseif ($eligibleApplications->count() === 1) {
            $selectedApplication = $eligibleApplications->first();
        }

        return view('ulasan.create', compact('eligibleApplications', 'selectedApplication'));
    }

    /**
     * Store a newly created review in the database.
     */
    public function store(StoreUlasanRequest $request): RedirectResponse
    {
        Gate::authorize('create', Ulasan::class);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validated();

        $lamaran = Lamaran::with([
            'lowongan:id_lowongan,id_penyedia,judul',
            'pencari:id_pengguna,nama',
        ])->findOrFail((int) $validated['id_lamaran']);

        Gate::authorize('createForApplication', [Ulasan::class, $lamaran]);

        if ($lamaran->status_lamaran !== 'diterima') {
            return back()
                ->withInput()
                ->with('error', 'Ulasan hanya dapat diberikan pada lamaran yang berstatus diterima.');
        }

        if ($lamaran->status_pekerjaan !== 'selesai') {
            return back()
                ->withInput()
                ->with('error', 'Ulasan hanya dapat diberikan setelah pekerjaan berstatus selesai.');
        }

        $alreadyReviewed = Ulasan::query()
            ->where('id_lamaran', $lamaran->getKey())
            ->where('id_pemberi_ulasan', $user->getKey())
            ->exists();

        if ($alreadyReviewed) {
            return back()
                ->withInput()
                ->with('error', 'Anda sudah memberikan ulasan untuk lamaran ini.');
        }

        try {
            Ulasan::create([
                'id_lamaran' => $lamaran->getKey(),
                'id_pemberi_ulasan' => $user->getKey(),
                'id_penerima_ulasan' => $lamaran->id_pencari,
                'rating' => (int) $validated['rating'],
                'komentar' => $validated['komentar'],
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->with('error', 'Anda sudah memberikan ulasan untuk lamaran ini.');
        }

        return redirect()
            ->route('ulasan.index')
            ->with('status', 'Ulasan pekerja berhasil disimpan.');
    }

    /**
     * Display the specified review detail for its provider author.
     */
    public function show(Ulasan $ulasan): View
    {
        Gate::authorize('view', $ulasan);

        $ulasan->load([
            'penerimaUlasan:id_pengguna,nama,foto_profil,keahlian,alamat',
            'pemberiUlasan:id_pengguna,nama,nama_usaha',
            'lamaran:id_lamaran,id_lowongan,id_pencari,status_lamaran,status_pekerjaan,tanggal_lamaran,tanggal_selesai',
            'lamaran.lowongan:id_lowongan,judul,lokasi,upah,waktu_pekerjaan',
        ]);

        return view('ulasan.show', compact('ulasan'));
    }

    /**
     * Show the form for editing the specified review.
     */
    public function edit(Ulasan $ulasan): View
    {
        Gate::authorize('update', $ulasan);

        $ulasan->load([
            'penerimaUlasan:id_pengguna,nama,foto_profil,keahlian',
            'lamaran:id_lamaran,id_lowongan,id_pencari,tanggal_selesai',
            'lamaran.lowongan:id_lowongan,judul,lokasi,waktu_pekerjaan',
        ]);

        return view('ulasan.edit', compact('ulasan'));
    }

    /**
     * Update the specified review in the database.
     */
    public function update(UpdateUlasanRequest $request, Ulasan $ulasan): RedirectResponse
    {
        Gate::authorize('update', $ulasan);

        $validated = $request->validated();

        $ulasan->update([
            'rating' => (int) $validated['rating'],
            'komentar' => $validated['komentar'],
        ]);

        return redirect()
            ->route('ulasan.show', $ulasan)
            ->with('status', 'Ulasan berhasil diperbarui.');
    }

    /**
     * Remove the specified review from storage without deleting related records.
     */
    public function destroy(Ulasan $ulasan): RedirectResponse
    {
        Gate::authorize('delete', $ulasan);

        $ulasan->delete();

        return redirect()
            ->route('ulasan.index')
            ->with('status', 'Ulasan berhasil dihapus.');
    }

    /**
     * Display read-only reviews received by the authenticated worker.
     */
    public function received(Request $request): View
    {
        Gate::authorize('viewReceived', Ulasan::class);

        /** @var User $user */
        $user = $request->user();

        $reviewsQuery = Ulasan::query()->receivedByWorker($user);
        $totalReviews = (clone $reviewsQuery)->count();
        $averageRating = $totalReviews > 0
            ? round((float) (clone $reviewsQuery)->avg('rating'), 1)
            : null;

        $reviews = $reviewsQuery
            ->with([
                'pemberiUlasan:id_pengguna,nama,nama_usaha,foto_profil',
                'lamaran:id_lamaran,id_lowongan,tanggal_selesai',
                'lamaran.lowongan:id_lowongan,judul,lokasi,waktu_pekerjaan,upah',
            ])
            ->orderByDesc('tanggal_ulasan')
            ->orderByDesc('id_ulasan')
            ->paginate(10);

        return view('ulasan.received', compact('reviews', 'totalReviews', 'averageRating'));
    }
}
