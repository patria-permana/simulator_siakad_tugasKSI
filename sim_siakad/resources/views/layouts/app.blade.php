<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIAKAD') - SIAKAD</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-800 antialiased">
@php
    $currentUser = auth()->user();
    $roleNames = $currentUser?->roleNames() ?? [];
    $isImpersonating = session()->has('impersonator_id');
@endphp
<div class="flex min-h-screen">
    <aside class="hidden w-64 shrink-0 flex-col bg-slate-900 text-slate-200 lg:flex">
        <div class="border-b border-slate-800 px-5 py-4">
            <a href="{{ route('dashboard') }}" class="block text-lg font-bold tracking-wide text-white">SIAKAD</a>
            <p class="text-xs text-slate-400">Sistem Informasi Akademik</p>
        </div>
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4 text-sm">
            <a href="{{ route('dashboard') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('dashboard') ? 'bg-slate-800 text-white' : '' }}">Dashboard</a>

            @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'dosen', 'mahasiswa']))
                <p class="px-3 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Akademik</p>
                <a href="{{ route('akademik.kalender.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('akademik.kalender.*') ? 'bg-slate-800 text-white' : '' }}">Kalender Akademik</a>
                <a href="{{ route('akademik.jadwal.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('akademik.jadwal.*') ? 'bg-slate-800 text-white' : '' }}">Jadwal Kuliah</a>
                <a href="{{ route('akademik.krs.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('akademik.krs.*') ? 'bg-slate-800 text-white' : '' }}">KRS</a>
                <a href="{{ route('presensi.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('presensi.*') ? 'bg-slate-800 text-white' : '' }}">Presensi</a>
                @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik', 'dosen']))
                    <a href="{{ route('nilai.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('nilai.*') ? 'bg-slate-800 text-white' : '' }}">Nilai</a>
                @endif
                <a href="{{ route('akademik.khs.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('akademik.khs.*') ? 'bg-slate-800 text-white' : '' }}">KHS</a>
                <a href="{{ route('akademik.tagihan.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('akademik.tagihan.*') ? 'bg-slate-800 text-white' : '' }}">Tagihan</a>
                @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan']))
                    <a href="{{ route('akademik.cpl.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('akademik.cpl.*') ? 'bg-slate-800 text-white' : '' }}">CPL Prodi</a>
                @endif
                <a href="{{ route('edlink.materi.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('edlink.materi.*') ? 'bg-slate-800 text-white' : '' }}">Materi EdLink</a>
                <a href="{{ route('edlink.tugas.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('edlink.tugas.*') ? 'bg-slate-800 text-white' : '' }}">Tugas EdLink</a>
                <a href="{{ route('cbt.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('cbt.*') ? 'bg-slate-800 text-white' : '' }}">Ujian CBT</a>
                <a href="{{ route('elearning.launch') }}" class="block rounded-lg px-3 py-2 text-sky-300 hover:bg-slate-800 hover:text-white">E-Learning</a>
                <a href="{{ route('pengumuman.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('pengumuman.*') ? 'bg-slate-800 text-white' : '' }}">Pengumuman</a>
            @endif

            @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'pimpinan', 'dosen']))
                <p class="px-3 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Master Data</p>
                @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'pimpinan', 'dosen']))
                    <a href="{{ route('master.prodi.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('master.prodi.*') ? 'bg-slate-800 text-white' : '' }}">Program Studi</a>
                @endif
                @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi']))
                    <a href="{{ route('master.kelas.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('master.kelas.*') ? 'bg-slate-800 text-white' : '' }}">Kelas</a>
                    <a href="{{ route('master.mata-kuliah.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('master.mata-kuliah.*') ? 'bg-slate-800 text-white' : '' }}">Mata Kuliah</a>
                @endif
                @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'pimpinan']))
                    <a href="{{ route('master.dosen.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('master.dosen.*') ? 'bg-slate-800 text-white' : '' }}">Dosen</a>
                @endif
                @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'dosen', 'pimpinan']))
                    <a href="{{ route('master.mahasiswa.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('master.mahasiswa.*') ? 'bg-slate-800 text-white' : '' }}">Mahasiswa</a>
                @endif
                @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi', 'kaprodi', 'ketua_jurusan', 'pimpinan', 'dosen']))
                    <a href="{{ route('master.ruangan.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('master.ruangan.*') ? 'bg-slate-800 text-white' : '' }}">Ruangan</a>
                    <a href="{{ route('master.semester.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('master.semester.*') ? 'bg-slate-800 text-white' : '' }}">Semester</a>
                @endif
            @endif

            @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan']))
                <p class="px-3 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Pimpinan</p>
                <a href="{{ route('pimpinan.statistik') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('pimpinan.statistik') ? 'bg-slate-800 text-white' : '' }}">Statistik Kampus</a>
            @endif

            @if($currentUser?->hasAnyRole(['super_admin', 'admin_akademik']))
                <p class="px-3 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Pengumuman</p>
                <a href="{{ route('pengumuman.create') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800">Buat Pengumuman</a>
            @endif

            @if($currentUser?->hasAnyRole(['super_admin']))
                <p class="px-3 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Administrasi</p>
                <a href="{{ route('admin.users.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('admin.users.*') ? 'bg-slate-800 text-white' : '' }}">Pengguna & Role</a>
                <a href="{{ route('admin.audit-logs.index') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('admin.audit-logs.*') ? 'bg-slate-800 text-white' : '' }}">Audit Log</a>
            @endif

            @if($currentUser?->hasAnyRole(['orang_tua', 'super_admin']))
                <p class="px-3 pt-3 text-xs font-semibold uppercase tracking-wider text-slate-500">Portal</p>
                <a href="{{ route('portal.orang-tua') }}" class="block rounded-lg px-3 py-2 hover:bg-slate-800 {{ request()->routeIs('portal.orang-tua') ? 'bg-slate-800 text-white' : '' }}">Portal Orang Tua</a>
            @endif
        </nav>
        <div class="border-t border-slate-800 px-5 py-4 text-xs text-slate-400">
            {{ $currentUser?->namaTampilan() }}
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        <header class="flex items-center justify-between gap-4 border-b border-slate-200 bg-white px-4 py-3 lg:px-8">
            <div>
                <h1 class="text-lg font-semibold text-slate-900">@yield('title', 'SIAKAD')</h1>
                <p class="text-xs text-slate-500">
                    @if($currentUser)
                        {{ $currentUser->username }} &middot; {{ implode(', ', $roleNames) }}
                    @endif
                </p>
            </div>
            <div class="flex items-center gap-2">
                @if($isImpersonating)
                    <span class="hidden rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-800 sm:inline">Mode Impersonasi</span>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Keluar</button>
                </form>
            </div>
        </header>

        @if($isImpersonating)
            <div class="flex items-center justify-between gap-4 bg-amber-50 px-4 py-2 text-sm text-amber-900 lg:px-8">
                <span>Anda sedang login sebagai {{ $currentUser?->namaTampilan() }} (impersonasi oleh admin).</span>
                <form method="POST" action="{{ route('impersonate.stop') }}">
                    @csrf
                    <button type="submit" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">Kembali ke Akun Admin</button>
                </form>
            </div>
        @endif

        <main class="flex-1 px-4 py-6 lg:px-8">
            @if(session('status'))
                <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') }}
                </div>
            @endif

            @if(session('temporary_password'))
                <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    Password sementara: <strong class="font-mono">{{ session('temporary_password') }}</strong> — catat dan berikan kepada pengguna, password ini hanya ditampilkan sekali.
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
