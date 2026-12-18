@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
    <div class="space-y-4">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="flex gap-2">
            <input type="text" name="aksi" value="{{ $aksi }}" placeholder="Filter aksi, contoh: login, nilai..."
                   class="w-72 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Filter</button>
        </form>

        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Waktu</th>
                        <th class="px-4 py-3">Pengguna</th>
                        <th class="px-4 py-3">Aksi</th>
                        <th class="px-4 py-3">Target</th>
                        <th class="px-4 py-3">Detail</th>
                        <th class="px-4 py-3">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                        <tr class="align-top">
                            <td class="whitespace-nowrap px-4 py-3 text-xs text-slate-500">{{ $log->created_at?->format('d-m-Y H:i:s') }}</td>
                            <td class="px-4 py-3 text-xs text-slate-700">{{ $log->user?->username ?? '-' }}</td>
                            <td class="px-4 py-3"><span class="rounded bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $log->aksi }}</span></td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $log->tabel_target ?? '-' }} #{{ $log->id_record ?? '-' }}</td>
                            <td class="max-w-md break-words px-4 py-3 text-xs text-slate-600">{{ $log->detail_perubahan ? json_encode($log->detail_perubahan, JSON_UNESCAPED_UNICODE) : '-' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada log.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>
@endsection
