<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $aksi = trim((string) $request->query('aksi', ''));

        $logs = AuditLog::query()
            ->with('user')
            ->when($aksi !== '', fn ($query) => $query->where('aksi', 'like', "%{$aksi}%"))
            ->orderByDesc('id_log')
            ->paginate(30)
            ->withQueryString();

        return view('admin.audit-logs.index', compact('logs', 'aksi'));
    }
}
