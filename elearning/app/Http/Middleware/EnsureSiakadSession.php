<?php

namespace App\Http\Middleware;

use App\Exceptions\SiakadUnauthenticatedException;
use App\Services\SiakadClient;
use App\Services\SiakadUserSynchronizer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSiakadSession
{
    /**
     * Pastikan token sesi SIAKAD masih valid pada setiap permintaan E-Learning,
     * lalu sinkronkan profil pengguna lokal dengan data terbaru dari SIAKAD.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->session()->get('siakad_token');

        if (! is_string($token) || $token === '') {
            throw new SiakadUnauthenticatedException('Sesi SIAKAD tidak ditemukan. Silakan masuk kembali melalui SIAKAD.');
        }

        $payload = app(SiakadClient::class)->me($token);
        $profile = $payload['data'] ?? null;

        if (! is_array($profile) || ! isset($profile['id_user'])) {
            throw new SiakadUnauthenticatedException('Profil pengguna SIAKAD tidak valid. Silakan login kembali melalui SIAKAD.');
        }

        $user = app(SiakadUserSynchronizer::class)->sync($profile);

        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('siakad_profile', $profile);
        $request->attributes->set('semester_aktif', $payload['semester_aktif'] ?? null);
        $request->session()->put('semester_aktif', $payload['semester_aktif'] ?? null);

        return $next($request);
    }
}
