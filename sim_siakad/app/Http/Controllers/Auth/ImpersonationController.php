<?php

namespace App\Http\Controllers\Auth;

use App\Enums\StatusAkun;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuditService;
use App\Services\UserSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ImpersonationController extends Controller
{
    public function __construct(
        private AuditService $audit,
        private UserSessionService $sessions,
    ) {}

    public function start(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('impersonate', $user);

        if ($request->session()->has('impersonator_id')) {
            return back()->withErrors(['impersonate' => 'Tidak dapat memulai impersonasi saat sedang impersonasi.']);
        }

        $impersonator = $request->user();
        $originalToken = (string) $request->session()->get('auth_session_token');

        $this->audit->log('impersonate_start', $user, [
            'username' => $user->username,
            'nim' => $user->mahasiswa?->nim,
        ], $impersonator);

        UserSession::query()
            ->where('session_token', $originalToken)
            ->update(['is_active' => false]);

        $request->session()->put('impersonator_id', $impersonator->id_user);
        $request->session()->put('impersonator_original_token', $originalToken);

        Auth::login($user);
        $request->session()->regenerate();
        $this->sessions->mulai($user, $request);

        return redirect()->route('dashboard')->with('status', 'Anda login sebagai '.($user->mahasiswa?->nama ?? $user->username).'.');
    }

    public function stop(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->get('impersonator_id');
        $originalToken = $request->session()->get('impersonator_original_token');

        if (! $impersonatorId || ! $originalToken) {
            return redirect()->route('dashboard');
        }

        $target = $request->user();
        $impersonator = User::find($impersonatorId);

        $this->audit->log('impersonate_stop', $target, [
            'username' => $target?->username,
        ], $impersonator);

        $currentToken = $request->session()->get('auth_session_token');
        if ($currentToken) {
            UserSession::query()->where('session_token', $currentToken)->update(['is_active' => false]);
        }

        $request->session()->forget(['impersonator_id', 'impersonator_original_token']);

        if (! $impersonator || $impersonator->status_akun !== StatusAkun::Aktif) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['login' => 'Akun admin tidak tersedia.']);
        }

        Auth::login($impersonator);
        $request->session()->regenerate();

        $sesiLama = UserSession::query()->where('session_token', $originalToken)->first();

        if ($sesiLama) {
            $sesiLama->update([
                'is_active' => true,
                'last_activity_at' => now(),
                'expires_at' => now()->addHours((int) config('siakad.session_absolute_hours')),
            ]);
            $request->session()->put('auth_session_token', $originalToken);
        } else {
            $this->sessions->mulai($impersonator, $request);
        }

        return redirect()->route('dashboard')->with('status', 'Kembali ke akun '.$impersonator->username.'.');
    }
}
