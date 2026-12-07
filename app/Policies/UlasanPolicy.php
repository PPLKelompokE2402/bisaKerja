<?php

namespace App\Policies;

use App\Models\Lamaran;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class UlasanPolicy
{
    /**
     * Determine whether the provider can view their reviews list.
     */
    public function viewAny(User $user): bool
    {
        return $user->isEmployer();
    }

    /**
     * Determine whether the worker can view reviews they received.
     */
    public function viewReceived(User $user): bool
    {
        return ($user->role ?? '') === 'pencari_kerja';
    }

    /**
     * Determine whether the provider can view the detail of a specific review.
     */
    public function view(User $user, Ulasan $ulasan): Response
    {
        return $this->ownsReview($user, $ulasan);
    }

    /**
     * Determine whether the provider can create reviews.
     */
    public function create(User $user): bool
    {
        return $user->isEmployer();
    }

    /**
     * Determine whether the provider owns the vacancy linked to the application.
     */
    public function createForApplication(User $user, Lamaran $lamaran): Response
    {
        $lamaran->loadMissing('lowongan:id_lowongan,id_penyedia');

        if (! $user->isEmployer() || (int) $lamaran->lowongan?->id_penyedia !== (int) $user->getKey()) {
            return Response::deny('Anda hanya dapat mengulas pekerja pada lowongan milik Anda sendiri.');
        }

        return Response::allow();
    }

    /**
     * Determine whether the provider can update the review.
     */
    public function update(User $user, Ulasan $ulasan): Response
    {
        return $this->ownsReview($user, $ulasan);
    }

    /**
     * Determine whether the provider can delete the review.
     */
    public function delete(User $user, Ulasan $ulasan): Response
    {
        return $this->ownsReview($user, $ulasan);
    }

    /**
     * Ensure the authenticated provider is the author of the review.
     */
    private function ownsReview(User $user, Ulasan $ulasan): Response
    {
        if (! $user->isEmployer() || (int) $ulasan->id_pemberi_ulasan !== (int) $user->getKey()) {
            return Response::deny('Anda tidak memiliki izin untuk mengakses atau mengubah ulasan ini.');
        }

        return Response::allow();
    }
}
