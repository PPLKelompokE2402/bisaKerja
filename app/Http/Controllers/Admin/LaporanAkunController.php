<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LaporanAkun;
use App\Models\LaporanPekerja;
use App\Models\TindakLanjutLaporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LaporanAkunController extends Controller
{
    private const STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'ditinjau' => 'Diproses',
        'ditindaklanjuti' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    private const UPDATE_STATUS_LABELS = [
        'ditinjau' => 'Diproses',
        'ditindaklanjuti' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    private const SANCTION_LABELS = [
        'tidak_ada' => 'Tidak ada sanksi',
        'peringatan' => 'Peringatan tertulis',
        'nonaktifkan_lowongan' => 'Nonaktifkan lowongan terkait',
        'tangguhkan_akun' => 'Tangguhkan akun terlapor',
    ];

    private const WORKER_SANCTION_LABELS = [
        'tidak_ada' => 'Tidak ada sanksi',
        'peringatan' => 'Peringatan tertulis',
        'tangguhkan_akun' => 'Tangguhkan akun pekerja terlapor',
    ];

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(array_keys(self::STATUS_LABELS))],
            'worker_status' => ['nullable', 'string', Rule::in(array_keys(self::STATUS_LABELS))],
            'tab' => ['nullable', Rule::in(['akun', 'pekerja'])],
        ]);

        $activeTab = $validated['tab'] ?? 'akun';
        $selectedStatus = $validated['status'] ?? '';
        $selectedWorkerStatus = $validated['worker_status'] ?? '';

        $reports = LaporanAkun::query()
            ->with(['pelapor', 'akunDilaporkan', 'lowongan'])
            ->withCount('tindakLanjut')
            ->when($selectedStatus !== '', function ($query) use ($selectedStatus): void {
                $query->where('status_laporan', $selectedStatus);
            })
            ->orderByDesc('tanggal_laporan')
            ->orderByDesc('id_laporan')
            ->paginate(10, ['*'], 'akun_page')
            ->withQueryString();

        $workerReports = LaporanPekerja::query()
            ->with(['lamaran.pencari', 'lamaran.lowongan.employer'])
            ->withCount('tindakLanjut')
            ->when($selectedWorkerStatus !== '', function ($query) use ($selectedWorkerStatus): void {
                $query->where('status', $selectedWorkerStatus);
            })
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'pekerja_page')
            ->withQueryString();

        $akunStatusTotals = LaporanAkun::query()
            ->select('status_laporan', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status_laporan')
            ->pluck('aggregate', 'status_laporan');

        $workerStatusTotals = LaporanPekerja::query()
            ->select('status', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $akunCounts = ['total' => (int) $akunStatusTotals->sum()];
        $workerCounts = ['total' => (int) $workerStatusTotals->sum()];

        foreach (array_keys(self::STATUS_LABELS) as $statusKey) {
            $akunCounts[$statusKey] = (int) ($akunStatusTotals[$statusKey] ?? 0);
            $workerCounts[$statusKey] = (int) ($workerStatusTotals[$statusKey] ?? 0);
        }

        return view('admin.reports.index', [
            'reports' => $reports,
            'workerReports' => $workerReports,
            'activeTab' => $activeTab,
            'statusLabels' => self::STATUS_LABELS,
            'selectedStatus' => $selectedStatus,
            'selectedWorkerStatus' => $selectedWorkerStatus,
            'akunCounts' => $akunCounts,
            'workerCounts' => $workerCounts,
        ]);
    }

    public function show(LaporanAkun $report): View
    {
        $report->load(['pelapor', 'akunDilaporkan', 'lowongan', 'tindakLanjut.admin']);

        return view('admin.reports.show', [
            'report' => $report,
            'statusLabels' => self::STATUS_LABELS,
            'updateStatusLabels' => self::UPDATE_STATUS_LABELS,
            'sanctionLabels' => self::SANCTION_LABELS,
        ]);
    }

    public function storeNote(Request $request, LaporanAkun $report): RedirectResponse
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
            'keputusan_tindakan' => ['nullable', 'string', Rule::in(array_keys(self::SANCTION_LABELS))],
        ], [
            'catatan.required' => 'Catatan pemeriksaan wajib diisi.',
            'catatan.string' => 'Catatan pemeriksaan harus berupa teks.',
            'catatan.min' => 'Catatan pemeriksaan minimal 5 karakter.',
            'catatan.max' => 'Catatan pemeriksaan maksimal 2000 karakter.',
            'keputusan_tindakan.in' => 'Keputusan tindakan yang dipilih tidak valid.',
        ]);

        TindakLanjutLaporan::query()->create([
            'id_laporan_akun' => $report->getKey(),
            'id_admin' => $request->user()->getKey(),
            'catatan' => trim($validated['catatan']),
            'keputusan_tindakan' => $validated['keputusan_tindakan'] ?: null,
        ]);

        return to_route('admin.reports.show', $report)
            ->with('success', 'Catatan tindak lanjut berhasil ditambahkan.');
    }

    public function updateStatus(Request $request, LaporanAkun $report): RedirectResponse
    {
        $validated = $request->validate([
            'status_laporan' => [
                'required',
                'string',
                Rule::in(array_keys(self::UPDATE_STATUS_LABELS)),
            ],
            'tindakan_sanksi' => [
                'nullable',
                'string',
                Rule::in(array_keys(self::SANCTION_LABELS)),
            ],
        ], [
            'status_laporan.required' => 'Status laporan wajib dipilih.',
            'status_laporan.in' => 'Status laporan yang dipilih tidak valid.',
            'tindakan_sanksi.in' => 'Tindakan sanksi yang dipilih tidak valid.',
        ]);

        $newStatus = $validated['status_laporan'];
        $sanction = $validated['tindakan_sanksi'] ?? 'tidak_ada';
        $adminId = $request->user()->getKey();

        $sanctionMessage = '';

        DB::transaction(function () use ($report, $newStatus, $sanction, $adminId, &$sanctionMessage): void {
            $report->loadMissing(['akunDilaporkan', 'lowongan']);
            $report->status_laporan = $newStatus;
            $report->save();

            if ($newStatus !== 'ditolak') {
                if ($sanction === 'nonaktifkan_lowongan' && $report->lowongan) {
                    $report->lowongan->status_lowongan = 'ditutup';
                    $report->lowongan->save();
                    $sanctionMessage = ' Lowongan terkait telah dinonaktifkan (ditutup).';
                } elseif ($sanction === 'tangguhkan_akun' && $report->akunDilaporkan) {
                    $report->akunDilaporkan->status_akun = 'ditangguhkan';
                    $report->akunDilaporkan->save();
                    $sanctionMessage = ' Akun penyedia terlapor telah ditangguhkan.';
                } elseif ($sanction === 'peringatan') {
                    $sanctionMessage = ' Peringatan tertulis telah dicatat.';
                }
            }

            if ($sanction !== 'tidak_ada' || $newStatus === 'ditolak') {
                $statusLabel = self::STATUS_LABELS[$newStatus] ?? $newStatus;
                $sanctionLabel = $newStatus === 'ditolak'
                    ? 'Tidak ada sanksi'
                    : (self::SANCTION_LABELS[$sanction] ?? $sanction);

                $note = $newStatus === 'ditolak'
                    ? 'Status laporan diubah menjadi Ditolak. Objek terlapor tetap aktif.'
                    : "Status laporan diubah menjadi {$statusLabel} dengan tindakan: {$sanctionLabel}.";

                TindakLanjutLaporan::query()->create([
                    'id_laporan_akun' => $report->getKey(),
                    'id_admin' => $adminId,
                    'catatan' => $note,
                    'keputusan_tindakan' => $newStatus === 'ditolak' ? 'tidak_ada' : $sanction,
                ]);
            }
        });

        $flashMessage = $sanctionMessage === ''
            ? 'Status laporan berhasil diperbarui.'
            : 'Status laporan berhasil diperbarui.'.$sanctionMessage;

        return to_route('admin.reports.show', $report)
            ->with('success', $flashMessage);
    }

    public function destroy(LaporanAkun $report): RedirectResponse
    {
        DB::transaction(function () use ($report): void {
            $report->delete();
        });

        return to_route('admin.reports.index', ['tab' => 'akun'])
            ->with('success', 'Laporan akun berhasil dihapus.');
    }

    public function showWorker(LaporanPekerja $workerReport): View
    {
        $workerReport->load(['lamaran.pencari', 'lamaran.lowongan.employer', 'tindakLanjut.admin']);

        return view('admin.reports.worker-show', [
            'report' => $workerReport,
            'statusLabels' => self::STATUS_LABELS,
            'updateStatusLabels' => self::UPDATE_STATUS_LABELS,
            'sanctionLabels' => self::WORKER_SANCTION_LABELS,
        ]);
    }

    public function storeWorkerNote(Request $request, LaporanPekerja $workerReport): RedirectResponse
    {
        $validated = $request->validate([
            'catatan' => ['required', 'string', 'min:5', 'max:2000'],
            'keputusan_tindakan' => ['nullable', 'string', Rule::in(array_keys(self::WORKER_SANCTION_LABELS))],
        ], [
            'catatan.required' => 'Catatan pemeriksaan wajib diisi.',
            'catatan.string' => 'Catatan pemeriksaan harus berupa teks.',
            'catatan.min' => 'Catatan pemeriksaan minimal 5 karakter.',
            'catatan.max' => 'Catatan pemeriksaan maksimal 2000 karakter.',
            'keputusan_tindakan.in' => 'Keputusan tindakan yang dipilih tidak valid.',
        ]);

        TindakLanjutLaporan::query()->create([
            'id_laporan_pekerja' => $workerReport->getKey(),
            'id_admin' => $request->user()->getKey(),
            'catatan' => trim($validated['catatan']),
            'keputusan_tindakan' => $validated['keputusan_tindakan'] ?: null,
        ]);

        return to_route('admin.reports.worker.show', $workerReport)
            ->with('success', 'Catatan tindak lanjut laporan pekerja berhasil ditambahkan.');
    }

    public function updateWorkerStatus(Request $request, LaporanPekerja $workerReport): RedirectResponse
    {
        $validated = $request->validate([
            'status' => [
                'required',
                'string',
                Rule::in(array_keys(self::UPDATE_STATUS_LABELS)),
            ],
            'tindakan_sanksi' => [
                'nullable',
                'string',
                Rule::in(array_keys(self::WORKER_SANCTION_LABELS)),
            ],
        ], [
            'status.required' => 'Status laporan pekerja wajib dipilih.',
            'status.in' => 'Status laporan pekerja yang dipilih tidak valid.',
            'tindakan_sanksi.in' => 'Tindakan sanksi yang dipilih tidak valid.',
        ]);

        $newStatus = $validated['status'];
        $sanction = $validated['tindakan_sanksi'] ?? 'tidak_ada';
        $adminId = $request->user()->getKey();

        $sanctionMessage = '';

        DB::transaction(function () use ($workerReport, $newStatus, $sanction, $adminId, &$sanctionMessage): void {
            $workerReport->loadMissing(['lamaran.pencari']);
            $workerReport->status = $newStatus;
            $workerReport->save();

            if ($newStatus !== 'ditolak') {
                $workerAccount = $workerReport->lamaran?->pencari;

                if ($sanction === 'tangguhkan_akun' && $workerAccount) {
                    $workerAccount->status_akun = 'ditangguhkan';
                    $workerAccount->save();
                    $sanctionMessage = ' Akun pekerja terlapor telah ditangguhkan.';
                } elseif ($sanction === 'peringatan') {
                    $sanctionMessage = ' Peringatan tertulis telah dicatat.';
                }
            }

            if ($sanction !== 'tidak_ada' || $newStatus === 'ditolak') {
                $statusLabel = self::STATUS_LABELS[$newStatus] ?? $newStatus;
                $sanctionLabel = $newStatus === 'ditolak'
                    ? 'Tidak ada sanksi'
                    : (self::WORKER_SANCTION_LABELS[$sanction] ?? $sanction);

                $note = $newStatus === 'ditolak'
                    ? 'Status laporan pekerja diubah menjadi Ditolak. Akun pekerja tetap aktif.'
                    : "Status laporan pekerja diubah menjadi {$statusLabel} dengan tindakan: {$sanctionLabel}.";

                TindakLanjutLaporan::query()->create([
                    'id_laporan_pekerja' => $workerReport->getKey(),
                    'id_admin' => $adminId,
                    'catatan' => $note,
                    'keputusan_tindakan' => $newStatus === 'ditolak' ? 'tidak_ada' : $sanction,
                ]);
            }
        });

        $flashMessage = $sanctionMessage === ''
            ? 'Status laporan pekerja berhasil diperbarui.'
            : 'Status laporan pekerja berhasil diperbarui.'.$sanctionMessage;

        return to_route('admin.reports.worker.show', $workerReport)
            ->with('success', $flashMessage);
    }

    public function destroyWorker(LaporanPekerja $workerReport): RedirectResponse
    {
        DB::transaction(function () use ($workerReport): void {
            $workerReport->delete();
        });

        return to_route('admin.reports.index', ['tab' => 'pekerja'])
            ->with('success', 'Laporan pekerja berhasil dihapus.');
    }
}
