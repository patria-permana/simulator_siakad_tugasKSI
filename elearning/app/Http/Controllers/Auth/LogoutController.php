<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\SiakadApiException;
use App\Http\Controllers\Controller;
use App\Services\SiakadClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function __construct(private SiakadClient $client) {}

    public function logout(Request $request): RedirectResponse
    {
        $token = $request->session()->get('siakad_token');

        if (is_string($token) && $token !== '') {
            try {
                $this->client->logout($token);
            } catch (SiakadApiException) {
                // Sesi SIAKAD mungkin sudah berakhir; sesi lokal tetap ditutup.
            }
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar dari E-Learning.');
    }
}
