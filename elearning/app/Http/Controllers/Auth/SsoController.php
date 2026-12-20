<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\SiakadApiException;
use App\Http\Controllers\Controller;
use App\Services\SiakadClient;
use App\Services\SiakadUserSynchronizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SsoController extends Controller
{
    public function __construct(
        private SiakadClient $client,
        private SiakadUserSynchronizer $synchronizer,
    ) {}

    /**
     * Terima token sesi SIAKAD dari halaman peluncuran SIAKAD, validasi ke
     * API /api/auth/me, lalu buka sesi E-Learning atas nama pengguna tersebut.
     */
    public function consume(Request $request): RedirectResponse
    {
        $token = $request->query('token');

        if (! is_string($token) || trim($token) === '') {
            return redirect()->route('login')->withErrors([
                'siakad' => 'Token sesi SIAKAD tidak ditemukan. Silakan masuk melalui SIAKAD.',
            ]);
        }

        try {
            $payload = $this->client->me($token);
        } catch (SiakadApiException $exception) {
            return redirect()->route('login')->withErrors([
                'siakad' => $exception->getMessage(),
            ]);
        }

        $profile = $payload['data'] ?? null;

        if (! is_array($profile) || ! isset($profile['id_user'])) {
            return redirect()->route('login')->withErrors([
                'siakad' => 'Profil pengguna SIAKAD tidak lengkap. Silakan login kembali melalui SIAKAD.',
            ]);
        }

        $user = $this->synchronizer->sync($profile);

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('siakad_token', $token);
        $request->session()->put('semester_aktif', $payload['semester_aktif'] ?? null);

        return redirect()->route('dashboard')->with(
            'status',
            'Berhasil masuk melalui SIAKAD sebagai '.$user->namaTampilan().'.',
        );
    }
}
