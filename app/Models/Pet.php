<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Pet extends Model
{
    protected $fillable = [
        'owner_id', 'pet_name', 'species', 'breed', 'sex', 'birthdate',
        'rfid_serial', 'qr_uuid',
    ];

    protected static function booted()
    {
        // Every pet gets a random UUID the moment it's created.
        // This is what the public QR code link points to, e.g.
        // clinic.com/pet/9b1f2e3a-....  It's unguessable, unlike an
        // incrementing ID (clinic.com/pet/67).
        static::creating(function ($pet) {
            if (empty($pet->qr_uuid)) {
                $pet->qr_uuid = (string) Str::uuid();
            }
        });
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }

    public function medicalRecords()
    {
        return $this->hasMany(MedicalRecord::class);
    }
}
