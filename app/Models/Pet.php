<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pet extends Model
{
    protected $fillable = [
        'owner_id', 'is_guest', 'guest_owner_name', 'guest_owner_contact',
        'pet_name', 'species', 'breed', 'color', 'photo_path',
        'sex', 'birthdate', 'weight', 'past_diseases', 'rfid_serial', 'qr_uuid',
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function appointments() { return $this->hasMany(Appointment::class); }
    public function medicalRecords() { return $this->hasMany(MedicalRecord::class); }
    public function vaccinations() { return $this->hasMany(Vaccination::class); }
    public function checkIns() { return $this->hasMany(CheckIn::class); }

    public function hasQr(): bool
    {
        return !empty($this->rfid_serial) && !empty($this->qr_uuid);
    }

    // Falls back to guest fields when there's no registered owner account.
    public function getOwnerNameAttribute(): string
    {
        return $this->owner->full_name ?? $this->guest_owner_name ?? 'Unknown';
    }

    public function getOwnerContactAttribute(): ?string
    {
        return $this->owner->contact_number ?? $this->guest_owner_contact;
    }

    public function getAgeAttribute(): ?string
    {
        if (!$this->birthdate) return null;
        return \Carbon\Carbon::parse($this->birthdate)->age . ' years old';
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/' . $this->photo_path) : null;
    }
}
