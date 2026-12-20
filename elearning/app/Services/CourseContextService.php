<?php

namespace App\Services;

use App\Exceptions\SiakadApiException;
use App\Models\Course;

class CourseContextService
{
    public function __construct(
        private SiakadClient $client,
        private CourseSynchronizer $synchronizer,
    ) {}

    /**
     * Ambil detail mata kuliah dari SIAKAD (sekaligus memvalidasi hak akses)
     * lalu sinkronkan cermin lokalnya.
     *
     * @return array{course: Course, detail: array<string, mixed>, can_manage: bool, is_peserta: bool}
     */
    public function resolve(string $token, int $jadwalId): array
    {
        $payload = $this->client->course($token, $jadwalId);
        $detail = $payload['data'] ?? null;

        if (! is_array($detail) || ! isset($detail['id_jdwl'])) {
            throw new SiakadApiException('Data mata kuliah dari SIAKAD tidak lengkap.');
        }

        $course = $this->synchronizer->sync($detail);

        return [
            'course' => $course,
            'detail' => $detail,
            'can_manage' => (bool) ($detail['can_manage'] ?? false),
            'is_peserta' => (bool) ($detail['is_peserta'] ?? false),
        ];
    }

    /**
     * @return array{course: Course, detail: array<string, mixed>, can_manage: bool, is_peserta: bool}
     */
    public function untukCourse(string $token, Course $course): array
    {
        return $this->resolve($token, $course->siakad_jadwal_id);
    }
}
