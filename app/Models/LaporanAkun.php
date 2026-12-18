<?php

namespace App\Models;

use Database\Factories\LaporanAkunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanAkun extends Model
{
    /** @use HasFactory<LaporanAkunFactory> */
    use HasFactory;

    protected $table = 'laporan_akun';

    protected $primaryKey = 'id_laporan';

    public $timestamps = false;

    protected $fillable = [
        'id_pelapor',
        'id_akun_dilaporkan',
        'id_lowongan',
        'alasan',
        'deskripsi',
        'status_laporan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_laporan' => 'datetime',
        ];
    }

    /**
     * Get the job seeker who submitted the report.
     *
     * @return BelongsTo<User, $this>
     */
    public function pelapor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pelapor', 'id_pengguna');
    }

    /**
     * Get the account targeted by the report.
     *
     * @return BelongsTo<User, $this>
     */
    public function akunDilaporkan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_akun_dilaporkan', 'id_pengguna');
    }

    /**
     * Get the vacancy related to the report, when available.
     *
     * @return BelongsTo<JobVacancy, $this>
     */
    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'id_lowongan', 'id_lowongan');
    }
}
