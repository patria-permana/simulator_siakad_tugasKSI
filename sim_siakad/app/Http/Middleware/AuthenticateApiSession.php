<?php

namespace App\Http\Middleware;

use App\Enums\StatusAkun;
use App\Models\UserSession;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiSession
{
    /**
     * Validasi token sesi SIAKAD yang dikirim sebagai Bearer token oleh E-Learning.
     *
     * Aturan yang sama dengan sesi web tetap berlaku: sesi harus aktif, belum
     * kedaluwarsa, tidak melewati batas idle, dan akun berstatus aktif. Aktivitas
     * API memperpanjang last_activity_at sehingga sesi SIAKAD tetap hidup.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! is_string($token) || $token === '') {
            return response()->json([
                'message' => 'Token sesi SIAKAD tidak ditemukan.',
            ], 401);
        }

        $session = UserSession::query()
            ->with('user')
            ->where('session_token', $token)
            ->first();

        if (! $session) {
            return response()->json([
                'message' => 'Token sesi SIAKAD tidak valid.',
            ], 401);
        }

        $user = $session->user;
        $batasIdle = (int) config('siakad.session_idle_seconds');

        $tidakValid = ! $session->is_active
            || $session->expires_at->isPast()
            || $session->last_activity_at->lt(now()->subSeconds($batasIdle))
            || ! $user
            || $user->status_akun !== StatusAkun::Aktif;

        if ($tidakValid) {
            if ($session->is_active) {
                $session->update(['is_active' => false]);
            }

            return response()->json([
                'message' => 'Sesi SIAKAD telah berakhir atau tidak valid. Silakan login kembali melalui SIAKAD.',
            ], 401);
        }

        $session->update(['last_activity_at' => now()]);

        $user->load(['activeRoles.role', 'mahasiswa.prodi', 'mahasiswa.kelas', 'dosen.prodi']);

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('siakad_session', $session);

        return $next($request);
    }
}
