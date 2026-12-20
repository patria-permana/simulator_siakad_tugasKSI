<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'siakad_user_id' => fake()->unique()->numberBetween(100000, 999999),
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'nama' => fake()->name(),
            'roles' => ['mahasiswa'],
            'nim' => fake()->unique()->numerify('2#######'),
            'nidn' => null,
            'prodi_nama' => 'Teknologi Informasi',
            'status_akun' => 'aktif',
            'last_synced_at' => now(),
        ];
    }

    public function dosen(): static
    {
        return $this->state(fn (array $attributes): array => [
            'roles' => ['dosen'],
            'nim' => null,
            'nidn' => fake()->unique()->numerify('10##'),
            'nama' => 'Dr. '.fake()->name().', M.Kom',
        ]);
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'roles' => ['admin_akademik'],
            'nim' => null,
            'nidn' => null,
            'nama' => 'Admin '.fake()->name(),
        ]);
    }
}
