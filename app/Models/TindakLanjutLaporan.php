<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TindakLanjutLaporan extends Model
{
    protected $table = 'tindak_lanjut_laporan';

    protected $fillable = [
        'id_laporan_akun',
        'id_laporan_pekerja',
        'id_admin',
        'catatan',
        'keputusan_tindakan',
    ];

    /**
     * Get the admin who recorded this follow-up note.
     *
     * @return BelongsTo<User, $this>
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_admin', 'id_pengguna');
    }

    /**
     * Get the related provider/account report, if applicable.
     *
     * @return BelongsTo<LaporanAkun, $this>
     */
    public function laporanAkun(): BelongsTo
    {
        return $this->belongsTo(LaporanAkun::class, 'id_laporan_akun', 'id_laporan');
    }

    /**
     * Get the related worker report, if applicable.
     *
     * @return BelongsTo<LaporanPekerja, $this>
     */
    public function laporanPekerja(): BelongsTo
    {
        return $this->belongsTo(LaporanPekerja::class, 'id_laporan_pekerja', 'id');
    }
}
