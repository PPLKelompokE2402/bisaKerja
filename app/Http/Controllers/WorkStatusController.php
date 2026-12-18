<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class WorkStatusController extends Controller
{
    private const WORK_STATUS_LABELS = [
        'belum_mulai' => 'Belum Mulai',
        'berlangsung' => 'Berlangsung',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    /**
     * Mark an accepted application's work as ongoing (berlangsung).
     */
    public function start(Request $request, Lamaran $lamaran): JsonResponse|RedirectResponse
    {
        Gate::authorize('updateWorkStatus', $lamaran);

        $result = DB::transaction(function () use ($lamaran): array {
            $locked = Lamaran::query()
                ->whereKey($lamaran->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_lamaran !== 'diterima') {
                return [
                    'ok' => false,
                    'message' => 'Hanya lamaran yang sudah diterima yang dapat memulai pekerjaan.',
                    'application' => $locked,
                ];
            }

            if (! in_array($locked->status_pekerjaan, [null, '', 'belum_mulai'], true)) {
                return [
                    'ok' => false,
                    'message' => 'Pekerjaan hanya dapat dimulai apabila status pekerjaan masih belum mulai.',
                    'application' => $locked,
                ];
            }

            $locked->update([
                'status_pekerjaan' => 'berlangsung',
                'tanggal_mulai' => $locked->tanggal_mulai ?? now(),
            ]);

            return [
                'ok' => true,
                'message' => 'Status pekerjaan berhasil diperbarui menjadi berlangsung.',
                'application' => $locked->fresh(),
            ];
        });

        return $this->respond($request, $result);
    }

    /**
     * Mark an ongoing accepted application's work as completed (selesai).
     */
    public function complete(Request $request, Lamaran $lamaran): JsonResponse|RedirectResponse
    {
        Gate::authorize('updateWorkStatus', $lamaran);

        $validated = $request->validate([
            'catatan_penyelesaian' => ['nullable', 'string', 'max:1000'],
        ], [
            'catatan_penyelesaian.max' => 'Catatan penyelesaian maksimal 1000 karakter.',
        ]);

        $note = isset($validated['catatan_penyelesaian'])
            ? trim((string) $validated['catatan_penyelesaian'])
            : null;

        $result = DB::transaction(function () use ($lamaran, $note): array {
            $locked = Lamaran::query()
                ->whereKey($lamaran->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_lamaran !== 'diterima') {
                return [
                    'ok' => false,
                    'message' => 'Hanya lamaran yang sudah diterima yang dapat ditandai selesai.',
                    'application' => $locked,
                ];
            }

            if ($locked->status_pekerjaan === 'selesai') {
                return [
                    'ok' => false,
                    'message' => 'Pekerjaan ini sudah berstatus selesai dan tidak dapat diproses ulang.',
                    'application' => $locked,
                ];
            }

            if ($locked->status_pekerjaan === 'dibatalkan') {
                return [
                    'ok' => false,
                    'message' => 'Pekerjaan yang telah dibatalkan tidak dapat ditandai selesai.',
                    'application' => $locked,
                ];
            }

            if ($locked->status_pekerjaan !== 'berlangsung') {
                return [
                    'ok' => false,
                    'message' => 'Pekerjaan harus dimulai dan berstatus berlangsung terlebih dahulu sebelum ditandai selesai.',
                    'application' => $locked,
                ];
            }

            $attributes = [
                'status_pekerjaan' => 'selesai',
                'tanggal_selesai' => now(),
            ];

            if ($note !== null && $note !== '') {
                $attributes['catatan_penyelesaian'] = $note;
            }

            $locked->update($attributes);

            return [
                'ok' => true,
                'message' => 'Status pekerjaan berhasil diperbarui menjadi selesai.',
                'application' => $locked->fresh(),
            ];
        });

        return $this->respond($request, $result);
    }

    /**
     * Build JSON or redirect response consistently after updating work status.
     *
     * @param  array{ok: bool, message: string, application: Lamaran}  $result
     */
    private function respond(Request $request, array $result): JsonResponse|RedirectResponse
    {
        $application = $result['application'];

        if (! $result['ok']) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $result['message'],
                    'status_lamaran' => $application->status_lamaran,
                    'status_pekerjaan' => $application->status_pekerjaan,
                ], 422);
            }

            return back()->with('error', $result['message']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $result['message'],
                'data' => [
                    'id' => $application->id_lamaran,
                    'status' => $application->status_lamaran,
                    'status_label' => Lamaran::STATUS_LABELS[$application->status_lamaran] ?? $application->status_lamaran,
                    'status_pekerjaan' => $application->status_pekerjaan,
                    'status_pekerjaan_label' => self::WORK_STATUS_LABELS[$application->status_pekerjaan] ?? $application->status_pekerjaan,
                    'tanggal_mulai' => $application->tanggal_mulai?->toIso8601String(),
                    'tanggal_selesai' => $application->tanggal_selesai?->toIso8601String(),
                ],
            ]);
        }

        return redirect()
            ->route('provider.applications.show', $application)
            ->with('status', $result['message']);
    }
}
