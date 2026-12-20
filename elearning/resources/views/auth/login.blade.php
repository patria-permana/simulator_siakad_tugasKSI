@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
    <h2 class="text-lg font-semibold text-slate-900">Masuk melalui SIAKAD</h2>
    <p class="mt-2 text-sm text-slate-600">
        E-Learning tidak memiliki login terpisah. Silakan masuk ke SIAKAD terlebih dahulu,
        lalu buka menu <strong>E-Learning</strong> dari sidebar SIAKAD. Sesi Anda akan diteruskan
        secara aman ke portal ini.
    </p>
    <div class="mt-5 space-y-3">
        <a href="{{ config('elearning.siakad_url') }}/login"
           class="block w-full rounded-lg bg-indigo-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-indigo-700">
            Buka Halaman Login SIAKAD
        </a>
        <p class="text-center text-xs text-slate-500">
            Jika Anda sudah masuk ke SIAKAD, gunakan tautan E-Learning di sidebar SIAKAD.
        </p>
    </div>
@endsection
