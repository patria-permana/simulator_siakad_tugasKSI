<?php

namespace App\Services;

use App\Enums\StatusKehadiran;
use App\Models\Jadwal;
use App\Models\Presensi;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class PresensiService
{
    public function __construct(private AuditService $audit) {}

    /**
     * @param  array<string, string>  $statuses  [nim => status kehadiran]
     */
    public function simpanBatch(User $actor, Jadwal $jadwal, int $pertemuanKe, string $tanggal, array $statuses): int
    {
        $jumlah = 0;

        DB::transaction(function () use ($actor, $jadwal, $pertemuanKe, $tanggal, $statuses, &$jumlah): void {
            foreach ($statuses as $nim => $status) {
                $statusEnum = StatusKehadiran::from($status);

                Presensi::updateOrCreate(
                    [
                        'id_jdwl' => $jadwal->id_jdwl,
                        'nim' => $nim,
                        'pertemuan_ke' => $pertemuanKe,
                    ],
                    [
                        'tanggal' => $tanggal,
                        'status_kehadiran' => $statusEnum,
                    ]
                );
                $jumlah++;
            }

            $this->audit->log('presensi_disimpan', $jadwal, [
                'pertemuan_ke' => $pertemuanKe,
                'tanggal' => $tanggal,
                'jumlah_mahasiswa' => $jumlah,
            ], $actor);
        });

        return $jumlah;
    }
}
