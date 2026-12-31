<?php

namespace App\Models;

use Database\Factories\UlasanFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ulasan extends Model
{
    /** @use HasFactory<UlasanFactory> */
    use HasFactory;

    protected $table = 'ulasan';

    protected $primaryKey = 'id_ulasan';

    public const CREATED_AT = 'tanggal_ulasan';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_lamaran',
        'id_pemberi_ulasan',
        'id_penerima_ulasan',
        'rating',
        'komentar',
    ];

    /**
     * Get the casts for the model attributes.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'tanggal_ulasan' => 'datetime',
        ];
    }

    /**
     * Get the job application associated with this review.
     *
     * @return BelongsTo<Lamaran, $this>
     */
    public function lamaran(): BelongsTo
    {
        return $this->belongsTo(Lamaran::class, 'id_lamaran', 'id_lamaran');
    }

    /**
     * Get the provider who wrote the review.
     *
     * @return BelongsTo<User, $this>
     */
    public function pemberiUlasan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pemberi_ulasan', 'id_pengguna');
    }

    /**
     * Get the worker who received the review.
     *
     * @return BelongsTo<User, $this>
     */
    public function penerimaUlasan(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_penerima_ulasan', 'id_pengguna');
    }

    /**
     * Scope reviews created by a specific provider.
     */
    public function scopeOwnedByProvider(Builder $query, User $provider): Builder
    {
        return $query->where('id_pemberi_ulasan', $provider->getKey());
    }

    /**
     * Scope reviews received by a specific worker.
     */
    public function scopeReceivedByWorker(Builder $query, User $worker): Builder
    {
        return $query->where('id_penerima_ulasan', $worker->getKey());
    }
}
