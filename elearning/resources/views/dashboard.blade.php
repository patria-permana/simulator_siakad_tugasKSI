@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $user = auth()->user();
        $namaSemester = is_array($semester) ? ($semester['nama_semester'] ?? null) : null;
        $kodePeriode = is_array($semester) ? ($semester['kode_periode'] ?? null) : null;
    @endphp
    <div class="space-y-6">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Selamat datang, {{ $user->namaTampilan() }}</h2>
                    <p class="text-sm text-slate-500">
                        @if($namaSemester)
                            Semester aktif: <strong>{{ $namaSemester }}</strong> ({{ $kodePeriode }})
                        @else
                            Belum ada semester aktif.
                        @endif
                    </p>
                </div>
                <div class="text-xs text-slate-400">E-Learning &middot; {{ now()->translatedFormat('d F Y') }}</div>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Mata Kuliah</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ count($items) }}</p>
                <p class="mt-1 text-xs text-slate-500">Jadwal yang dapat Anda akses</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Tugas</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $jumlahTugas }}</p>
                <p class="mt-1 text-xs text-slate-500">Total tugas pada mata kuliah Anda</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-4">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Kuis</p>
                <p class="mt-1 text-2xl font-semibold text-slate-900">{{ $jumlahKuis }}</p>
                <p class="mt-1 text-xs text-slate-500">Total kuis pada mata kuliah Anda</p>
            </div>
            @if($user->isMahasiswa())
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Tugas Belum Dikumpulkan</p>
                    <p class="mt-1 text-2xl font-semibold text-amber-600">{{ $tugasBelumDikumpulkan }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $attemptAktif }} kuis sedang dikerjakan</p>
                </div>
            @else
                <div class="rounded-xl border border-slate-200 bg-white p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Peran Anda</p>
                    <p class="mt-1 text-lg font-semibold text-slate-900">{{ $user->labelPeran() }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $user->prodi_nama ?? 'SIAKAD' }}</p>
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h3 class="text-sm font-semibold text-slate-900">Mata Kuliah Anda</h3>
                <a href="{{ route('courses.index') }}" class="text-xs font-medium text-indigo-600 hover:underline">Lihat semua</a>
            </div>
            @forelse($items as $item)
                @php
                    $course = $item['course'];
                    $meta = $item['meta'];
                @endphp
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 py-3 text-sm last:border-0">
                    <div>
                        <a href="{{ route('courses.show', $course->siakad_jadwal_id) }}" class="font-medium text-slate-800 hover:text-indigo-600">
                            {{ $course->nama_mk }} <span class="text-xs text-slate-500">({{ $course->kode_mk }})</span>
                        </a>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $course->nama_kelas ?? '-' }} &middot; {{ $course->nama_dosen ?? '-' }} &middot; {{ $course->nama_semester ?? '-' }}
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if($meta['can_manage'] ?? false)
                            <span class="rounded-full bg-indigo-50 px-2.5 py-1 font-medium text-indigo-700">Pengelola</span>
                        @endif
                        @if($meta['is_peserta'] ?? false)
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 font-medium text-emerald-700">Peserta</span>
                        @endif
                        <span class="text-slate-500">{{ $course->hari ?? '-' }} {{ $course->jam_mulai ? substr($course->jam_mulai, 0, 5) : '' }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-slate-500">Belum ada mata kuliah yang dapat Anda akses.</p>
            @endforelse
        </div>
    </div>
@endsection
