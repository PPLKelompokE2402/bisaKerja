<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Lamaran extends Model
{
    use HasFactory;

    protected $table = 'lamaran';

    protected $primaryKey = 'id_lamaran';

    public const STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
    ];

    public const WORK_STATUS_LABELS = [
        'belum_mulai' => 'Belum Dimulai',
        'berlangsung' => 'Sedang Dikerjakan',
        'selesai' => 'Selesai',
        'dibatalkan' => 'Dibatalkan',
    ];

    public const WORK_STATUS_TRANSITIONS = [
        'belum_mulai' => 'berlangsung',
        'berlangsung' => 'selesai',
    ];

    public const CREATED_AT = 'tanggal_lamaran';

    public const UPDATED_AT = 'diperbarui_pada';

    protected $fillable = [
        'id_lowongan',
        'id_pencari',
        'pesan_lamaran',
        'status_lamaran',
        'status_pekerjaan',
        'tanggal_mulai',
        'tanggal_selesai',
        'catatan_penyelesaian',
    ];

    /**
     * Get the vacancy for this application.
     *
     * @return BelongsTo<JobVacancy, $this>
     */
    public function lowongan(): BelongsTo
    {
        return $this->belongsTo(JobVacancy::class, 'id_lowongan', 'id_lowongan');
    }

    /**
     * Get the job seeker who applied.
     *
     * @return BelongsTo<User, $this>
     */
    public function pencari(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pencari', 'id_pengguna');
    }

    /**
     * Get the review written for this job application.
     *
     * @return HasOne<Ulasan, $this>
     */
    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'id_lamaran', 'id_lamaran');
    }

    /**
     * Determine whether this application is accepted and completed so it can be reviewed.
     */
    public function isEligibleForReview(): bool
    {
        return $this->status_lamaran === 'diterima'
            && $this->status_pekerjaan === 'selesai';
    }

    public function scopeForProvider(Builder $query, User $provider): Builder
    {
        return $query->whereHas('lowongan', fn (Builder $vacancies) => $vacancies->where('id_penyedia', $provider->getKey()));
    }

    /**
     * Scope accepted and completed applications belonging to a provider.
     */
    public function scopeEligibleForReviewByProvider(Builder $query, User $provider): Builder
    {
        return $query->forProvider($provider)
            ->where('status_lamaran', 'diterima')
            ->where('status_pekerjaan', 'selesai');
    }

    protected function casts(): array
    {
        return [
            'tanggal_lamaran' => 'datetime',
            'tanggal_mulai' => 'datetime',
            'tanggal_selesai' => 'datetime',
        ];
    }
}
