<?php

namespace App\Http\Middleware;

use App\Enums\StatusAkun;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->status_akun === StatusAkun::Aktif) {
            return $next($request);
        }

        if ($user->status_akun === StatusAkun::Lulus) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('careerlink.index');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'login' => 'Akun Anda tidak aktif. Hubungi admin akademik.',
        ]);
    }
}
