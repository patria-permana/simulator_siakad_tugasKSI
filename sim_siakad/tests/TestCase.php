<?php

namespace Tests;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Login sebagai pengguna dengan sesi tunggal aktif yang valid.
     *
     * @param  array<string, mixed>  $atributSesi
     */
    protected function loginSebagai(User $user, array $atributSesi = []): static
    {
        $token = Str::random(100);

        UserSession::create(array_merge([
            'id_user' => $user->id_user,
            'session_token' => $token,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Pest Test',
            'last_activity_at' => now(),
            'expires_at' => now()->addHours(8),
            'is_active' => true,
        ], $atributSesi));

        return $this->actingAs($user)->withSession(['auth_session_token' => $token]);
    }
}
