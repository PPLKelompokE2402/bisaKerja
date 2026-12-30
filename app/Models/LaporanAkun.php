<?php

namespace App\Models;

use Database\Factories\LaporanAkunFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        'bukti',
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

    /**
     * Get follow-up notes and sanction decisions for this account report.
     *
     * @return HasMany<TindakLanjutLaporan, $this>
     */
    public function tindakLanjut(): HasMany
    {
        return $this->hasMany(TindakLanjutLaporan::class, 'id_laporan_akun', 'id_laporan')
            ->latest('created_at')
            ->latest('id');
    }
}
