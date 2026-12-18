<?php

namespace App\Http\Controllers\Auth;

use App\Enums\StatusAkun;
use App\Enums\TujuanOtp;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\UserSession;
use App\Services\AuditService;
use App\Services\OtpService;
use App\Services\UserSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private OtpService $otp,
        private UserSessionService $sessions,
        private AuditService $audit,
    ) {}

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string'],
        ]);

        $login = trim($credentials['login']);
        $user = User::query()->where('email', $login)->orWhere('username', $login)->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password_hash)) {
            $this->audit->log('login_gagal', $user, ['login' => $login], $user);

            throw ValidationException::withMessages([
                'login' => 'Email/username atau password salah.',
            ]);
        }

        if ($user->status_akun === StatusAkun::Lulus) {
            $this->audit->log('login_ditolak_lulus', $user, ['login' => $login], $user);

            return redirect()->route('careerlink.index');
        }

        if ($user->status_akun !== StatusAkun::Aktif) {
            $this->audit->log('login_ditolak_nonaktif', $user, [
                'login' => $login,
                'status_akun' => $user->status_akun->value,
            ], $user);

            throw ValidationException::withMessages([
                'login' => 'Akun Anda berstatus '.$user->status_akun->value.'. Hubungi admin akademik.',
            ]);
        }

        $perluOtp = $user->isPegawai() || $user->hasAnyRole([
            'super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'dosen', 'pimpinan',
        ]);

        if (! $perluOtp || ! $this->otp->perluVerifikasi($user)) {
            return $this->selesaikanLogin($user, $request);
        }

        $this->otp->kirim($user, TujuanOtp::LoginPegawai);
        $request->session()->put('otp_user_id', $user->id_user);
        $request->session()->put('otp_tujuan', TujuanOtp::LoginPegawai->value);

        $this->audit->log('otp_dikirim', $user, ['tujuan' => TujuanOtp::LoginPegawai->value], $user);

        return redirect()->route('otp.show')->with('status', 'Kode OTP 6 digit telah dikirim ke email Anda.');
    }

    public function showOtpForm(Request $request): View|RedirectResponse
    {
        $user = $this->penggunaOtp($request);

        if (! $user) {
            return redirect()->route('login')->withErrors(['login' => 'Silakan login terlebih dahulu.']);
        }

        return view('auth.otp', [
            'email' => $user->email,
        ]);
    }

    public function verifyOtp(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'digits:6'],
        ]);

        $user = $this->penggunaOtp($request);

        if (! $user) {
            return redirect()->route('login')->withErrors(['login' => 'Sesi verifikasi OTP tidak ditemukan.']);
        }

        $tujuan = TujuanOtp::tryFrom((string) $request->session()->get('otp_tujuan', TujuanOtp::LoginPegawai->value))
            ?? TujuanOtp::LoginPegawai;

        if (! $this->otp->verifikasi($user, $tujuan, $data['kode'])) {
            $this->audit->log('otp_gagal', $user, ['tujuan' => $tujuan->value], $user);

            throw ValidationException::withMessages([
                'kode' => 'Kode OTP salah atau sudah kedaluwarsa.',
            ]);
        }

        $user->update(['last_otp_verified_at' => now()]);
        $request->session()->forget(['otp_user_id', 'otp_tujuan']);
        $this->audit->log('otp_terverifikasi', $user, ['tujuan' => $tujuan->value], $user);

        return $this->selesaikanLogin($user, $request);
    }

    public function resendOtp(Request $request): RedirectResponse
    {
        $user = $this->penggunaOtp($request);

        if (! $user) {
            return redirect()->route('login')->withErrors(['login' => 'Sesi verifikasi OTP tidak ditemukan.']);
        }

        $tujuan = TujuanOtp::tryFrom((string) $request->session()->get('otp_tujuan', TujuanOtp::LoginPegawai->value))
            ?? TujuanOtp::LoginPegawai;

        $this->otp->kirim($user, $tujuan);
        $this->audit->log('otp_dikirim', $user, ['tujuan' => $tujuan->value, 'kirim_ulang' => true], $user);

        return back()->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        $token = $request->session()->get('auth_session_token');

        if ($token) {
            UserSession::query()->where('session_token', $token)->update(['is_active' => false]);
        }

        if ($user) {
            $this->audit->log('logout', $user, [], $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda telah keluar.');
    }

    private function penggunaOtp(Request $request): ?User
    {
        $id = $request->session()->get('otp_user_id');

        return $id ? User::find($id) : null;
    }

    private function selesaikanLogin(User $user, Request $request): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $this->sessions->mulai($user, $request);
        $this->audit->log('login_sukses', $user, ['username' => $user->username], $user);

        return redirect()->intended(route('dashboard'));
    }
}
