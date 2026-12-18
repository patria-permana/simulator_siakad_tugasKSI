<?php

namespace App\Models;

use App\Enums\TujuanOtp;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('otp_verifications')]
#[Fillable(['id_user', 'kode_otp', 'tujuan', 'expires_at', 'is_used'])]
class OtpVerification extends Model
{
    protected $primaryKey = 'id_otp';

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tujuan' => TujuanOtp::class,
            'expires_at' => 'datetime',
            'is_used' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }
}
