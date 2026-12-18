@extends('layouts.app')

@section('title', 'Pengumuman')

@section('content')
    <div class="space-y-4">
        @if($bisaKelola)
            <div class="flex justify-end">
                <a href="{{ route('pengumuman.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">+ Buat Pengumuman</a>
            </div>
        @endif

        @forelse($pengumuman as $item)
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">{{ $item->judul }}</h2>
                        <p class="text-xs text-slate-500">
                            Untuk: <span class="font-medium text-slate-600">{{ $item->target_role }}</span> &middot;
                            {{ $item->created_at?->format('d-m-Y H:i') }} &middot; oleh {{ $item->pembuat?->username ?? '-' }}
                        </p>
                    </div>
                    @if($bisaKelola)
                        <div class="flex gap-2 text-sm">
                            <a href="{{ route('pengumuman.edit', $item) }}" class="text-indigo-600 hover:underline">Ubah</a>
                            <form method="POST" action="{{ route('pengumuman.destroy', $item) }}" onsubmit="return confirm('Hapus pengumuman ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 hover:underline">Hapus</button>
                            </form>
                        </div>
                    @endif
                </div>
                <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $item->isi }}</p>
            </div>
        @empty
            <div class="rounded-xl border border-slate-200 bg-white p-6 text-center text-sm text-slate-500">Belum ada pengumuman.</div>
        @endforelse

        {{ $pengumuman->links() }}
    </div>
@endsection
