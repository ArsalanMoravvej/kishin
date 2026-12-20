<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Domains\Ship\Models\ParentAuthenticatable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'phone'])]
#[Hidden(['password', 'remember_token', 'verification_code_hash', 'verification_code_sent_at', 'verification_code_expires_at'])]
class User extends ParentAuthenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public function discardVerificationCode(): void
    {
        // A delayed delivery failure must not invalidate a newer code.
        $this->newQuery()->whereKey($this->getKey())
            ->where('verification_code_hash', $this->verification_code_hash)
            ->update([
                'verification_code_hash' => null,
                'verification_code_sent_at' => null,
                'verification_code_expires_at' => null,
            ]);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'verification_code_sent_at' => 'datetime',
            'verification_code_expires_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
