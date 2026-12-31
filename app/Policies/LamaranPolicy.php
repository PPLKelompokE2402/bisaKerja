<?php

namespace App\Policies;

use App\Models\Lamaran;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LamaranPolicy
{
    /**
     * Determine whether the provider can view the applicant detail page.
     */
    public function view(User $user, Lamaran $lamaran): Response
    {
        return $this->ownsApplicationVacancy($user, $lamaran);
    }

    /**
     * Determine whether the provider can accept or reject the application.
     */
    public function decide(User $user, Lamaran $lamaran): Response
    {
        return $this->ownsApplicationVacancy($user, $lamaran);
    }

    /**
     * Determine whether the provider can update the work status of the application.
     */
    public function updateWorkStatus(User $user, Lamaran $lamaran): Response
    {
        return $this->ownsApplicationVacancy($user, $lamaran);
    }

    /**
     * Ensure only the provider who owns the vacancy can inspect or decide on this application.
     */
    private function ownsApplicationVacancy(User $user, Lamaran $lamaran): Response
    {
        $lamaran->loadMissing('lowongan:id_lowongan,id_penyedia');

        if (! $user->isEmployer() || (int) $lamaran->lowongan?->id_penyedia !== (int) $user->getKey()) {
            return Response::deny('Anda tidak memiliki izin untuk memproses lamaran ini.');
        }

        return Response::allow();
    }
}
