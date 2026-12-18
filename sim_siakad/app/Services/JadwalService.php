<?php

namespace App\Services;

use App\Models\Jadwal;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class JadwalService
{
    public function __construct(private AuditService $audit) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function simpan(User $actor, array $data, ?Jadwal $jadwal = null): Jadwal
    {
        if (($data['jam_mulai'] ?? null) !== null && ($data['jam_selesai'] ?? null) !== null
            && $data['jam_selesai'] <= $data['jam_mulai']) {
            throw ValidationException::withMessages(['jam_selesai' => 'Jam selesai harus lebih besar dari jam mulai.']);
        }

        $this->cekBentrok($data, $jadwal?->id_jdwl);

        if ($jadwal) {
            $lama = $jadwal->only(['hari', 'jam_mulai', 'jam_selesai', 'id_ruang', 'nidn', 'kode_kls']);
            $jadwal->update($data);
            $this->audit->log('jadwal_diperbarui', $jadwal, ['sebelum' => $lama, 'sesudah' => $data], $actor);

            return $jadwal->refresh();
        }

        $baru = Jadwal::create($data);
        $this->audit->log('jadwal_dibuat', $baru, $data, $actor);

        return $baru;
    }

    public function hapus(User $actor, Jadwal $jadwal): void
    {
        $data = $jadwal->only(['kode_mk', 'nidn', 'kode_kls', 'id_semester', 'hari', 'jam_mulai', 'jam_selesai']);
        $jadwal->delete();
        $this->audit->log('jadwal_dihapus', null, $data, $actor);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function cekBentrok(array $data, ?int $abaikanId): void
    {
        $query = Jadwal::query()
            ->where('id_semester', $data['id_semester'])
            ->where('hari', $data['hari'])
            ->where('jam_mulai', '<', $data['jam_selesai'])
            ->where('jam_selesai', '>', $data['jam_mulai'])
            ->when($abaikanId, fn ($q) => $q->where('id_jdwl', '!=', $abaikanId));

        if ((clone $query)->where('id_ruang', $data['id_ruang'])->exists()) {
            throw ValidationException::withMessages(['id_ruang' => 'Ruangan sudah dipakai pada hari dan jam tersebut.']);
        }

        if ((clone $query)->where('nidn', $data['nidn'])->exists()) {
            throw ValidationException::withMessages(['nidn' => 'Dosen sudah memiliki jadwal mengajar pada hari dan jam tersebut.']);
        }

        if ((clone $query)->where('kode_kls', $data['kode_kls'])->exists()) {
            throw ValidationException::withMessages(['kode_kls' => 'Kelas sudah memiliki jadwal pada hari dan jam tersebut.']);
        }
    }
}
