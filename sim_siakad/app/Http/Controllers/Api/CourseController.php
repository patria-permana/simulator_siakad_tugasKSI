<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Semester;
use App\Services\ElearningApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function __construct(private ElearningApiService $courses) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $semester = Semester::aktif();

        return response()->json([
            'data' => $this->courses->daftarJadwal($user)
                ->map(fn (Jadwal $jadwal): array => $this->courses->ringkas($jadwal, $user))
                ->values(),
            'semester_aktif' => $semester ? [
                'id_semester' => $semester->id_semester,
                'kode_periode' => $semester->kode_periode,
                'nama_semester' => $semester->nama_semester,
            ] : null,
        ]);
    }

    public function show(Request $request, Jadwal $jadwal): JsonResponse
    {
        $user = $request->user();

        if (! $this->courses->bisaMelihat($user, $jadwal)) {
            abort(403, 'Anda tidak memiliki akses ke mata kuliah ini.');
        }

        return response()->json([
            'data' => $this->courses->detail($jadwal, $user),
        ]);
    }
}
