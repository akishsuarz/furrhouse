<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CheckIn extends Model
{
    protected $fillable = ['pet_id', 'appointment_id', 'checked_in_at'];

    protected function casts(): array
    {
        return ['checked_in_at' => 'datetime'];
    }

    public function pet() { return $this->belongsTo(Pet::class); }
    public function appointment() { return $this->belongsTo(Appointment::class); }
}
