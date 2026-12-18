<?php

namespace App\Services;

use App\Enums\TujuanOtp;
use App\Mail\OtpMail;
use App\Models\OtpVerification;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public function perluVerifikasi(User $user): bool
    {
        if ($user->last_otp_verified_at === null) {
            return true;
        }

        return $user->last_otp_verified_at->lt(now()->subDays((int) config('siakad.otp.reverify_days')));
    }

    public function kirim(User $user, TujuanOtp $tujuan): OtpVerification
    {
        $terakhir = OtpVerification::query()
            ->where('id_user', $user->id_user)
            ->where('tujuan', $tujuan)
            ->orderByDesc('id_otp')
            ->first();

        $cooldown = (int) config('siakad.otp.resend_cooldown_seconds');

        if ($terakhir && $terakhir->created_at && $terakhir->created_at->gt(now()->subSeconds($cooldown))) {
            throw ValidationException::withMessages([
                'kode' => 'Tunggu beberapa detik sebelum meminta kode OTP baru.',
            ]);
        }

        OtpVerification::query()
            ->where('id_user', $user->id_user)
            ->where('tujuan', $tujuan)
            ->where('is_used', false)
            ->update(['is_used' => true]);

        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = OtpVerification::create([
            'id_user' => $user->id_user,
            'kode_otp' => $kode,
            'tujuan' => $tujuan,
            'expires_at' => now()->addMinutes((int) config('siakad.otp.ttl_minutes')),
            'is_used' => false,
        ]);

        Mail::to($user->email)->send(new OtpMail($user, $kode, $tujuan));

        return $otp;
    }

    public function verifikasi(User $user, TujuanOtp $tujuan, string $kode): bool
    {
        $otp = OtpVerification::query()
            ->where('id_user', $user->id_user)
            ->where('tujuan', $tujuan)
            ->where('is_used', false)
            ->orderByDesc('id_otp')
            ->first();

        if (! $otp || $otp->expires_at->isPast()) {
            return false;
        }

        $attemptKey = 'otp_attempts:'.$otp->id_otp;
        $attempts = (int) Cache::get($attemptKey, 0);

        if ($attempts >= (int) config('siakad.otp.max_attempts')) {
            $otp->update(['is_used' => true]);

            return false;
        }

        if (! hash_equals($otp->kode_otp, $kode)) {
            Cache::put($attemptKey, $attempts + 1, now()->addMinutes((int) config('siakad.otp.ttl_minutes') + 1));

            return false;
        }

        $otp->update(['is_used' => true]);
        Cache::forget($attemptKey);

        return true;
    }
}
