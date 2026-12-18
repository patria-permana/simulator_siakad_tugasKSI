@extends('layouts.app')

@section('title', 'Mahasiswa')

@section('content')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('master.mahasiswa.index') }}" class="flex flex-wrap gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIM / nama..."
                       class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <select name="prodi" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua Prodi</option>
                    @foreach($prodi as $p)
                        <option value="{{ $p->id_prodi }}" @selected((string) $prodiFilter === (string) $p->id_prodi)>{{ $p->nama_prodi }}</option>
                    @endforeach
                </select>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Filter</button>
            </form>
            @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi']))
                <a href="{{ route('master.mahasiswa.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Mahasiswa</a>
            @endif
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">NIM</th>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Prodi</th>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3 text-center">Angkatan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($mahasiswa as $m)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $m->nim }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $m->nama }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $m->prodi?->nama_prodi }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $m->kelas?->nama_kelas ?? '-' }}</td>
                            <td class="px-4 py-3 text-center">{{ $m->angkatan }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $m->status_mhs->value }}</span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @can('update', $m)
                                    <a href="{{ route('master.mahasiswa.edit', $m) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                @endcan
                                @can('delete', $m)
                                    <form method="POST" action="{{ route('master.mahasiswa.destroy', $m) }}" class="ml-2 inline" onsubmit="return confirm('Hapus mahasiswa ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Tidak ada data mahasiswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $mahasiswa->links() }}
    </div>
@endsection
