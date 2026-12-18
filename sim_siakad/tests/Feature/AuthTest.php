<?php

use App\Mail\OtpMail;
use App\Mail\ResetPasswordMail;
use App\Models\AuditLog;
use App\Models\OtpVerification;
use App\Models\PasswordReset;
use App\Models\User;
use App\Models\UserSession;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

test('tamu diarahkan ke halaman login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk()->assertSee('Masuk');
});

test('mahasiswa dapat login tanpa OTP dan sesi tercatat', function () {
    $mahasiswa = buatMahasiswa();

    $response = $this->post(route('login.attempt'), [
        'login' => $mahasiswa->user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($mahasiswa->user);
    expect(UserSession::where('id_user', $mahasiswa->user->id_user)->where('is_active', true)->count())->toBe(1);
    expect($mahasiswa->user->fresh()->last_login_at)->not->toBeNull();
    expect(OtpVerification::count())->toBe(0);
    expect(AuditLog::where('aksi', 'login_sukses')->count())->toBe(1);
});

test('pegawai wajib verifikasi OTP 6 digit yang dikirim ke email', function () {
    Mail::fake();
    $user = User::factory()->unverifiedOtp()->create();
    beriRole($user, 'dosen');

    $response = $this->post(route('login.attempt'), [
        'login' => $user->username,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('otp.show'));
    $this->assertGuest();

    $otp = OtpVerification::where('id_user', $user->id_user)->first();
    expect($otp)->not->toBeNull();
    expect(strlen($otp->kode_otp))->toBe(6);

    Mail::assertSent(OtpMail::class, fn (OtpMail $mail) => $mail->hasTo($user->email) && $mail->kode === $otp->kode_otp);

    $this->get(route('otp.show'))->assertOk();

    $this->post(route('otp.verify'), ['kode' => $otp->kode_otp])
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_otp_verified_at)->not->toBeNull();
    expect($otp->fresh()->is_used)->toBeTrue();
});

test('pegawai yang sudah verifikasi OTP dalam 30 hari tidak perlu OTP lagi', function () {
    $user = User::factory()->create(['last_otp_verified_at' => now()->subDays(10)]);
    beriRole($user, 'admin_akademik');

    $this->post(route('login.attempt'), [
        'login' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('pegawai dengan verifikasi OTP lebih dari 30 hari wajib OTP ulang', function () {
    $user = User::factory()->otpKedaluwarsa()->create();
    beriRole($user, 'dosen');

    $this->post(route('login.attempt'), [
        'login' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('otp.show'));

    $this->assertGuest();
});

test('kode OTP salah ditolak', function () {
    Mail::fake();
    $user = User::factory()->unverifiedOtp()->create();
    beriRole($user, 'dosen');

    $this->post(route('login.attempt'), [
        'login' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('otp.show'));

    $otp = OtpVerification::where('id_user', $user->id_user)->first();
    $salah = $otp->kode_otp === '000000' ? '111111' : '000000';

    $this->from(route('otp.show'))
        ->post(route('otp.verify'), ['kode' => $salah])
        ->assertRedirect(route('otp.show'))
        ->assertSessionHasErrors('kode');

    $this->assertGuest();
});

test('akun lulus diarahkan ke CareerLink dan login ditolak dicatat di audit', function () {
    $mahasiswa = buatMahasiswa(prodi: null, user: User::factory()->lulus()->create());

    $response = $this->post(route('login.attempt'), [
        'login' => $mahasiswa->user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('careerlink.index'));
    $this->assertGuest();
    expect(AuditLog::where('aksi', 'login_ditolak_lulus')->where('id_user', $mahasiswa->user->id_user)->exists())->toBeTrue();
    $this->get(route('careerlink.index'))->assertOk();
});

test('akun nonaktif tidak dapat login', function () {
    $mahasiswa = buatMahasiswa(prodi: null, user: User::factory()->nonaktif()->create());

    $this->from(route('login'))
        ->post(route('login.attempt'), [
            'login' => $mahasiswa->user->email,
            'password' => 'password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('password salah ditolak', function () {
    $mahasiswa = buatMahasiswa();

    $this->from(route('login'))
        ->post(route('login.attempt'), [
            'login' => $mahasiswa->user->email,
            'password' => 'salah-password',
        ])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('reset password melalui email mengubah password dan memutus sesi', function () {
    Mail::fake();
    $mahasiswa = buatMahasiswa();
    $user = $mahasiswa->user;
    UserSession::create([
        'id_user' => $user->id_user,
        'session_token' => 'token-lama',
        'last_activity_at' => now(),
        'expires_at' => now()->addHour(),
        'is_active' => true,
    ]);

    $this->post(route('password.email'), ['email' => $user->email])
        ->assertSessionHas('status');

    $reset = PasswordReset::where('id_user', $user->id_user)->whereNull('used_at')->first();
    expect($reset)->not->toBeNull();

    $url = null;
    Mail::assertSent(ResetPasswordMail::class, function (ResetPasswordMail $mail) use (&$url, $user): bool {
        $url = $mail->url;

        return $mail->hasTo($user->email);
    });

    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    $token = basename((string) parse_url($url, PHP_URL_PATH));

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $user->email,
        'password' => 'passwordbaru123',
        'password_confirmation' => 'passwordbaru123',
    ])->assertRedirect(route('login'));

    expect(Hash::check('passwordbaru123', $user->fresh()->password_hash))->toBeTrue();
    expect($reset->fresh()->used_at)->not->toBeNull();
    expect(UserSession::where('id_user', $user->id_user)->where('is_active', true)->count())->toBe(0);
});

test('reset password dengan token tidak valid ditolak', function () {
    $mahasiswa = buatMahasiswa();

    $this->from(route('password.reset', ['token' => 'palsu']))
        ->post(route('password.update'), [
            'token' => 'palsu',
            'email' => $mahasiswa->user->email,
            'password' => 'passwordbaru123',
            'password_confirmation' => 'passwordbaru123',
        ])
        ->assertSessionHasErrors('email');

    expect(Hash::check('password', $mahasiswa->user->fresh()->password_hash))->toBeTrue();
});

test('login baru memutus sesi lama (single active session)', function () {
    $mahasiswa = buatMahasiswa();

    $this->post(route('login.attempt'), [
        'login' => $mahasiswa->user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    $sesiPertama = UserSession::where('id_user', $mahasiswa->user->id_user)->where('is_active', true)->first();
    expect($sesiPertama)->not->toBeNull();
    $tokenPertama = $sesiPertama->session_token;

    $this->post(route('logout'))->assertRedirect(route('login'));

    $this->post(route('login.attempt'), [
        'login' => $mahasiswa->user->email,
        'password' => 'password',
    ])->assertRedirect(route('dashboard'));

    expect(UserSession::where('id_user', $mahasiswa->user->id_user)->where('is_active', true)->count())->toBe(1);

    // Mensimulasikan perangkat lama memakai token yang sudah tidak aktif.
    $sesiKedua = UserSession::where('session_token', '!=', $tokenPertama)
        ->where('id_user', $mahasiswa->user->id_user)
        ->first();
    $sesiKedua->update(['is_active' => false]);

    $this->actingAs($mahasiswa->user)
        ->withSession(['auth_session_token' => $tokenPertama])
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login');
});

test('sesi idle lebih dari dua menit berakhir otomatis', function () {
    $mahasiswa = buatMahasiswa();

    $this->loginSebagai($mahasiswa->user, ['last_activity_at' => now()->subSeconds(180)])
        ->get(route('dashboard'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

test('aktivitas dalam batas idle memperbarui last_activity_at', function () {
    $mahasiswa = buatMahasiswa();

    $this->loginSebagai($mahasiswa->user, ['last_activity_at' => now()->subSeconds(60)])
        ->get(route('dashboard'))
        ->assertOk();

    $sesi = UserSession::where('id_user', $mahasiswa->user->id_user)->first();
    expect($sesi->last_activity_at->gt(now()->subSeconds(5)))->toBeTrue();
});

test('sesi yang melewati batas absolut berakhir', function () {
    $mahasiswa = buatMahasiswa();

    $this->loginSebagai($mahasiswa->user, ['expires_at' => now()->subMinute()])
        ->get(route('dashboard'))
        ->assertRedirect(route('login'));
});

test('mahasiswa dapat logout dan sesi dinonaktifkan', function () {
    $mahasiswa = buatMahasiswa();

    $this->loginSebagai($mahasiswa->user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
    expect(UserSession::where('id_user', $mahasiswa->user->id_user)->where('is_active', true)->count())->toBe(0);
});
