<?php

namespace App\Models;

use App\Enums\StatusPengerjaanKuis;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

#[Table('quiz_attempts')]
#[Fillable(['quiz_id', 'user_id', 'dimulai_at', 'selesai_at', 'skor', 'status'])]
class QuizAttempt extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dimulai_at' => 'datetime',
            'selesai_at' => 'datetime',
            'skor' => 'float',
            'status' => StatusPengerjaanKuis::class,
        ];
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class, 'quiz_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(QuizAnswer::class, 'attempt_id');
    }

    public function batasWaktu(): ?Carbon
    {
        if ($this->dimulai_at === null || $this->quiz === null) {
            return null;
        }

        return $this->dimulai_at->copy()->addMinutes($this->quiz->durasi_menit);
    }

    public function masihMengerjakan(): bool
    {
        if ($this->status !== StatusPengerjaanKuis::SedangDikerjakan) {
            return false;
        }

        $batas = $this->batasWaktu();

        return $batas !== null && now()->lte($batas);
    }
}
