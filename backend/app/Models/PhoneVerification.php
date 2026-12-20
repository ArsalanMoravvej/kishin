<?php

namespace App\Models;

use App\Domains\Ship\Models\ParentModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $sent_at
 * @property Carbon $expires_at
 */
#[Fillable(['phone', 'code_hash', 'sent_at', 'expires_at'])]
#[Hidden(['code_hash'])]
final class PhoneVerification extends ParentModel
{
    use Notifiable;

    protected $primaryKey = 'phone';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    /** @return array<string,string> */
    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'expires_at' => 'datetime'];
    }
}
