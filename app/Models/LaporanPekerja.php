<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LaporanPekerja extends Model
{
    protected $table = 'laporan_pekerjas';

    protected $fillable = [
        'id_lamaran',
        'alasan',
        'deskripsi',
        'bukti',
        'status',
    ];

    /**
     * Get the job application associated with this worker report.
     *
     * @return BelongsTo<Lamaran, $this>
     */
    public function lamaran(): BelongsTo
    {
        return $this->belongsTo(
            Lamaran::class,
            'id_lamaran',
            'id_lamaran'
        );
    }

    /**
     * Get follow-up notes and sanction decisions for this worker report.
     *
     * @return HasMany<TindakLanjutLaporan, $this>
     */
    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjutLaporan::class, 'id_laporan_pekerja', 'id')
            ->latest('created_at')
            ->latest('id');
    }
}
