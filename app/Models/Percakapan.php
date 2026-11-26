<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Percakapan extends Model
{
    use HasFactory;

    protected $table = 'percakapan';

    protected $primaryKey = 'id_percakapan';

    public const CREATED_AT = 'dibuat_pada';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_lowongan',
        'id_pencari',
        'id_penyedia',
    ];

    protected function casts(): array
    {
        return [
            'dibuat_pada' => 'datetime',
        ];
    }

    /**
     * Lowongan yang menjadi topik percakapan.
     *
     * @return BelongsTo<JobVacancy, $this>
     */
    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'id_lowongan', 'id_lowongan');
    }

    /**
     * Pencari kerja dalam percakapan.
     *
     * @return BelongsTo<User, $this>
     */
    public function pencari(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pencari', 'id_pengguna');
    }

    /**
     * Penyedia pekerjaan dalam percakapan.
     *
     * @return BelongsTo<User, $this>
     */
    public function penyedia(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_penyedia', 'id_pengguna');
    }

    /**
     * Daftar pesan dalam percakapan diurutkan berdasarkan waktu kirim.
     *
     * @return HasMany<Pesan, $this>
     */
    public function pesan(): HasMany
    {
        return $this->hasMany(Pesan::class, 'id_percakapan', 'id_percakapan')
            ->orderBy('waktu_kirim')
            ->orderBy('id_pesan');
    }

    /**
     * Pesan terakhir dalam percakapan.
     *
     * @return HasOne<Pesan, $this>
     */
    public function pesanTerakhir(): HasOne
    {
        return $this->hasOne(Pesan::class, 'id_percakapan', 'id_percakapan')
            ->latestOfMany('id_pesan');
    }

    /**
     * Memastikan pengguna merupakan peserta percakapan ini.
     */
    public function melibatkanPengguna(User $user): bool
    {
        $userId = (int) $user->getKey();

        return (int) $this->id_pencari === $userId
            || (int) $this->id_penyedia === $userId;
    }

    /**
     * Mendapatkan lawan bicara berdasarkan pengguna yang sedang login.
     */
    public function lawanBicaraUntuk(User $user): ?User
    {
        if ((int) $this->id_pencari === (int) $user->getKey()) {
            return $this->penyedia;
        }

        return $this->pencari;
    }
}
