@extends('layouts.app')

@section('title', 'Pengguna & Role')

@section('content')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" action="{{ route('admin.users.index') }}" class="flex gap-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari username / email..."
                       class="w-64 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none">
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Cari</button>
            </form>
            <a href="{{ route('admin.users.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Pengguna</a>
        </div>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Username</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Role</th>
                        <th class="px-4 py-3">Profil</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($users as $user)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-800">{{ $user->username }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $user->email }}</td>
                            <td class="px-4 py-3">
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $user->status_akun->value }}</span>
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @forelse($user->activeRoles as $ur)
                                    <span class="mr-1 inline-block rounded bg-indigo-50 px-1.5 py-0.5 text-indigo-700">{{ $ur->role?->nama_role }}@if($ur->id_prodi) ({{ $ur->prodi?->nama_prodi }})@endif</span>
                                @empty
                                    -
                                @endforelse
                            </td>
                            <td class="px-4 py-3 text-xs text-slate-600">
                                @if($user->mahasiswa)
                                    Mahasiswa: {{ $user->mahasiswa->nim }}
                                @elseif($user->dosen)
                                    Dosen: {{ $user->dosen->nidn }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ route('admin.users.show', $user) }}" class="text-indigo-600 hover:underline">Detail</a>
                                <a href="{{ route('admin.users.edit', $user) }}" class="ml-3 text-indigo-600 hover:underline">Ubah</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Tidak ada pengguna.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $users->links() }}
    </div>
@endsection
