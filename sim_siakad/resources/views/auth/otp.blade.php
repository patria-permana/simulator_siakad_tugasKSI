@extends('layouts.guest')

@section('title', 'Verifikasi OTP')

@section('content')
    <h2 class="mb-1 text-xl font-semibold text-slate-900">Verifikasi OTP</h2>
    <p class="mb-6 text-sm text-slate-500">
        Masukkan kode OTP 6 digit yang dikirim ke <strong>{{ $email }}</strong>. Kode berlaku 5 menit.
    </p>

    <form method="POST" action="{{ route('otp.verify') }}" class="space-y-4">
        @csrf
        <div>
            <label for="kode" class="mb-1 block text-sm font-medium text-slate-700">Kode OTP</label>
            <input id="kode" name="kode" type="text" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" required autofocus
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-center font-mono text-2xl tracking-[0.5em] focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        </div>
        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
            Verifikasi
        </button>
    </form>

    <div class="mt-4 flex items-center justify-between text-sm">
        <form method="POST" action="{{ route('otp.resend') }}">
            @csrf
            <button type="submit" class="text-indigo-600 hover:underline">Kirim ulang OTP</button>
        </form>
        <a href="{{ route('login') }}" class="text-slate-500 hover:underline">Kembali ke login</a>
    </div>
@endsection
