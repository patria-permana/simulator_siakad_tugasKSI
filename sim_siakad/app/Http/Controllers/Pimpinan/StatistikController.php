<?php

namespace App\Http\Controllers\Pimpinan;

use App\Enums\StatusAkun;
use App\Enums\StatusBayar;
use App\Enums\StatusMahasiswa;
use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\Jadwal;
use App\Models\Khs;
use App\Models\Krs;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\ProgramStudi;
use App\Models\Semester;
use App\Models\TagihanMahasiswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatistikController extends Controller
{
    public function index(Request $request): View
    {
        $semester = Semester::aktif();

        $mahasiswaPerProdi = ProgramStudi::query()
            ->withCount(['mahasiswa as total_mahasiswa'])
            ->orderBy('nama_prodi')
            ->get();

        $mahasiswaPerStatus = [];
        foreach (StatusMahasiswa::cases() as $status) {
            $mahasiswaPerStatus[$status->value] = Mahasiswa::query()
                ->where('status_mhs', $status)
                ->count();
        }

        $mahasiswaPerAngkatan = Mahasiswa::query()
            ->selectRaw('angkatan, COUNT(*) as jumlah')
            ->groupBy('angkatan')
            ->orderByDesc('angkatan')
            ->get();

        $lulusan = Mahasiswa::query()->where('status_mhs', StatusMahasiswa::Lulus)->count();
        $akunLulus = User::query()->where('status_akun', StatusAkun::Lulus)->count();
        $rataIpk = round((float) Khs::query()->avg('ipk'), 2);
        $ipkTertinggi = round((float) Khs::query()->max('ipk'), 2);

        $krsMenunggu = Krs::query()->where('status_acc', 'Diajukan')->count();
        $tagihanBelumBayar = (float) TagihanMahasiswa::query()
            ->where('status_bayar', StatusBayar::BelumBayar)
            ->sum('nominal');
        $totalTagihan = (float) TagihanMahasiswa::query()->sum('nominal');

        $statistik = [
            'total_mahasiswa' => Mahasiswa::query()->count(),
            'total_dosen' => Dosen::query()->count(),
            'total_prodi' => ProgramStudi::query()->count(),
            'total_mata_kuliah' => MataKuliah::query()->count(),
            'total_jadwal_semester' => $semester
                ? Jadwal::query()->where('id_semester', $semester->id_semester)->count()
                : 0,
            'mahasiswa_aktif' => $mahasiswaPerStatus[StatusMahasiswa::Aktif->value] ?? 0,
            'lulusan' => $lulusan,
            'akun_lulus' => $akunLulus,
            'rata_ipk' => $rataIpk,
            'ipk_tertinggi' => $ipkTertinggi,
            'krs_menunggu' => $krsMenunggu,
            'tagihan_belum_bayar' => $tagihanBelumBayar,
            'total_tagihan' => $totalTagihan,
        ];

        $khsTerbaik = Khs::query()
            ->with(['mahasiswa.prodi', 'semester'])
            ->orderByDesc('ipk')
            ->limit(10)
            ->get();

        return view('pimpinan.statistik', compact(
            'semester',
            'statistik',
            'mahasiswaPerProdi',
            'mahasiswaPerStatus',
            'mahasiswaPerAngkatan',
            'khsTerbaik',
        ));
    }
}
