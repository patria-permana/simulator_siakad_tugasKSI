<?php

namespace App\Http\Middleware;

use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnforceSessionTimeout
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

        if (! $session) {
            return $next($request);
        }

        $batasIdle = (int) config('siakad.session_idle_seconds');

        if ($session->last_activity_at->lt(now()->subSeconds($batasIdle)) || $session->expires_at->isPast()) {
            $session->update(['is_active' => false]);

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => 'Sesi berakhir karena tidak ada aktivitas. Silakan login kembali.',
            ]);
        }

        $session->update(['last_activity_at' => now()]);

        return $next($request);
    }
}
