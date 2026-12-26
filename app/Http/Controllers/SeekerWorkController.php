<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SeekerWorkController extends Controller
{
    public function index(Request $request): Response
    {
        abort_if($request->user()->status_akun === 'ditangguhkan', 403);

        $validated = $request->validate([
            'active_page' => ['sometimes', 'integer', 'min:1'],
            'history_page' => ['sometimes', 'integer', 'min:1'],
        ]);

        try {
            $owned = Lamaran::query()
                ->where('id_pencari', $request->user()->getKey())
                ->where('status_lamaran', 'diterima')
                ->with(['lowongan:id_lowongan,id_penyedia,judul,lokasi,upah,waktu_pekerjaan', 'lowongan.employer:id_pengguna,nama,nama_usaha'])
                ->orderByDesc('tanggal_lamaran')->orderByDesc('id_lamaran');

            $active = $this->paginate((clone $owned)->where(function (Builder $query): void {
                $query->whereNull('status_pekerjaan')->orWhereNotIn('status_pekerjaan', ['selesai', 'dibatalkan']);
            }), 'active_page', $validated['active_page'] ?? 1);
            $history = $this->paginate((clone $owned)->whereIn('status_pekerjaan', ['selesai', 'dibatalkan']), 'history_page', $validated['history_page'] ?? 1);
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('seeker.work', ['loadError' => true], 503);
        }

        return response()->view('seeker.work', compact('active', 'history'));
    }

    public function update(Request $request, int $lamaran): RedirectResponse
    {
        abort_if($request->user()->status_akun === 'ditangguhkan', 403);

        try {
            $application = Lamaran::query()
                ->where('id_pencari', $request->user()->getKey())
                ->where('status_lamaran', 'diterima')
                ->findOrFail($lamaran);

            $validated = $request->validate([
                'status_pekerjaan' => ['required', 'string', Rule::in(array_values(Lamaran::WORK_STATUS_TRANSITIONS))],
                'konfirmasi_selesai' => ['exclude_unless:status_pekerjaan,selesai', 'required', 'accepted'],
            ], [
                'status_pekerjaan.required' => 'Pilih status pekerjaan yang ingin diperbarui.',
                'status_pekerjaan.string' => 'Status pekerjaan tidak valid.',
                'status_pekerjaan.in' => 'Status pekerjaan tidak valid.',
                'konfirmasi_selesai.required' => 'Konfirmasikan bahwa pekerjaan sudah selesai.',
                'konfirmasi_selesai.accepted' => 'Konfirmasikan bahwa pekerjaan sudah selesai.',
            ]);

            $currentStatus = $application->status_pekerjaan ?? 'belum_mulai';
            if ((Lamaran::WORK_STATUS_TRANSITIONS[$currentStatus] ?? null) !== $validated['status_pekerjaan']) {
                throw ValidationException::withMessages([
                    'status_pekerjaan' => 'Perubahan status tidak diizinkan. Muat ulang halaman dan ikuti urutan pengerjaan.',
                ]);
            }

            $changes = ['status_pekerjaan' => $validated['status_pekerjaan']];
            if ($validated['status_pekerjaan'] === 'berlangsung') {
                $changes['tanggal_mulai'] = $application->tanggal_mulai ?? now();
            } else {
                $changes['tanggal_selesai'] = now();
            }

            $updated = Lamaran::query()
                ->whereKey($application->getKey())
                ->where('id_pencari', $request->user()->getKey())
                ->where('status_lamaran', 'diterima')
                ->where('status_pekerjaan', $application->status_pekerjaan)
                ->update($changes);

            if ($updated !== 1) {
                return redirect()->route('seeker.work.index')
                    ->with('error', 'Data pekerjaan telah berubah. Periksa status terbaru sebelum mencoba lagi.');
            }
        } catch (QueryException $exception) {
            report($exception);

            return redirect()->route('seeker.work.index')
                ->with('error', 'Status pekerjaan gagal disimpan. Silakan coba lagi.');
        }

        return redirect()->route('seeker.work.index')->with('success', 'Status pekerjaan berhasil diperbarui.');
    }

    private function paginate(Builder $query, string $pageName, int $page): LengthAwarePaginator
    {
        $result = $query->paginate(15, ['*'], $pageName, $page);
        if ($page > $result->lastPage()) {
            $result = $query->paginate(15, ['*'], $pageName, $result->lastPage());
        }

        return $result->withQueryString();
    }
}
