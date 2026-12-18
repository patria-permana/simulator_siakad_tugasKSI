<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditService
{
    /**
     * Catat aktivitas pengguna ke tabel audit_logs.
     *
     * @param  array<string, mixed>  $detail
     */
    public function log(string $aksi, ?Model $target = null, array $detail = [], ?User $actor = null): AuditLog
    {
        $request = app()->bound('request') ? request() : null;
        $session = $request?->hasSession() ? $request->session() : null;
        $impersonatorId = $session?->get('impersonator_id');

        if ($actor === null) {
            $actor = $impersonatorId ? User::find($impersonatorId) : Auth::user();
        }

        $currentUserId = Auth::id();

        if ($impersonatorId && $currentUserId && (int) $currentUserId !== (int) $actor?->id_user) {
            $detail['sebagai_pengguna_id'] = $currentUserId;
        }

        return AuditLog::create([
            'id_user' => $actor?->id_user,
            'aksi' => $aksi,
            'tabel_target' => $target?->getTable(),
            'id_record' => $target ? (string) $target->getKey() : null,
            'detail_perubahan' => $detail === [] ? null : $detail,
            'ip_address' => $request?->ip(),
        ]);
    }
}
