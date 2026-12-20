<?php

namespace App\Models;

use App\Enums\TipeSoal;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('quiz_questions')]
#[Fillable(['quiz_id', 'pertanyaan', 'tipe', 'bobot', 'urutan'])]
class QuizQuestion extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipe' => TipeSoal::class,
            'bobot' => 'float',
            'urutan' => 'integer',
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class, 'quiz_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(QuizQuestionOption::class, 'question_id')->orderBy('label');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class, 'question_id');
    }

    public function jawabanBenar(): ?QuizQuestionOption
    {
        return $this->options->firstWhere('is_benar', true);
    }
}
