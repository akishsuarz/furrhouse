<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'full_name', 'email', 'password', 'role', 'contact_number', 'address',
    ];

    protected $hidden = ['password', 'remember_token'];

    public function pets()
    {
        return $this->hasMany(Pet::class, 'owner_id');
    }

    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isVet(): bool { return $this->role === 'vet'; }
    public function isFrontDesk(): bool { return $this->role === 'frontdesk'; }
    public function isClient(): bool { return $this->role === 'client'; }
}
