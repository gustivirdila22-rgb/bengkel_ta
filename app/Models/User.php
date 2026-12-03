<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Supplier;
use App\Models\Mekanik;

#[Fillable([
    'workshop_name',
    'name',
    'email',
    'phone',
    'password',
])]
#[Hidden([
    'password',
    'remember_token'
])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relasi Supplier
    public function suppliers(): HasMany
    {
        return $this->hasMany(Supplier::class);
    }

    // Relasi Mekanik
    public function mekaniks(): HasMany
    {
        return $this->hasMany(Mekanik::class);
    }
}
