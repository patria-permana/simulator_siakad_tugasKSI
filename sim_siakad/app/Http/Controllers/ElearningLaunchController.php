<?php

namespace App\Http\Controllers;

use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ElearningLaunchController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function launch(Request $request): RedirectResponse
    {
        $token = (string) $request->session()->get('auth_session_token', '');

        if ($token === '') {
            return redirect()->route('login')->withErrors([
                'login' => 'Sesi SIAKAD tidak ditemukan. Silakan login kembali.',
            ]);
        }

        $this->audit->log('elearning_launch', $request->user(), [], $request->user());

        $tujuan = rtrim((string) config('siakad.elearning_url'), '/')
            .'/sso?'.http_build_query(['token' => $token], '', '&', PHP_QUERY_RFC3986);

        return redirect()->away($tujuan);
    }
}
