<?php

namespace App\Http\Controllers\Portal;

use App\Enums\StatusBayar;
use App\Http\Controllers\Controller;
use App\Models\Khs;
use App\Models\Presensi;
use App\Models\Semester;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrangTuaController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $semester = Semester::aktif();

        $anak = $user->anak()
            ->with(['prodi', 'kelas'])
            ->orderBy('nim')
            ->get();

        $ringkasan = $anak->map(function ($mahasiswa) use ($semester): array {
            $khs = Khs::query()
                ->with('semester')
                ->where('nim', $mahasiswa->nim)
                ->orderByDesc('id_semester')
                ->get();

            $tagihanBelumBayar = (float) $mahasiswa->tagihan()
                ->where('status_bayar', StatusBayar::BelumBayar)
                ->sum('nominal');

            $totalTagihan = (float) $mahasiswa->tagihan()->sum('nominal');

            $krsAktif = $semester
                ? $mahasiswa->krs()
                    ->with(['detail.jadwal.mataKuliah'])
                    ->where('id_semester', $semester->id_semester)
                    ->first()
                : null;

            $presensi = Presensi::query()
                ->where('nim', $mahasiswa->nim)
                ->selectRaw('status_kehadiran, COUNT(*) as jumlah')
                ->groupBy('status_kehadiran')
                ->pluck('jumlah', 'status_kehadiran');

            return [
                'mahasiswa' => $mahasiswa,
                'khs' => $khs,
                'ipk_terakhir' => $khs->first()?->ipk,
                'ips_terakhir' => $khs->first()?->ips,
                'tagihan_belum_bayar' => $tagihanBelumBayar,
                'total_tagihan' => $totalTagihan,
                'krs_aktif' => $krsAktif,
                'presensi' => $presensi,
            ];
        });

        return view('portal.orang-tua', [
            'ringkasan' => $ringkasan,
            'semester' => $semester,
        ]);
    }
}
