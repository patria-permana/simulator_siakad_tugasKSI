<?php

namespace App\Services;

use App\Models\Course;

class CourseSynchronizer
{
    /**
     * Simpan atau perbarui cermin mata kuliah dari payload API SIAKAD.
     *
     * @param  array<string, mixed>  $data
     */
    public function sync(array $data): Course
    {
        return Course::query()->updateOrCreate(
            ['siakad_jadwal_id' => (int) $data['id_jdwl']],
            [
                'kode_mk' => (string) $data['kode_mk'],
                'nama_mk' => (string) $data['nama_mk'],
                'sks' => (int) ($data['sks'] ?? 0),
                'nama_kelas' => $data['kelas']['nama_kelas'] ?? null,
                'nama_dosen' => $data['dosen']['nama_lengkap'] ?? $data['dosen']['nama'] ?? null,
                'nama_prodi' => $data['prodi']['nama_prodi'] ?? null,
                'nama_semester' => $data['semester']['nama_semester'] ?? null,
                'hari' => $data['hari'] ?? null,
                'jam_mulai' => $data['jam_mulai'] ?? null,
                'jam_selesai' => $data['jam_selesai'] ?? null,
                'ruangan' => $data['ruangan']['nama_ruang'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
            ],
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $daftar
     * @return array<int, Course>
     */
    public function syncMany(array $daftar): array
    {
        $hasil = [];

        foreach ($daftar as $item) {
            $course = $this->sync($item);
            $hasil[$course->siakad_jadwal_id] = $course;
        }

        return $hasil;
    }
}
