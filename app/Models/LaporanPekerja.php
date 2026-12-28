<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function lamaran(): BelongsTo
    {
        return $this->belongsTo(
            Lamaran::class,
            'id_lamaran',
            'id_lamaran'
        );
    }
}