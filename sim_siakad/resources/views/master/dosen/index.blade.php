@extends('layouts.app')

@section('title', 'Dosen')

@section('content')
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <p class="text-sm text-slate-600">Data dosen dan akun pengguna terkait.</p>
            @if(auth()->user()->hasAnyRole(['super_admin', 'admin_akademik']))
                <a href="{{ route('master.dosen.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Dosen</a>
            @endif
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">NIDN</th>
                        <th class="px-4 py-3">Nama Lengkap</th>
                        <th class="px-4 py-3">Prodi</th>
                        <th class="px-4 py-3">Email Kampus</th>
                        <th class="px-4 py-3">Akun</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($dosen as $d)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs">{{ $d->nidn }}</td>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $d->nama_lengkap }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $d->prodi?->nama_prodi }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $d->email_kampus ?? '-' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $d->user?->username ?? '-' }}</td>
                            <td class="px-4 py-3 text-right">
                                @can('update', $d)
                                    <a href="{{ route('master.dosen.edit', $d) }}" class="text-indigo-600 hover:underline">Ubah</a>
                                @endcan
                                @can('delete', $d)
                                    <form method="POST" action="{{ route('master.dosen.destroy', $d) }}" class="ml-2 inline" onsubmit="return confirm('Hapus dosen ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada data dosen.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
