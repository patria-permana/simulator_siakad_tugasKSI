<?php

namespace App\Http\Controllers\Akademik;

use App\Http\Controllers\Controller;
use App\Models\Khs;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class KhsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->mahasiswa) {
            $khs = Khs::query()
                ->with(['semester', 'krs'])
                ->where('nim', $user->mahasiswa->nim)
                ->orderByDesc('id_semester')
                ->get();

            $ipkTerakhir = $khs->sortByDesc('id_semester')->first()?->ipk;

            return view('khs.index', [
                'mode' => 'mahasiswa',
                'khs' => $khs,
                'ipkTerakhir' => $ipkTerakhir,
            ]);
        }

        $query = Khs::query()->with(['mahasiswa.prodi', 'semester'])->orderByDesc('id_semester')->orderBy('nim');

        if ($user->hasAnyRole(['super_admin', 'admin_akademik', 'pimpinan'])) {
            // semua
        } elseif ($user->hasAnyRole(['admin_prodi', 'kaprodi', 'ketua_jurusan'])) {
            $query->whereHas('mahasiswa', fn ($q) => $q->whereIn('id_prodi', $user->accessibleProdiIds()));
        } else {
            $query->whereRaw('1 = 0');
        }

        $khs = $query->paginate(25)->withQueryString();

        return view('khs.index', [
            'mode' => 'admin',
            'khs' => $khs,
            'semester' => Semester::orderByDesc('id_semester')->get(),
        ]);
    }

    public function show(Khs $khs): View
    {
        Gate::authorize('view', $khs);

        $khs->load([
            'mahasiswa.prodi',
            'semester',
            'krs.detail.jadwal.mataKuliah',
            'krs.detail.jadwal.dosen',
            'krs.detail.nilai' => fn ($query) => $query->where('is_released', true),
        ]);

        return view('khs.show', compact('khs'));
    }
}
