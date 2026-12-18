@extends('layouts.guest')

@section('title', 'CareerLink')

@section('content')
    <div class="text-center">
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-indigo-100 text-2xl">🎓</div>
        <h2 class="mb-2 text-xl font-semibold text-slate-900">Selamat, Anda Telah Lulus!</h2>
        <p class="mb-6 text-sm text-slate-600">
            Akun SIAKAD Anda berstatus <strong>lulus</strong>. Silakan lanjutkan ke portal karier CareerLink untuk layanan alumni dan lowongan kerja.
        </p>
        <a href="{{ $url }}" target="_blank" rel="noopener"
           class="inline-flex w-full items-center justify-center rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
            Buka CareerLink
        </a>
        <p class="mt-4 break-all text-xs text-slate-400">{{ $url }}</p>
        <div class="mt-6">
            <a href="{{ route('login') }}" class="text-sm text-indigo-600 hover:underline">Kembali ke halaman login</a>
        </div>
    </div>
@endsection
