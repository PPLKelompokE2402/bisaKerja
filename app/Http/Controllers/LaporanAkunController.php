<?php

namespace App\Http\Controllers;

use App\Models\JobVacancy;
use App\Models\LaporanAkun;
use App\Models\LaporanPekerja;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class LaporanAkunController extends Controller
{
    public function store(Request $request, JobVacancy $vacancy): RedirectResponse
    {
        $reporter = $request->user();

        abort_unless($reporter instanceof User && $reporter->role === 'pencari_kerja', 403);

        if ($reporter->status_akun !== 'aktif') {
            return to_route('jobs.show', $vacancy)
                ->with('error', 'Hanya Pencari Kerja dengan akun aktif yang dapat mengirim laporan.');
        }

        $validator = Validator::make($request->only('alasan', 'deskripsi'), [
            'alasan' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string', 'max:16383'],
        ], [
            'alasan.required' => 'Alasan laporan wajib diisi.',
            'alasan.string' => 'Alasan laporan harus berupa teks.',
            'alasan.max' => 'Alasan laporan maksimal 150 karakter.',
            'deskripsi.string' => 'Deskripsi laporan harus berupa teks.',
            'deskripsi.max' => 'Deskripsi laporan terlalu panjang.',
        ]);

        if ($validator->fails()) {
            return to_route('jobs.show', $vacancy)
                ->withInput()
                ->with('error', $validator->errors()->first());
        }

        $validated = $validator->validated();

        $result = DB::transaction(function () use ($reporter, $vacancy, $validated): string {
            $lockedVacancy = JobVacancy::query()
                ->lockForUpdate()
                ->findOrFail($vacancy->getKey());
            $reportedAccount = $lockedVacancy->employer;

            if ($reportedAccount?->is($reporter)) {
                return 'self_report';
            }

            if (! $reportedAccount || $reportedAccount->role !== 'penyedia_pekerjaan') {
                return 'not_provider';
            }

            $hasActiveReport = LaporanAkun::query()
                ->where('id_pelapor', $reporter->getKey())
                ->where('id_akun_dilaporkan', $reportedAccount->getKey())
                ->where('id_lowongan', $lockedVacancy->getKey())
                ->whereIn('status_laporan', ['menunggu', 'ditinjau'])
                ->exists();

            if ($hasActiveReport) {
                return 'duplicate';
            }

            LaporanAkun::query()->create([
                'id_pelapor' => $reporter->getKey(),
                'id_akun_dilaporkan' => $reportedAccount->getKey(),
                'id_lowongan' => $lockedVacancy->getKey(),
                'alasan' => $validated['alasan'],
                'deskripsi' => $validated['deskripsi'] ?? null,
                'status_laporan' => 'menunggu',
            ]);

            return 'created';
        });

        return match ($result) {
            'created' => to_route('jobs.show', $vacancy)
                ->with('success', 'Laporan berhasil dikirim kepada Admin untuk ditinjau.'),
            'self_report' => to_route('jobs.show', $vacancy)
                ->with('error', 'Anda tidak dapat melaporkan akun milik sendiri.'),
            'duplicate' => to_route('jobs.show', $vacancy)
                ->with('error', 'Laporan untuk lowongan ini masih menunggu atau sedang ditinjau.'),
            default => to_route('jobs.show', $vacancy)
                ->with('error', 'Penyedia lowongan ini tidak dapat diverifikasi untuk dilaporkan.'),
        };
    }
}
