<?php

namespace App\Http\Middleware;

use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSingleSession
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $token = $request->session()->get('auth_session_token');

        $session = $token
            ? UserSession::query()
                ->where('session_token', $token)
                ->where('id_user', $user->id_user)
                ->first()
            : null;

        if (! $session || ! $session->is_active || $session->expires_at->isPast()) {
            if ($session && $session->is_active) {
                $session->update(['is_active' => false]);
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => 'Sesi Anda telah berakhir atau akun Anda sedang aktif di perangkat lain.',
            ]);
        }

        return $next($request);
    }
}
