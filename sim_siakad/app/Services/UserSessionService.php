<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UserSessionService
{
    public function mulai(User $user, Request $request): UserSession
    {
        return DB::transaction(function () use ($user, $request): UserSession {
            UserSession::query()
                ->where('id_user', $user->id_user)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $token = Str::random(100);

            $session = UserSession::create([
                'id_user' => $user->id_user,
                'session_token' => $token,
                'ip_address' => $request->ip(),
                'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
                'last_activity_at' => now(),
                'expires_at' => now()->addHours((int) config('siakad.session_absolute_hours')),
                'is_active' => true,
            ]);

            $request->session()->put('auth_session_token', $token);
            $user->update(['last_login_at' => now()]);

            return $session;
        });
    }

    public function putusSemua(User $user): void
    {
        UserSession::query()
            ->where('id_user', $user->id_user)
            ->where('is_active', true)
            ->update(['is_active' => false]);
    }

    public function nonaktifkan(UserSession $session): void
    {
        $session->update(['is_active' => false]);
    }
}
