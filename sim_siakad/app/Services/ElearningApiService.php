<?php

namespace App\Services;

use App\Enums\StatusAccKrs;
use App\Models\Jadwal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ElearningApiService
{
    /**
     * Daftar jadwal yang boleh diakses pengguna.
     *
     * - super_admin, admin_akademik, pimpinan: seluruh jadwal
     * - admin_prodi, kaprodi, ketua_jurusan: jadwal pada prodi yang menjadi cakupannya
     * - dosen: jadwal yang diampu
     * - mahasiswa: jadwal dari KRS yang sudah disetujui
     *
     * @return Collection<int, Jadwal>
     */
    public function daftarJadwal(User $user): Collection
    {
        $query = Jadwal::query()
            ->with(['mataKuliah.prodi', 'dosen', 'kelas', 'semester', 'ruangan'])
            ->withCount([
                'krsDetail as jumlah_peserta' => fn (Builder $query) => $query->whereHas(
                    'krs',
                    fn (Builder $krs) => $krs->where('status_acc', StatusAccKrs::Disetujui),
                ),
            ]);

        if ($user->hasGlobalAccess()) {
            return $this->urutkan($query)->get();
        }

        $prodiIds = $user->accessibleProdiIds();
        $nidn = $user->dosen?->nidn;
        $nim = $user->mahasiswa?->nim;

        if ($prodiIds === [] && $nidn === null && $nim === null) {
            return new Collection;
        }

        $query->where(function (Builder $query) use ($prodiIds, $nidn, $nim): void {
            if ($prodiIds !== []) {
                $query->orWhereHas('mataKuliah', fn (Builder $mk) => $mk->whereIn('id_prodi', $prodiIds));
            }

            if ($nidn !== null) {
                $query->orWhere('nidn', $nidn);
            }

            if ($nim !== null) {
                $query->orWhereHas('krsDetail.krs', fn (Builder $krs) => $krs
                    ->where('nim', $nim)
                    ->where('status_acc', StatusAccKrs::Disetujui));
            }
        });

        return $this->urutkan($query)->get();
    }

    public function bisaMelihat(User $user, Jadwal $jadwal): bool
    {
        if ($user->hasGlobalAccess()) {
            return true;
        }

        if ($user->dosen !== null && $jadwal->nidn === $user->dosen->nidn) {
            return true;
        }

        if ($jadwal->mataKuliah !== null && $user->canAccessProdi($jadwal->mataKuliah->id_prodi)) {
            return true;
        }

        return $user->mahasiswa !== null && $jadwal->terdaftarUntuk($user->mahasiswa);
    }

    public function bisaMengelola(User $user, Jadwal $jadwal): bool
    {
        return $user->hasRole('super_admin') || $jadwal->isDiampuOleh($user);
    }

    /**
     * @return array<string, mixed>
     */
    public function ringkas(Jadwal $jadwal, User $user): array
    {
        $jumlahPeserta = $jadwal->jumlah_peserta;

        if ($jumlahPeserta === null) {
            $jumlahPeserta = $jadwal->krsDetail()
                ->whereHas('krs', fn (Builder $krs) => $krs->where('status_acc', StatusAccKrs::Disetujui))
                ->count();
        }

        return [
            'id_jdwl' => $jadwal->id_jdwl,
            'kode_mk' => $jadwal->kode_mk,
            'nama_mk' => $jadwal->mataKuliah?->nama_mk,
            'sks' => (int) ($jadwal->mataKuliah?->sks ?? 0),
            'semester_kurikulum' => (int) ($jadwal->mataKuliah?->semester_kurikulum ?? 0),
            'prodi' => $jadwal->mataKuliah?->prodi ? [
                'id_prodi' => $jadwal->mataKuliah->prodi->id_prodi,
                'kode_prodi' => $jadwal->mataKuliah->prodi->kode_prodi,
                'nama_prodi' => $jadwal->mataKuliah->prodi->nama_prodi,
            ] : null,
            'kelas' => $jadwal->kelas ? [
                'kode_kls' => $jadwal->kelas->kode_kls,
                'nama_kelas' => $jadwal->kelas->nama_kelas,
            ] : null,
            'dosen' => $jadwal->dosen ? [
                'nidn' => $jadwal->dosen->nidn,
                'nama' => $jadwal->dosen->nama,
                'nama_lengkap' => $jadwal->dosen->nama_lengkap,
            ] : null,
            'semester' => $jadwal->semester ? [
                'id_semester' => $jadwal->semester->id_semester,
                'kode_periode' => $jadwal->semester->kode_periode,
                'nama_semester' => $jadwal->semester->nama_semester,
                'is_active' => $jadwal->semester->is_active,
            ] : null,
            'hari' => $jadwal->hari?->value,
            'jam_mulai' => $jadwal->jam_mulai ? substr((string) $jadwal->jam_mulai, 0, 5) : null,
            'jam_selesai' => $jadwal->jam_selesai ? substr((string) $jadwal->jam_selesai, 0, 5) : null,
            'jenis' => $jadwal->jenis?->value,
            'ruangan' => $jadwal->ruangan ? [
                'kode_ruang' => $jadwal->ruangan->kode_ruang,
                'nama_ruang' => $jadwal->ruangan->nama_ruang,
            ] : null,
            'deskripsi' => $jadwal->materi_ringkas,
            'jumlah_peserta' => (int) $jumlahPeserta,
            'can_manage' => $this->bisaMengelola($user, $jadwal),
            'is_peserta' => $user->mahasiswa !== null && $jadwal->terdaftarUntuk($user->mahasiswa),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Jadwal $jadwal, User $user): array
    {
        $jadwal->loadMissing(['mataKuliah.prodi', 'dosen', 'kelas', 'semester', 'ruangan']);

        $peserta = $jadwal->mahasiswaTerdaftar()->load('prodi')->map(fn ($mahasiswa): array => [
            'nim' => $mahasiswa->nim,
            'nama' => $mahasiswa->nama,
            'angkatan' => (int) $mahasiswa->angkatan,
            'status_mhs' => $mahasiswa->status_mhs?->value,
            'prodi' => $mahasiswa->prodi ? [
                'id_prodi' => $mahasiswa->prodi->id_prodi,
                'kode_prodi' => $mahasiswa->prodi->kode_prodi,
                'nama_prodi' => $mahasiswa->prodi->nama_prodi,
            ] : null,
        ])->values()->all();

        $data = $this->ringkas($jadwal, $user);
        $data['jumlah_peserta'] = count($peserta);
        $data['peserta'] = $peserta;

        return $data;
    }

    /**
     * @param  Builder<Jadwal>  $query
     * @return Builder<Jadwal>
     */
    private function urutkan(Builder $query): Builder
    {
        return $query
            ->orderByDesc('id_semester')
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->orderBy('jam_mulai');
    }
}
