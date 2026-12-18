<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordMail;
use App\Models\PasswordReset;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ]);

        $user = User::query()->where('email', $data['email'])->first();

        if ($user) {
            PasswordReset::query()
                ->where('id_user', $user->id_user)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            $tokenPlain = Str::random(64);

            PasswordReset::create([
                'id_user' => $user->id_user,
                'token' => hash('sha256', $tokenPlain),
                'expires_at' => now()->addMinutes((int) config('siakad.password_reset.expire_minutes')),
            ]);

            $url = route('password.reset', ['token' => $tokenPlain, 'email' => $user->email]);
            Mail::to($user->email)->send(new ResetPasswordMail($user, $url));

            $this->audit->log('password_reset_diminta', $user, ['email' => $user->email], $user);
        }

        return back()->with('status', 'Jika email terdaftar, tautan reset password telah dikirim ke email tersebut.');
    }
}
