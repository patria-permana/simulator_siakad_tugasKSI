<?php

namespace App\Http\Controllers;

use App\Enums\StatusAccKrs;
use App\Enums\StatusBayar;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Pengumuman;
use App\Models\ProgramStudi;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['activeRoles.role', 'mahasiswa', 'dosen']);
        $semester = Semester::aktif();

        $stats = [
            'mahasiswa' => Mahasiswa::count(),
            'dosen' => Dosen::count(),
            'prodi' => ProgramStudi::count(),
            'mata_kuliah' => MataKuliah::count(),
            'jadwal' => $semester ? Jadwal::where('id_semester', $semester->id_semester)->count() : 0,
        ];

        $pengumuman = Pengumuman::query()
            ->where(fn ($query) => $query->where('target_role', 'Semua')->orWhereIn('target_role', $user->roleNames()))
            ->orderByDesc('id_pengumuman')
            ->limit(5)
            ->get();

        $mahasiswa = $user->mahasiswa;
        $dosen = $user->dosen;

        $krsAktif = $mahasiswa && $semester
            ? $mahasiswa->krs()->where('id_semester', $semester->id_semester)->with('detail.jadwal.mataKuliah')->first()
            : null;

        $khsTerakhir = $mahasiswa
            ? $mahasiswa->khs()->with('semester')->orderByDesc('id_semester')->first()
            : null;

        $totalTagihan = $mahasiswa
            ? (float) $mahasiswa->tagihan()->where('status_bayar', StatusBayar::BelumBayar)->sum('nominal')
            : 0.0;

        $jadwalDosen = $dosen && $semester
            ? Jadwal::query()
                ->with(['mataKuliah', 'kelas', 'ruangan'])
                ->where('nidn', $dosen->nidn)
                ->where('id_semester', $semester->id_semester)
                ->orderBy('hari')
                ->orderBy('jam_mulai')
                ->get()
            : collect();

        $jadwalMahasiswa = $mahasiswa && $semester
            ? Jadwal::query()
                ->with(['mataKuliah', 'dosen', 'ruangan'])
                ->where('id_semester', $semester->id_semester)
                ->whereHas('krsDetail.krs', fn ($query) => $query
                    ->where('nim', $mahasiswa->nim)
                    ->where('status_acc', StatusAccKrs::Disetujui))
                ->orderBy('hari')
                ->orderBy('jam_mulai')
                ->get()
            : collect();

        return view('dashboard', compact(
            'user',
            'semester',
            'stats',
            'pengumuman',
            'mahasiswa',
            'dosen',
            'krsAktif',
            'khsTerakhir',
            'totalTagihan',
            'jadwalDosen',
            'jadwalMahasiswa',
        ));
    }
}
