<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LaporanAkun;
use App\Models\LaporanPekerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LaporanAkunController extends Controller
{
    private const STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'ditinjau' => 'Ditinjau',
        'ditindaklanjuti' => 'Ditindaklanjuti',
        'ditolak' => 'Ditolak',
    ];

    private const UPDATE_STATUS_LABELS = [
        'ditinjau' => 'Ditinjau',
        'ditindaklanjuti' => 'Ditindaklanjuti',
        'ditolak' => 'Ditolak',
    ];

    public function index(Request $request): View
{
    $validated = $request->validate([
        'status' => ['nullable', 'string', Rule::in(array_keys(self::STATUS_LABELS))],
        'tab' => ['nullable', Rule::in(['akun', 'pekerja'])],
    ]);

    $activeTab = $validated['tab'] ?? 'akun';

    $reports = LaporanAkun::query()
        ->with(['pelapor', 'akunDilaporkan', 'lowongan'])
        ->when($validated['status'] ?? null, function ($query, string $status): void {
            $query->where('status_laporan', $status);
        })
        ->orderByDesc('tanggal_laporan')
        ->orderByDesc('id_laporan')
        ->paginate(10)
        ->withQueryString();

    $workerReports = LaporanPekerja::query()
        ->orderByDesc('id')
        ->paginate(10)
        ->withQueryString();

    return view('admin.reports.index', [
        'reports' => $reports,
        'workerReports' => $workerReports,
        'activeTab' => $activeTab,
        'statusLabels' => self::STATUS_LABELS,
        'selectedStatus' => $validated['status'] ?? '',
    ]);
}

    public function show(LaporanAkun $report): View
    {
        $report->load(['pelapor', 'akunDilaporkan', 'lowongan']);

        return view('admin.reports.show', [
            'report' => $report,
            'statusLabels' => self::STATUS_LABELS,
            'updateStatusLabels' => self::UPDATE_STATUS_LABELS,
        ]);
    }

    public function updateStatus(Request $request, LaporanAkun $report): RedirectResponse
    {
        $validated = $request->validate([
            'status_laporan' => [
                'required',
                'string',
                Rule::in(array_keys(self::UPDATE_STATUS_LABELS)),
            ],
        ], [
            'status_laporan.in' => 'Status laporan yang dipilih tidak valid.',
        ]);

        $report->status_laporan = $validated['status_laporan'];
        $report->save();

        return to_route('admin.reports.show', $report)
            ->with('success', 'Status laporan berhasil diperbarui.');
    }
}
