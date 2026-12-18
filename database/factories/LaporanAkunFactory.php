<?php

namespace Database\Factories;

use App\Models\JobVacancy;
use App\Models\LaporanAkun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LaporanAkun>
 */
class LaporanAkunFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_pelapor' => User::factory(),
            'id_akun_dilaporkan' => User::factory()->employer(),
            'id_lowongan' => null,
            'alasan' => fake()->sentence(6),
            'deskripsi' => fake()->optional()->paragraph(),
            'status_laporan' => 'menunggu',
        ];
    }

    public function forVacancy(JobVacancy $vacancy, User $reporter): static
    {
        return $this->state(fn (array $attributes): array => [
            'id_pelapor' => $reporter->getKey(),
            'id_akun_dilaporkan' => $vacancy->id_penyedia,
            'id_lowongan' => $vacancy->getKey(),
        ]);
    }
}
