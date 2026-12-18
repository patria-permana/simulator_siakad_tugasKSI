@extends('layouts.app')

@section('title', $item->exists ? 'Ubah Pengumuman' : 'Buat Pengumuman')

@section('content')
    <form method="POST" action="{{ $item->exists ? route('pengumuman.update', $item) : route('pengumuman.store') }}"
          class="max-w-2xl space-y-4 rounded-xl border border-slate-200 bg-white p-6">
        @csrf
        @if($item->exists)
            @method('PUT')
        @endif
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Judul</label>
            <input type="text" name="judul" value="{{ old('judul', $item->judul) }}" required maxlength="150"
                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Target Pembaca</label>
            <select name="target_role" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                @foreach($targets as $target)
                    <option value="{{ $target }}" @selected(old('target_role', $item->target_role ?? 'Semua') === $target)>{{ $target }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Isi Pengumuman</label>
            <textarea name="isi" rows="6" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('isi', $item->isi) }}</textarea>
        </div>
        <div class="flex items-center gap-3">
            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
            <a href="{{ route('pengumuman.index') }}" class="text-sm text-slate-600 hover:underline">Batal</a>
        </div>
    </form>
@endsection
