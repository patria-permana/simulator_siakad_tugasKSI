<?php

namespace Database\Factories;

use App\Enums\StatusAkun;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'username' => fake()->unique()->numerify('user######'),
            'email' => fake()->unique()->safeEmail(),
            'password_hash' => static::$password ??= 'password',
            'status_akun' => StatusAkun::Aktif,
            'last_otp_verified_at' => now(),
            'last_login_at' => null,
        ];
    }

    public function unverifiedOtp(): static
    {
        return $this->state(fn (array $attributes): array => [
            'last_otp_verified_at' => null,
        ]);
    }

    public function otpKedaluwarsa(): static
    {
        return $this->state(fn (array $attributes): array => [
            'last_otp_verified_at' => now()->subDays((int) config('siakad.otp.reverify_days') + 1),
        ]);
    }

    public function lulus(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status_akun' => StatusAkun::Lulus,
        ]);
    }

    public function nonaktif(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status_akun' => StatusAkun::Nonaktif,
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status_akun' => StatusAkun::Suspended,
        ]);
    }
}
