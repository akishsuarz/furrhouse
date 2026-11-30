<?php

namespace App\Models;

use App\Support\NameSearch;
use Illuminate\Database\Eloquent\Model;

class Pet extends Model
{
    // Size options shown when registering a pet (bands are by weight).
    public const SIZES = [
        'small' => 'Small (under 10 kg)',
        'medium' => 'Medium (10–25 kg)',
        'large' => 'Large (25–40 kg)',
        'extra_large' => 'Extra Large (over 40 kg)',
    ];

    public const SIZE_NAMES = [
        'small' => 'Small',
        'medium' => 'Medium',
        'large' => 'Large',
        'extra_large' => 'Extra Large',
    ];

    protected $fillable = [
        'owner_id', 'is_guest', 'guest_owner_last_name', 'guest_owner_first_name',
        'guest_owner_middle_name', 'guest_owner_contact',
        'pet_name', 'species', 'breed', 'color', 'photo_path',
        'sex', 'birthdate', 'weight', 'size', 'past_diseases', 'rfid_serial', 'qr_uuid',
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

    // Estimates a size from a weight in kg (null if the weight is unknown).
    public static function sizeFromWeight($kg): ?string
    {
        if ($kg === null || $kg === '' || (float) $kg <= 0) {
            return null;
        }

        $kg = (float) $kg;

        return $kg < 10 ? 'small' : ($kg < 25 ? 'medium' : ($kg < 40 ? 'large' : 'extra_large'));
    }

    // The size used for pricing: the one chosen at registration, otherwise estimated from the weight.
    public function getEffectiveSizeAttribute(): ?string
    {
        return $this->size ?: self::sizeFromWeight($this->weight);
    }

    public function getSizeLabelAttribute(): ?string
    {
        $size = $this->effective_size;

        return $size ? (self::SIZE_NAMES[$size] ?? null) : null;
    }

    // Walk-in owner name, built from the three guest_owner_* columns.
    public function getGuestOwnerFullNameAttribute(): ?string
    {
        if (!$this->guest_owner_first_name && !$this->guest_owner_last_name) return null;
        $mi = $this->guest_owner_middle_name ? ' ' . mb_substr($this->guest_owner_middle_name, 0, 1) . '.' : '';
        return trim("{$this->guest_owner_first_name}{$mi} {$this->guest_owner_last_name}");
    }

    public function getGuestOwnerFormalNameAttribute(): ?string
    {
        if (!$this->guest_owner_first_name && !$this->guest_owner_last_name) return null;
        $mi = $this->guest_owner_middle_name ? ' ' . mb_substr($this->guest_owner_middle_name, 0, 1) . '.' : '';
        return trim("{$this->guest_owner_last_name}, {$this->guest_owner_first_name}{$mi}");
    }

    // "Juan D. Dela Cruz" - falls back to the guest fields when there's no registered owner account.
    public function getOwnerNameAttribute(): string
    {
        return $this->owner?->full_name ?? $this->guest_owner_full_name ?? 'Unknown';
    }

    // "Dela Cruz, Juan D." - used in lists so owners are easy to scan by last name.
    public function getOwnerFormalNameAttribute(): string
    {
        return $this->owner?->formal_name ?? $this->guest_owner_formal_name ?? 'Unknown';
    }

    // ---------------------------------------------------------------
    // Search ("starts with": typing "bro" finds Brownie, Brown...)
    // ---------------------------------------------------------------

    // The pet's own NAME starts with the typed words.
    public function scopePetNameStartsWith($query, ?string $term)
    {
        return NameSearch::apply($query, ['pet_name'], $term);
    }

    // The walk-in owner's name starts with the typed words.
    public function scopeGuestOwnerMatches($query, ?string $term)
    {
        return NameSearch::apply($query, [
            'guest_owner_last_name', 'guest_owner_first_name', 'guest_owner_middle_name',
        ], $term);
    }

    // All pets that belong to the same walk-in owner as $pet.
    public function scopeSameGuestOwnerAs($query, Pet $pet)
    {
        return $query->where('is_guest', true)
            ->where('guest_owner_last_name', $pet->guest_owner_last_name)
            ->where('guest_owner_first_name', $pet->guest_owner_first_name)
            ->when(
                $pet->guest_owner_middle_name,
                fn ($q, $mn) => $q->where('guest_owner_middle_name', $mn),
                fn ($q) => $q->whereNull('guest_owner_middle_name')
            )
            ->when(
                $pet->guest_owner_contact,
                fn ($q, $c) => $q->where('guest_owner_contact', $c),
                fn ($q) => $q->whereNull('guest_owner_contact')
            );
    }

    /**
     * One search for pet name AND owner name (registered or walk-in).
     * Every typed word must START a word in the pet name or the owner's
     * name, so "bro", "dela cru" or "cruz, ju" all work.
     */
    public function scopeSearchPetOrOwner($query, ?string $term)
    {
        foreach (NameSearch::words($term) as $word) {
            $escaped = NameSearch::escape($word);

            $query->where(function ($q) use ($escaped) {
                NameSearch::orWordStart($q, [
                    'pet_name', 'guest_owner_last_name', 'guest_owner_first_name', 'guest_owner_middle_name',
                ], $escaped);

                $q->orWhereHas('owner', function ($o) use ($escaped) {
                    $o->where(fn ($n) => NameSearch::orWordStart($n, ['last_name', 'first_name', 'middle_name'], $escaped));
                });
            });
        }

        return $query;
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