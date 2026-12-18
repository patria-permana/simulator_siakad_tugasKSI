@extends('layouts.app')

@section('title', 'Tagihan Mahasiswa')

@section('content')
    @if($mode === 'mahasiswa')
        <div class="space-y-5">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Total Tagihan Belum Bayar</p>
                <p class="mt-1 text-2xl font-bold text-rose-600">Rp {{ number_format($totalBelumBayar, 0, ',', '.') }}</p>
            </div>
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3">Jenis Tagihan</th>
                            <th class="px-4 py-3 text-right">Nominal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Tanggal Bayar</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tagihan as $t)
                            <tr>
                                <td class="px-4 py-3 text-slate-600">{{ $t->semester?->nama_semester }}</td>
                                <td class="px-4 py-3 font-medium text-slate-800">{{ $t->jenis_tagihan }}</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $t->status_bayar->value === 'Lunas' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $t->status_bayar->value }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $t->tanggal_bayar?->format('d-m-Y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-slate-500">Belum ada tagihan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        @php $canManage = auth()->user()->hasAnyRole(['super_admin', 'admin_akademik', 'admin_prodi']); @endphp
        <div class="space-y-4">
            @if($canManage)
                <div class="flex justify-end">
                    <a href="{{ route('akademik.tagihan.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Tambah Tagihan</a>
                </div>
            @endif
            <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">Mahasiswa</th>
                            <th class="px-4 py-3">Prodi</th>
                            <th class="px-4 py-3">Semester</th>
                            <th class="px-4 py-3">Jenis Tagihan</th>
                            <th class="px-4 py-3 text-right">Nominal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($tagihan as $t)
                            <tr>
                                <td class="px-4 py-3">
                                    <span class="font-medium text-slate-800">{{ $t->mahasiswa?->nama }}</span><br>
                                    <span class="font-mono text-xs text-slate-500">{{ $t->nim }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ $t->mahasiswa?->prodi?->nama_prodi }}</td>
                                <td class="px-4 py-3 text-slate-600">{{ $t->semester?->nama_semester }}</td>
                                <td class="px-4 py-3">{{ $t->jenis_tagihan }}</td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($t->nominal, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $t->status_bayar->value === 'Lunas' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' }}">{{ $t->status_bayar->value }}</span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if($canManage)
                                        @if($t->status_bayar->value !== 'Lunas')
                                            <form method="POST" action="{{ route('akademik.tagihan.bayar', $t) }}" class="inline">
                                                @csrf
                                                <button type="submit" class="text-emerald-600 hover:underline">Tandai Lunas</button>
                                            </form>
                                        @endif
                                        <a href="{{ route('akademik.tagihan.edit', $t) }}" class="ml-2 text-indigo-600 hover:underline">Ubah</a>
                                        <form method="POST" action="{{ route('akademik.tagihan.destroy', $t) }}" class="ml-2 inline" onsubmit="return confirm('Hapus tagihan ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-6 text-center text-slate-500">Belum ada tagihan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $tagihan->links() }}
        </div>
    @endif
@endsection
