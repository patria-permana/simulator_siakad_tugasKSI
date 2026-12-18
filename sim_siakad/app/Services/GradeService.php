<?php

namespace App\Services;

use App\Enums\StatusAccKrs;
use App\Models\Khs;
use App\Models\Krs;
use App\Models\KrsDetail;
use App\Models\Mahasiswa;

class GradeService
{
    /**
     * Nilai akhir = (tugas * 20% + UTS * 35% + UAS * 45%).
     * Dihitung hanya bila ketiga komponen sudah terisi.
     */
    public function hitungNilaiAkhir(?float $tugas, ?float $uts, ?float $uas): ?float
    {
        if ($tugas === null || $uts === null || $uas === null) {
            return null;
        }

        $bobot = config('siakad.nilai.bobot');

        return round(
            ($tugas * $bobot['tugas'] + $uts * $bobot['uts'] + $uas * $bobot['uas']) / 100,
            2
        );
    }

    public function konversiHuruf(?float $nilaiAkhir): ?string
    {
        if ($nilaiAkhir === null) {
            return null;
        }

        foreach (config('siakad.nilai.skala') as $skala) {
            if ($nilaiAkhir >= $skala['min']) {
                return $skala['huruf'];
            }
        }

        return 'E';
    }

    public function bobotHuruf(?string $huruf): float
    {
        if ($huruf === null) {
            return 0.0;
        }

        foreach (config('siakad.nilai.skala') as $skala) {
            if ($skala['huruf'] === $huruf) {
                return (float) $skala['bobot'];
            }
        }

        return 0.0;
    }

    /**
     * Hitung ulang & simpan KHS (total SKS, IPS, IPK) berdasarkan nilai yang sudah dirilis.
     */
    public function hitungKhs(Mahasiswa $mahasiswa, Krs $krs): Khs
    {
        $details = KrsDetail::query()
            ->whereHas('krs', fn ($query) => $query
                ->where('nim', $mahasiswa->nim)
                ->where('status_acc', StatusAccKrs::Disetujui))
            ->whereHas('nilai', fn ($query) => $query
                ->where('is_released', true)
                ->whereNotNull('nilai_huruf'))
            ->with(['jadwal.mataKuliah', 'nilai', 'krs'])
            ->get();

        $sksSemester = 0;
        $mutuSemester = 0.0;
        $sksTotal = 0;
        $mutuTotal = 0.0;

        foreach ($details as $detail) {
            $sks = (int) ($detail->jadwal?->mataKuliah?->sks ?? 0);
            $bobot = $this->bobotHuruf($detail->nilai?->nilai_huruf);

            $sksTotal += $sks;
            $mutuTotal += $sks * $bobot;

            if ((int) $detail->krs?->id_semester === (int) $krs->id_semester) {
                $sksSemester += $sks;
                $mutuSemester += $sks * $bobot;
            }
        }

        $ips = $sksSemester > 0 ? round($mutuSemester / $sksSemester, 2) : 0.0;
        $ipk = $sksTotal > 0 ? round($mutuTotal / $sksTotal, 2) : 0.0;

        return Khs::updateOrCreate(
            [
                'nim' => $mahasiswa->nim,
                'id_semester' => $krs->id_semester,
            ],
            [
                'kode_krs' => $krs->kode_krs,
                'total_sks' => $sksSemester,
                'ips' => $ips,
                'ipk' => $ipk,
            ]
        );
    }
}
