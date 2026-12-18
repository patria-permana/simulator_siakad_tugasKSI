<?php

namespace App\Http\Controllers\Cbt;

use App\Enums\TipeSoalCbt;
use App\Http\Controllers\Controller;
use App\Models\SoalCbt;
use App\Models\UjianCbt;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SoalController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function store(Request $request, UjianCbt $ujian): RedirectResponse
    {
        Gate::authorize('update', $ujian);

        $data = $this->validated($request);
        $opsi = $this->siapkanOpsi($data);

        $soal = DB::transaction(function () use ($ujian, $data, $opsi): SoalCbt {
            $soal = $ujian->soal()->create([
                'pertanyaan' => $data['pertanyaan'],
                'tipe' => TipeSoalCbt::from($data['tipe']),
                'bobot' => $data['bobot'],
                'urutan' => $data['urutan'] ?? ((int) $ujian->soal()->max('urutan') + 1),
            ]);

            foreach ($opsi as $label => $item) {
                $soal->opsi()->create([
                    'label' => $label,
                    'teks' => $item['teks'],
                    'is_benar' => $item['is_benar'],
                ]);
            }

            return $soal;
        });

        $this->audit->log('cbt_soal_dibuat', $soal, [
            'id_ujian' => $ujian->id_ujian,
            'tipe' => $soal->tipe->value,
            'bobot' => $soal->bobot,
        ], $request->user());

        return back()->with('status', 'Soal berhasil ditambahkan.');
    }

    public function update(Request $request, SoalCbt $soal): RedirectResponse
    {
        Gate::authorize('update', $soal->ujian);

        $data = $this->validated($request);
        $opsi = $this->siapkanOpsi($data);

        DB::transaction(function () use ($soal, $data, $opsi): void {
            $soal->update([
                'pertanyaan' => $data['pertanyaan'],
                'tipe' => TipeSoalCbt::from($data['tipe']),
                'bobot' => $data['bobot'],
                'urutan' => $data['urutan'] ?? $soal->urutan,
            ]);

            $soal->opsi()->delete();

            foreach ($opsi as $label => $item) {
                $soal->opsi()->create([
                    'label' => $label,
                    'teks' => $item['teks'],
                    'is_benar' => $item['is_benar'],
                ]);
            }
        });

        $this->audit->log('cbt_soal_diperbarui', $soal, [
            'id_ujian' => $soal->id_ujian,
            'tipe' => $soal->tipe->value,
        ], $request->user());

        return back()->with('status', 'Soal berhasil diperbarui.');
    }

    public function destroy(Request $request, SoalCbt $soal): RedirectResponse
    {
        Gate::authorize('update', $soal->ujian);

        if ($soal->jawaban()->exists()) {
            return back()->withErrors(['soal' => 'Soal sudah memiliki jawaban peserta sehingga tidak dapat dihapus.']);
        }

        $data = ['id_ujian' => $soal->id_ujian, 'pertanyaan' => $soal->pertanyaan];
        $soal->delete();

        $this->audit->log('cbt_soal_dihapus', null, $data, $request->user());

        return back()->with('status', 'Soal berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $isPilihanGanda = $request->input('tipe') === TipeSoalCbt::PilihanGanda->value;

        $rules = [
            'pertanyaan' => ['required', 'string'],
            'tipe' => ['required', Rule::enum(TipeSoalCbt::class)],
            'bobot' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:255'],
        ];

        if ($isPilihanGanda) {
            $rules['opsi'] = ['required', 'array', 'min:2', 'max:5'];
            $rules['opsi.*.teks'] = ['required', 'string', 'max:255'];
            $rules['opsi.*.is_benar'] = ['nullable', 'boolean'];
        } else {
            $rules['opsi'] = ['nullable', 'array'];
        }

        return $request->validate($rules, [
            'opsi.required' => 'Soal pilihan ganda wajib memiliki minimal dua opsi jawaban.',
            'opsi.min' => 'Soal pilihan ganda wajib memiliki minimal dua opsi jawaban.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, array{teks: string, is_benar: bool}>
     */
    private function siapkanOpsi(array $data): array
    {
        if ($data['tipe'] !== TipeSoalCbt::PilihanGanda->value) {
            return [];
        }

        $labels = ['A', 'B', 'C', 'D', 'E'];
        $hasil = [];
        $jumlahBenar = 0;
        $index = 0;

        foreach (array_values($data['opsi'] ?? []) as $opsi) {
            $benar = (bool) ($opsi['is_benar'] ?? false);
            $jumlahBenar += $benar ? 1 : 0;
            $hasil[$labels[$index]] = [
                'teks' => $opsi['teks'],
                'is_benar' => $benar,
            ];
            $index++;
        }

        if ($jumlahBenar !== 1) {
            throw ValidationException::withMessages([
                'opsi' => 'Soal pilihan ganda harus memiliki tepat satu jawaban benar.',
            ]);
        }

        return $hasil;
    }
}
