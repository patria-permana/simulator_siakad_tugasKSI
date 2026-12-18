@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <h2 class="mb-1 text-xl font-semibold text-slate-900">Masuk ke SIAKAD</h2>
    <p class="mb-6 text-sm text-slate-500">Gunakan email atau username Anda.</p>

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
        @csrf
        <div>
            <label for="login" class="mb-1 block text-sm font-medium text-slate-700">Email / Username</label>
            <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus autocomplete="username"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-medium text-slate-700">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        </div>
        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
            Masuk
        </button>
    </form>

    <div class="mt-5 text-center text-sm">
        <a href="{{ route('password.request') }}" class="text-indigo-600 hover:underline">Lupa password?</a>
    </div>
    <p class="mt-4 text-center text-xs text-slate-400">
        Pegawai wajib verifikasi OTP 6 digit melalui email. Mahasiswa langsung masuk tanpa OTP.
    </p>
@endsection
