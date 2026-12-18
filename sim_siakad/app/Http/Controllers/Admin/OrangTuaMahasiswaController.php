<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrangTuaMahasiswa;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrangTuaMahasiswaController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function store(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $data = $request->validate([
            'nim' => ['required', 'string', 'exists:mahasiswa,nim'],
        ]);

        OrangTuaMahasiswa::firstOrCreate([
            'id_user' => $user->id_user,
            'nim' => $data['nim'],
        ]);

        $this->audit->log('orang_tua_ditautkan', $user, ['nim' => $data['nim']], $request->user());

        return back()->with('status', 'Mahasiswa berhasil ditautkan ke akun orang tua.');
    }

    public function destroy(Request $request, User $user, OrangTuaMahasiswa $relasi): RedirectResponse
    {
        Gate::authorize('update', $user);

        abort_unless((int) $relasi->id_user === (int) $user->id_user, 404);

        $nim = $relasi->nim;
        $relasi->delete();

        $this->audit->log('orang_tua_dilepas', $user, ['nim' => $nim], $request->user());

        return back()->with('status', 'Tautan mahasiswa berhasil dilepas.');
    }
}
