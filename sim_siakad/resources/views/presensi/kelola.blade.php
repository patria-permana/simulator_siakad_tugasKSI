@extends('layouts.app')

@section('title', 'Isi Presensi - '.$jadwal->mataKuliah?->nama_mk)

@section('content')
    <div class="space-y-5">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-base font-semibold text-slate-900">{{ $jadwal->mataKuliah?->nama_mk }}</h2>
            <p class="text-sm text-slate-600">
                {{ $jadwal->kelas?->nama_kelas }} &middot; {{ $jadwal->hari->value }} {{ substr($jadwal->jam_mulai, 0, 5) }}-{{ substr($jadwal->jam_selesai, 0, 5) }} &middot; {{ $jadwal->ruangan?->nama_ruang }}
            </p>
            <p class="text-xs text-slate-500">{{ $jadwal->semester?->nama_semester }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @for($i = 1; $i <= $batasPertemuan; $i++)
                <a href="{{ route('presensi.kelola', ['jadwal' => $jadwal, 'pertemuan' => $i]) }}"
                   class="rounded-lg px-3 py-1.5 text-xs font-medium {{ $i === $pertemuan ? 'bg-indigo-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50' }}">
                    Pertemuan {{ $i }}
                    @if(isset($presensi[$i])) <span class="ml-1 opacity-75">&#10003;</span> @endif
                </a>
            @endfor
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h3 class="mb-3 text-sm font-semibold text-slate-900">Presensi Pertemuan Ke-{{ $pertemuan }}</h3>
            @if($mahasiswa->isNotEmpty())
                <form method="POST" action="{{ route('presensi.store', $jadwal) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="pertemuan_ke" value="{{ $pertemuan }}">
                    <div class="max-w-xs">
                        <label class="mb-1 block text-xs font-medium text-slate-600">Tanggal</label>
                        <input type="date" name="tanggal" required
                               value="{{ old('tanggal', $presensiIni->first()?->tanggal?->format('Y-m-d') ?? now()->format('Y-m-d')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">NIM</th>
                                    <th class="px-3 py-2">Nama</th>
                                    <th class="px-3 py-2">Status Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach($mahasiswa as $mhs)
                                    @php
                                        $current = old('statuses.'.$mhs->nim, $presensiIni->get($mhs->nim)?->status_kehadiran?->value ?? 'Hadir');
                                    @endphp
                                    <tr>
                                        <td class="px-3 py-2 font-mono text-xs">{{ $mhs->nim }}</td>
                                        <td class="px-3 py-2">{{ $mhs->nama }}</td>
                                        <td class="px-3 py-2">
                                            <select name="statuses[{{ $mhs->nim }}]" class="rounded-lg border border-slate-300 px-2 py-1 text-sm">
                                                @foreach($statusKehadiran as $status)
                                                    <option value="{{ $status->value }}" @selected($current === $status->value)>{{ $status->value }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Presensi</button>
                </form>
            @else
                <p class="text-sm text-slate-500">Belum ada mahasiswa dengan KRS disetujui pada jadwal ini.</p>
            @endif
        </div>

        <a href="{{ route('presensi.index') }}" class="inline-block text-sm text-indigo-600 hover:underline">&larr; Kembali ke daftar jadwal</a>
    </div>
@endsection
