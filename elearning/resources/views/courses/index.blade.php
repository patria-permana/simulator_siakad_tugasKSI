@extends('layouts.app')

@section('title', 'Mata Kuliah')

@section('content')
    @php
        $namaSemester = is_array($semester) ? ($semester['nama_semester'] ?? null) : null;
    @endphp
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar Mata Kuliah</h2>
                <p class="text-sm text-slate-500">
                    Data jadwal dan peserta disinkronkan dari SIAKAD.
                    @if($namaSemester)
                        Semester: <strong>{{ $namaSemester }}</strong>
                    @endif
                </p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">{{ count($items) }} mata kuliah</span>
        </div>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse($items as $item)
                @php
                    $course = $item['course'];
                    $meta = $item['meta'];
                @endphp
                <a href="{{ route('courses.show', $course->siakad_jadwal_id) }}"
                   class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 transition hover:border-indigo-300 hover:shadow-sm">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <p class="font-mono text-xs text-slate-500">{{ $course->kode_mk }}</p>
                            <div class="flex flex-wrap gap-1">
                                @if($meta['can_manage'] ?? false)
                                    <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700">Pengelola</span>
                                @endif
                                @if($meta['is_peserta'] ?? false)
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-medium text-emerald-700">Peserta</span>
                                @endif
                            </div>
                        </div>
                        <h3 class="mt-1 text-base font-semibold text-slate-900">{{ $course->nama_mk }}</h3>
                        <p class="mt-1 text-sm text-slate-600">{{ $course->nama_kelas ?? 'Tanpa kelas' }} &middot; {{ $course->sks }} SKS</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $course->nama_dosen ?? '-' }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $course->nama_prodi ?? '-' }} &middot; {{ $course->nama_semester ?? '-' }}</p>
                    </div>
                    <div class="mt-4 flex items-center justify-between border-t border-slate-100 pt-3 text-xs text-slate-500">
                        <span>{{ $course->hari ?? '-' }} {{ $course->jam_mulai ? substr($course->jam_mulai, 0, 5) : '' }}@if($course->jam_selesai) - {{ substr($course->jam_selesai, 0, 5) }}@endif</span>
                        <span>{{ $course->ruangan ?? '-' }}</span>
                    </div>
                </a>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-6 text-sm text-slate-500 md:col-span-2 xl:col-span-3">
                    Belum ada mata kuliah yang dapat Anda akses. Pastikan Anda pengampu, peserta KRS yang disetujui, atau memiliki peran akademik yang sesuai di SIAKAD.
                </div>
            @endforelse
        </div>
    </div>
@endsection
