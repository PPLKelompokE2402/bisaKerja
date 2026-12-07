<?php

namespace Database\Factories;

use App\Models\JobVacancy;
use App\Models\Lamaran;
use App\Models\Ulasan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Ulasan>
 */
class UlasanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_lamaran' => function (array $attributes): int {
                $providerId = is_numeric($attributes['id_pemberi_ulasan'] ?? null)
                    ? (int) $attributes['id_pemberi_ulasan']
                    : (int) User::factory()->employer()->create()->getKey();

                $workerId = is_numeric($attributes['id_penerima_ulasan'] ?? null)
                    ? (int) $attributes['id_penerima_ulasan']
                    : (int) User::factory()->create()->getKey();

                $vacancy = JobVacancy::factory()->create([
                    'id_penyedia' => $providerId,
                ]);

                $lamaran = Lamaran::factory()->create([
                    'id_lowongan' => $vacancy->getKey(),
                    'id_pencari' => $workerId,
                    'status_lamaran' => 'diterima',
                    'status_pekerjaan' => 'selesai',
                ]);

                return (int) $lamaran->getKey();
            },
            'id_pemberi_ulasan' => function (array $attributes): int {
                $lamaran = Lamaran::with('lowongan')->find($attributes['id_lamaran']);

                return (int) $lamaran->lowongan->id_penyedia;
            },
            'id_penerima_ulasan' => function (array $attributes): int {
                $lamaran = Lamaran::find($attributes['id_lamaran']);

                return (int) $lamaran->id_pencari;
            },
            'rating' => fake()->numberBetween(3, 5),
            'komentar' => fake()->sentence(12),
            'tanggal_ulasan' => now(),
        ];
    }
}

