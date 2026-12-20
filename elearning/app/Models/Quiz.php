<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('quizzes')]
#[Fillable([
    'course_id',
    'created_by',
    'judul',
    'deskripsi',
    'mulai_at',
    'berakhir_at',
    'durasi_menit',
])]
class Quiz extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mulai_at' => 'datetime',
            'berakhir_at' => 'datetime',
            'durasi_menit' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class, 'quiz_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class, 'quiz_id');
    }

    public function sudahDimulai(): bool
    {
        return $this->mulai_at === null || now()->gte($this->mulai_at);
    }

    public function sudahBerakhir(): bool
    {
        return $this->berakhir_at !== null && now()->gt($this->berakhir_at);
    }

    public function totalBobot(): float
    {
        return (float) $this->questions->sum('bobot');
    }
}
