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
    ];

    protected function casts(): array
    {
        return [
            'waktu_kirim' => 'datetime',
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
}
