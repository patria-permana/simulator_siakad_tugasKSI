<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Login sebagai pengguna lokal E-Learning dengan token sesi SIAKAD.
     */
    protected function loginSebagai(User $user, string $token = 'token-siakad'): static
    {
        return $this->actingAs($user)->withSession(['siakad_token' => $token]);
    }
}
