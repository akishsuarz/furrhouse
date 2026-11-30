<?php

namespace App\Models;

use App\Models\Concerns\HasSplitName;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use Notifiable, MustVerifyEmailTrait, HasSplitName;

    protected $fillable = [
        'last_name', 'first_name', 'middle_name', 'username', 'email', 'password', 'role',
        'is_active', 'contact_number', 'address',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function pets()
    {
        return $this->hasMany(Pet::class, 'owner_id');
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isVet(): bool { return $this->role === 'vet'; }
    public function isFrontDesk(): bool { return $this->role === 'frontdesk'; }
    public function isGroomer(): bool { return $this->role === 'groomer'; }
    public function isClient(): bool { return $this->role === 'client'; }
}