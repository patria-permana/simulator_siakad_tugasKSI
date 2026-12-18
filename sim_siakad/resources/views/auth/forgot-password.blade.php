@extends('layouts.guest')

@section('title', 'Lupa Password')

@section('content')
    <h2 class="mb-1 text-xl font-semibold text-slate-900">Lupa Password</h2>
    <p class="mb-6 text-sm text-slate-500">
        Masukkan email terdaftar. Kami akan mengirim tautan untuk mengatur ulang password. Anda juga dapat meminta admin akademik mereset password.
    </p>

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        </div>
        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
            Kirim Tautan Reset
        </button>
    </form>

    <div class="mt-5 text-center text-sm">
        <a href="{{ route('login') }}" class="text-indigo-600 hover:underline">Kembali ke login</a>
    </div>
@endsection
