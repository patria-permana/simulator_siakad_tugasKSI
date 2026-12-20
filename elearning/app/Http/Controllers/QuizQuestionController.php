<?php

namespace App\Http\Controllers;

use App\Enums\TipeSoal;
use App\Http\Controllers\Concerns\ResolvesCourseContext;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QuizQuestionController extends Controller
{
    use ResolvesCourseContext;

    public function store(Request $request, Quiz $quiz): RedirectResponse
    {
        $quiz->loadMissing('course');
        $context = $this->courseContext($request, $quiz->course->siakad_jadwal_id);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat menambah soal kuis.');

        $this->normalisasiOpsiBenar($request);
        $data = $this->validated($request);
        $opsi = $this->siapkanOpsi($data);

        DB::transaction(function () use ($quiz, $data, $opsi): void {
            $soal = $quiz->questions()->create([
                'pertanyaan' => $data['pertanyaan'],
                'tipe' => TipeSoal::from($data['tipe']),
                'bobot' => $data['bobot'],
                'urutan' => $data['urutan'] ?? ((int) $quiz->questions()->max('urutan') + 1),
            ]);

            foreach ($opsi as $label => $item) {
                $soal->options()->create([
                    'label' => $label,
                    'teks' => $item['teks'],
                    'is_benar' => $item['is_benar'],
                ]);
            }
        });

        return back()->with('status', 'Soal berhasil ditambahkan.');
    }

    public function update(Request $request, QuizQuestion $question): RedirectResponse
    {
        $question->loadMissing('quiz.course');
        $context = $this->courseContext($request, $question->quiz->course->siakad_jadwal_id);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat mengubah soal kuis.');

        $this->normalisasiOpsiBenar($request);
        $data = $this->validated($request);
        $opsi = $this->siapkanOpsi($data);

        DB::transaction(function () use ($question, $data, $opsi): void {
            $question->update([
                'pertanyaan' => $data['pertanyaan'],
                'tipe' => TipeSoal::from($data['tipe']),
                'bobot' => $data['bobot'],
                'urutan' => $data['urutan'] ?? $question->urutan,
            ]);

            $question->options()->delete();

            foreach ($opsi as $label => $item) {
                $question->options()->create([
                    'label' => $label,
                    'teks' => $item['teks'],
                    'is_benar' => $item['is_benar'],
                ]);
            }
        });

        return back()->with('status', 'Soal berhasil diperbarui.');
    }

    public function destroy(Request $request, QuizQuestion $question): RedirectResponse
    {
        $question->loadMissing('quiz.course');
        $context = $this->courseContext($request, $question->quiz->course->siakad_jadwal_id);
        abort_unless($context['can_manage'], 403, 'Hanya dosen pengampu yang dapat menghapus soal kuis.');

        if ($question->answers()->exists()) {
            return back()->withErrors([
                'soal' => 'Soal sudah memiliki jawaban peserta sehingga tidak dapat dihapus.',
            ]);
        }

        $question->delete();

        return back()->with('status', 'Soal berhasil dihapus.');
    }

    /**
     * Dukung formulir yang mengirim indeks opsi benar melalui field benar_index.
     */
    private function normalisasiOpsiBenar(Request $request): void
    {
        if (! $request->has('benar_index') || ! is_array($request->input('opsi'))) {
            return;
        }

        $benarIndex = (int) $request->input('benar_index');
        $opsi = array_values((array) $request->input('opsi'));

        foreach ($opsi as $index => $item) {
            if (is_array($item)) {
                $item['is_benar'] = $index === $benarIndex;
                $opsi[$index] = $item;
            }
        }

        $request->merge(['opsi' => $opsi]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $isPilihanGanda = $request->input('tipe') === TipeSoal::PilihanGanda->value;

        $rules = [
            'pertanyaan' => ['required', 'string'],
            'tipe' => ['required', Rule::enum(TipeSoal::class)],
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
        if ($data['tipe'] !== TipeSoal::PilihanGanda->value) {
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
                'teks' => (string) $opsi['teks'],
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
