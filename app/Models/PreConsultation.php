<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PreConsultation extends Model
{
    protected $fillable = [
        'pet_id', 'client_id', 'symptoms', 'urgency_level', 'suggested_action',
    ];

    public function pet() { return $this->belongsTo(Pet::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }

    // Very simple keyword-based triage. This is NOT medical AI —
    // it only routes clients toward "book now" vs "monitor at home",
    // matching the Q&A's note that automation here is administrative,
    // not diagnostic.
    public static function assessUrgency(string $symptoms): array
    {
        $text = strtolower($symptoms);
        $high = ['bleeding', 'seizure', 'unconscious', 'can\'t breathe', 'difficulty breathing', 'poison', 'hit by car'];
        $medium = ['vomiting', 'diarrhea', 'not eating', 'limping', 'fever'];

        foreach ($high as $kw) {
            if (str_contains($text, $kw)) {
                return ['High', 'This may be an emergency. Please call the clinic or visit immediately.'];
            }
        }
        foreach ($medium as $kw) {
            if (str_contains($text, $kw)) {
                return ['Medium', 'Please book an appointment within the next 24-48 hours.'];
            }
        }
        return ['Low', 'Monitor your pet at home. Book a routine appointment if symptoms persist.'];
    }
}
