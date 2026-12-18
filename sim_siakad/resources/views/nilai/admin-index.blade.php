@extends('layouts.app')

@section('title', 'Kelola & Rilis Nilai')

@section('content')
    <div class="space-y-4">
        <div class="rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-xs text-indigo-900">
            <strong>Ketentuan Penilaian Kampus:</strong>
            Bobot Tugas {{ config('siakad.nilai.bobot.tugas') }}% | UTS {{ config('siakad.nilai.bobot.uts') }}% | UAS {{ config('siakad.nilai.bobot.uas') }}%.
            Nilai yang telah dirilis akan tampil di KHS mahasiswa dan dihitung ke IPS/IPK.
        </div>

        <form method="GET" action="{{ route('nilai.index') }}" class="flex gap-2">
            <select name="semester" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua Semester</option>
                @foreach($semester as $s)
                    <option value="{{ $s->id_semester }}" @selected((string) $semesterId === (string) $s->id_semester)>{{ $s->nama_semester }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Filter</button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Mata Kuliah</th>
                        <th class="px-4 py-3">Dosen</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Jadwal</th>
                        <th class="px-4 py-3">Semester</th>
                        <th class="px-4 py-3 text-center">Mahasiswa</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($jadwal as $j)
                        <tr>
                            <td class="px-4 py-3">
                                <span class="font-medium text-slate-800">{{ $j->mataKuliah?->nama_mk }}</span><br>
                                <span class="font-mono text-xs text-slate-500">{{ $j->kode_mk }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $j->dosen?->nama_lengkap }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $j->kelas?->nama_kelas }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600">{{ $j->hari->value }} {{ substr($j->jam_mulai, 0, 5) }}-{{ substr($j->jam_selesai, 0, 5) }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $j->semester?->nama_semester }}</td>
                            <td class="px-4 py-3 text-center">{{ $j->jumlah_detail }}</td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('nilai.kelola', $j) }}" class="text-indigo-600 hover:underline">Kelola Nilai</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada jadwal.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
