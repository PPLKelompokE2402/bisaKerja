<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pesan extends Model
{
    use HasFactory;

    protected $table = 'pesan';

    protected $primaryKey = 'id_pesan';

    public const CREATED_AT = 'waktu_kirim';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_percakapan',
        'id_pengirim',
        'isi_pesan',
        'diedit_pada',
        'dihapus_semua',
        'dihapus_untuk_pencari',
        'dihapus_untuk_penyedia',
    ];

    protected function casts(): array
    {
        return [
            'waktu_kirim' => 'datetime',
            'diedit_pada' => 'datetime',
            'dihapus_semua' => 'boolean',
            'dihapus_untuk_pencari' => 'boolean',
            'dihapus_untuk_penyedia' => 'boolean',
        ];
    }

    /**
     * Percakapan tempat pesan ini berada.
     *
     * @return BelongsTo<Percakapan, $this>
     */
    public function percakapan(): BelongsTo
    {
        return $this->belongsTo(Percakapan::class, 'id_percakapan', 'id_percakapan');
    }

    /**
     * Pengguna pengirim pesan.
     *
     * @return BelongsTo<User, $this>
     */
    public function pengirim(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengirim', 'id_pengguna');
    }

    /**
     * Memeriksa apakah pesan ini masih terlihat oleh pengguna tertentu.
     */
    public function terlihatUntuk(User $user, Percakapan $percakapan): bool
    {
        if ((int) $user->getKey() === (int) $percakapan->id_pencari) {
            return ! $this->dihapus_untuk_pencari;
        }

        return ! $this->dihapus_untuk_penyedia;
    }
}
