@extends('layouts.app')

@section('title', 'Kartu Rencana Studi (KRS)')

@section('content')
    @if($mode === 'mahasiswa')
        <div class="space-y-5">
            @if($semesterAktif)
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">{{ $semesterAktif->nama_semester }}</h2>
                            <p class="text-sm text-slate-500">Semester aktif: {{ $semesterAktif->kode_periode }}</p>
                        </div>
                        @if($krsSemesterAktif)
                            <a href="{{ route('akademik.krs.show', $krsSemesterAktif) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Buka KRS</a>
                        @elseif($jadwalTersedia->isNotEmpty())
                            <form method="POST" action="{{ route('akademik.krs.store') }}">
                                @csrf
                                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Buat KRS Semester Aktif</button>
                            </form>
                        @else
                            <span class="text-xs text-slate-500">Masa pengisian KRS tidak sedang dibuka.</span>
                        @endif
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">Belum ada semester aktif.</div>
            @endif

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3">Kode KRS</th>
                            <th class="px-4 py-3">Tanggal Pengisian</th>
                            <th class="px-4 py-3">Pembimbing Akademik</th>
                            <th class="px-4 py-3 text-center">Mata Kuliah</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($krsList as $krs)
                            <tr>
                                <td class="px-4 py-3 text-slate-600">{{ $krs->semester?->nama_semester }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $krs->kode_krs }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $krs->tanggal_pengisian?->format('d-m-Y') }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $krs->pa?->nama_lengkap ?? '-' }}</td>
                                <td class="px-4 py-3 text-center">{{ $krs->detail->count() }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $krs->status_acc->value }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('akademik.krs.show', $krs) }}" class="text-indigo-600 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada KRS.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="space-y-4">
            <form method="GET" action="{{ route('akademik.krs.index') }}" class="flex gap-2">
                <select name="status" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Status</option>
                    @foreach(['Draft', 'Diajukan', 'Disetujui', 'Ditolak'] as $st)
                        <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Filter</button>
            </form>

            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Kode KRS</th>
                            <th class="px-4 py-3">Mahasiswa</th>
                            <th class="px-4 py-3">Prodi</th>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3">PA</th>
                            <th class="px-4 py-3 text-center">MK</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($krsList as $krs)
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs">{{ $krs->kode_krs }}</td>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-slate-800">{{ $krs->mahasiswa?->nama }}</span><br>
                                    <span class="font-mono text-xs text-slate-500">{{ $krs->nim }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $krs->mahasiswa?->prodi?->nama_prodi }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $krs->semester?->nama_semester }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $krs->pa?->nama_lengkap ?? '-' }}</td>
                                <td class="px-4 py-3 text-center">{{ $krs->detail->count() }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-700">{{ $krs->status_acc->value }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('akademik.krs.show', $krs) }}" class="text-indigo-600 hover:underline">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Tidak ada KRS.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $krsList->links() }}
        </div>
    @endif
@endsection
