<?php

namespace App\Http\Controllers\Cbt;

use App\Enums\StatusUjianCbt;
use App\Enums\TipeSoalCbt;
use App\Http\Controllers\Controller;
use App\Models\HasilUjianCbt;
use App\Models\JawabanCbt;
use App\Models\SoalCbt;
use App\Models\UjianCbt;
use App\Services\UjianCbtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HasilUjianController extends Controller
{
    public function __construct(private UjianCbtService $ujianService) {}

    public function kerjakan(Request $request, UjianCbt $ujian): RedirectResponse
    {
        $mahasiswa = $request->user()->mahasiswa;

        if (! $mahasiswa || ! $ujian->jadwal?->terdaftarUntuk($mahasiswa)) {
            abort(403, 'Anda tidak terdaftar pada mata kuliah ujian ini.');
        }

        if (! $ujian->soal()->exists()) {
            return back()->withErrors(['ujian' => 'Ujian belum memiliki soal.']);
        }

        $hasil = HasilUjianCbt::firstOrCreate(
            ['id_ujian' => $ujian->id_ujian, 'nim' => $mahasiswa->nim],
            ['status' => StatusUjianCbt::BelumMulai]
        );

        try {
            $this->ujianService->mulai($hasil);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('cbt.hasil.show', $hasil);
    }

    public function show(Request $request, HasilUjianCbt $hasil): View
    {
        Gate::authorize('view', $hasil);

        $user = $request->user();
        $pemilik = $user->mahasiswa !== null && $user->mahasiswa->nim === $hasil->nim;

        if ($pemilik && $hasil->status === StatusUjianCbt::SedangDikerjakan && ! $this->ujianService->masihMengerjakan($hasil)) {
            $this->ujianService->selesaikan($hasil);
            $hasil->refresh();
        }

        $hasil->load(['ujian.jadwal.mataKuliah', 'ujian.soal.opsi', 'jawaban']);

        if ($pemilik && $hasil->status === StatusUjianCbt::SedangDikerjakan) {
            $jawaban = $hasil->jawaban->keyBy('id_soal');

            return view('cbt.kerjakan', [
                'hasil' => $hasil,
                'ujian' => $hasil->ujian,
                'jawaban' => $jawaban,
                'batasWaktu' => $this->ujianService->batasWaktuKerja($hasil),
            ]);
        }

        return view('cbt.hasil', [
            'hasil' => $hasil,
            'ujian' => $hasil->ujian,
            'pemilik' => $pemilik,
        ]);
    }

    public function simpanJawaban(Request $request, HasilUjianCbt $hasil, SoalCbt $soal): RedirectResponse|JsonResponse
    {
        Gate::authorize('kerjakan', $hasil);

        abort_unless((int) $soal->id_ujian === (int) $hasil->id_ujian, 404);

        $data = $request->validate([
            'id_opsi' => ['nullable', 'integer', Rule::exists('opsi_soal', 'id_opsi')->where('id_soal', $soal->id_soal)],
            'jawaban_essay' => ['nullable', 'string'],
        ]);

        if ($soal->tipe === TipeSoalCbt::PilihanGanda && empty($data['id_opsi'])) {
            throw ValidationException::withMessages(['id_opsi' => 'Pilih salah satu opsi jawaban.']);
        }

        $jawaban = $this->ujianService->simpanJawaban(
            $hasil,
            $soal,
            isset($data['id_opsi']) ? (int) $data['id_opsi'] : null,
            $data['jawaban_essay'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'ok',
                'id_jawaban' => $jawaban->id_jawaban,
                'is_benar' => $jawaban->is_benar,
            ]);
        }

        return back()->with('status', 'Jawaban berhasil disimpan.');
    }

    public function selesai(Request $request, HasilUjianCbt $hasil): RedirectResponse
    {
        Gate::authorize('kerjakan', $hasil);

        $this->ujianService->selesaikan($hasil);

        return redirect()->route('cbt.hasil.show', $hasil)->with('status', 'Ujian selesai. Jawaban Anda telah tersimpan.');
    }

    public function nilaiEssay(Request $request, JawabanCbt $jawaban): RedirectResponse
    {
        $jawaban->loadMissing('hasil.ujian.jadwal', 'soal');
        Gate::authorize('nilai', $jawaban->hasil);

        $data = $request->validate([
            'skor' => ['required', 'numeric', 'min:0', 'max:'.$jawaban->soal->bobot],
        ]);

        $this->ujianService->nilaiEssay($request->user(), $jawaban, (float) $data['skor']);

        return back()->with('status', 'Skor jawaban essay berhasil disimpan.');
    }

    public function nilaiManual(Request $request, HasilUjianCbt $hasil): RedirectResponse
    {
        $hasil->loadMissing('ujian.jadwal');
        Gate::authorize('nilai', $hasil);

        $data = $request->validate([
            'skor' => ['required', 'numeric', 'min:0', 'max:100'],
        ]);

        $this->ujianService->nilaiManual($request->user(), $hasil, (float) $data['skor']);

        return back()->with('status', 'Skor akhir ujian berhasil disimpan.');
    }
}
