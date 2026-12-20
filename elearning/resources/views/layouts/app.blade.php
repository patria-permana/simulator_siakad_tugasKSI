<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'E-Learning') - E-Learning</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
@php
    $currentUser = auth()->user();
    $roleNames = $currentUser?->roleNames() ?? [];
@endphp
<div class="flex min-h-screen">
    <aside class="hidden w-64 shrink-0 flex-col bg-slate-900 text-slate-200 lg:flex">
        <div class="border-b border-slate-800 px-5 py-4">
            <a href="{{ route('dashboard') }}" class="block text-lg font-bold tracking-wide text-white">E-LEARNING</a>
            <p class="text-xs text-slate-400">Portal Pembelajaran Kampus</p>
        </div>
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
            <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white' : '' }}">Dashboard</a>
            <a href="{{ route('courses.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('courses.*') ? 'bg-slate-800 text-white' : '' }}">Mata Kuliah</a>
            <p class="px-3 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Portal Akademik</p>
            <a href="{{ config('elearning.siakad_url') }}/dashboard" class="block rounded-lg px-3 py-2 text-sky-300 hover:bg-slate-800 hover:text-white">Kembali ke SIAKAD</a>
        </nav>
        <div class="border-t border-slate-800 px-5 py-4 text-xs text-slate-400">
            {{ $currentUser?->namaTampilan() }}
            <p class="mt-0.5 text-slate-500">{{ $currentUser?->labelPeran() }}</p>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-3 lg:px-8">
            <div>
                <h1 class="text-lg font-semibold text-slate-900">@yield('title', 'E-Learning')</h1>
                <p class="text-xs text-slate-500">
                    @if($currentUser)
                        {{ $currentUser->username }} &middot; {{ $currentUser->labelPeran() }}
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Keluar</button>
                </form>
            </div>
        </header>

        <main class="flex-1 px-4 py-6 lg:px-8">
            @if(session('status'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <ul class="list-disc space-y-1 pl-5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
