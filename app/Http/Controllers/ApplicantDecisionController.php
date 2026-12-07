<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ApplicantDecisionController extends Controller
{
    /**
     * Display the dedicated applicant detail page for the vacancy owner.
     */
    public function show(Lamaran $lamaran): View
    {
        Gate::authorize('view', $lamaran);

        $lamaran->load([
            'lowongan:id_lowongan,id_penyedia,judul,lokasi,upah,waktu_pekerjaan',
            'pencari:id_pengguna,nama,email,nomor_telepon,tanggal_lahir,alamat,deskripsi_diri,keahlian,pengalaman_kerja,cv,foto_profil',
        ]);

        $applicant = $lamaran->pencari;
        $hasCv = $this->availableFile($applicant?->cv, 'cv');
        $hasPhoto = $this->availableFile($applicant?->foto_profil, 'foto');
        $statusLabel = Lamaran::STATUS_LABELS[$lamaran->status_lamaran] ?? ucfirst((string) $lamaran->status_lamaran);

        return view('provider.applicant-detail', compact(
            'lamaran',
            'hasCv',
            'hasPhoto',
            'statusLabel',
        ));
    }

    /**
     * Accept a pending job application.
     */
    public function accept(Request $request, Lamaran $lamaran): JsonResponse|RedirectResponse
    {
        return $this->processDecision(
            $request,
            $lamaran,
            'diterima',
            'Lamaran pelamar berhasil diterima.',
        );
    }

    /**
     * Reject a pending job application.
     */
    public function reject(Request $request, Lamaran $lamaran): JsonResponse|RedirectResponse
    {
        return $this->processDecision(
            $request,
            $lamaran,
            'ditolak',
            'Lamaran pelamar berhasil ditolak.',
        );
    }

    /**
     * Process an accept or reject decision safely inside a database transaction.
     */
    private function processDecision(
        Request $request,
        Lamaran $lamaran,
        string $targetStatus,
        string $successMessage,
    ): JsonResponse|RedirectResponse {
        Gate::authorize('decide', $lamaran);

        $updatedApplication = DB::transaction(function () use ($lamaran, $targetStatus): ?Lamaran {
            $locked = Lamaran::query()
                ->whereKey($lamaran->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_lamaran !== 'menunggu') {
                return null;
            }

            // Hanya ubah status_lamaran; status_pekerjaan tetap mengikuti alur pekerjaan existing.
            $locked->update([
                'status_lamaran' => $targetStatus,
            ]);

            return $locked->fresh();
        });

        if ($updatedApplication === null) {
            $current = $lamaran->fresh();
            $errorMessage = 'Lamaran ini sudah diproses sebelumnya dan tidak dapat diubah kembali.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $errorMessage,
                    'status' => $current?->status_lamaran,
                ], 422);
            }

            return back()->with('error', $errorMessage);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $successMessage,
                'data' => [
                    'id' => $updatedApplication->id_lamaran,
                    'status' => $updatedApplication->status_lamaran,
                    'status_label' => Lamaran::STATUS_LABELS[$updatedApplication->status_lamaran] ?? $updatedApplication->status_lamaran,
                    'status_pekerjaan' => $updatedApplication->status_pekerjaan,
                ],
            ]);
        }

        return redirect()
            ->route('provider.applications.show', $updatedApplication)
            ->with('status', $successMessage);
    }

    /**
     * Check safely whether a stored applicant file exists on its expected disk.
     */
    private function availableFile(?string $path, string $type): bool
    {
        $pattern = $type === 'cv'
            ? '~\Acv/[a-zA-Z0-9_-]+\.(?:pdf|docx?)\z~i'
            : '~\Afoto-profil/[a-zA-Z0-9_-]+\.(?:jpe?g|png)\z~i';
        $disk = $type === 'cv' ? 'local' : 'public';

        return $path !== null && preg_match($pattern, $path) === 1 && Storage::disk($disk)->exists($path);
    }
}
