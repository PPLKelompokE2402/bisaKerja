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
                $provider = isset($attributes['id_pemberi_ulasan'])
                    ? User::find($attributes['id_pemberi_ulasan'])
                    : User::factory()->employer()->create();

                $worker = isset($attributes['id_penerima_ulasan'])
                    ? User::find($attributes['id_penerima_ulasan'])
                    : User::factory()->create();

                $vacancy = JobVacancy::factory()->create([
                    'id_penyedia' => $provider?->getKey() ?? User::factory()->employer()->create()->getKey(),
                ]);

                $lamaran = Lamaran::factory()->create([
                    'id_lowongan' => $vacancy->getKey(),
                    'id_pencari' => $worker?->getKey() ?? User::factory()->create()->getKey(),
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
