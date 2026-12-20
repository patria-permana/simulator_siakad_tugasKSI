<?php

namespace App\Http\Controllers\Concerns;

use App\Exceptions\SiakadUnauthenticatedException;
use App\Models\Course;
use App\Services\CourseContextService;
use Illuminate\Http\Request;

trait ResolvesCourseContext
{
    /**
     * Validasi akses pengguna ke jadwal SIAKAD melalui API dan sinkronkan
     * cermin mata kuliah di E-Learning.
     *
     * @return array{course: Course, detail: array<string, mixed>, can_manage: bool, is_peserta: bool}
     */
    private function courseContext(Request $request, int $jadwalId): array
    {
        $token = (string) $request->session()->get('siakad_token', '');

        if ($token === '') {
            throw new SiakadUnauthenticatedException(
                'Sesi SIAKAD tidak ditemukan. Silakan masuk kembali melalui SIAKAD.'
            );
        }

        return app(CourseContextService::class)->resolve($token, $jadwalId);
    }

    private function siakadToken(Request $request): string
    {
        $token = (string) $request->session()->get('siakad_token', '');

        if ($token === '') {
            throw new SiakadUnauthenticatedException(
                'Sesi SIAKAD tidak ditemukan. Silakan masuk kembali melalui SIAKAD.'
            );
        }

        return $token;
    }
}
