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

    public const COMMON_SPECIES = ['Dog', 'Cat', 'Rabbit', 'Guinea Pig', 'Hamster', 'Bird'];

    public const EMERGENCY_SYMPTOMS = [
        'Difficulty breathing', 'Bleeding', 'Seizure', 'Unconscious', 'Hit by car',
    ];

    // Serious/infectious conditions where even a light symptom match should
    // still nudge urgency up, rather than waiting for 3+ matches like a
    // routine condition would need.
    public const HIGH_SEVERITY_CONDITIONS = [
        'Parvovirus', 'Canine distemper', 'Leptospirosis',
        'Feline leukemia virus (FeLV)', 'Feline infectious peritonitis (FIP)',
    ];

    /**
     * Per-species condition -> symptom checklist.
     * Sourced from veterinary references (Merck Veterinary Manual, VCA
     * Animal Hospitals, PetMD, AVMA, Cornell Feline Health Center) for the
     * specific conditions requested. This is a keyword-matching screener,
     * not a diagnostic tool — results are always framed as "possible" and
     * paired with vet-visit guidance.
     */
    public const SPECIES_CONDITIONS = [
        'Dog' => [
            'Ear infection (Otitis Externa)' => ['Head shaking', 'Scratching at ears', 'Ear odor or discharge', 'Redness/swelling in ear'],
            'Skin allergies / Dermatitis' => ['Itchy or red skin', 'Hair loss', 'Skin bumps or rash'],
            'Gastrointestinal upset' => ['Vomiting', 'Diarrhea', 'Loss of appetite', 'Lethargic'],
            'Dental disease' => ['Bad breath', 'Swollen or bleeding gums', 'Difficulty eating', 'Excessive drooling'],
            'Parvovirus' => ['Bloody diarrhea', 'Severe vomiting', 'Fever', 'Loss of appetite', 'Lethargic'],
            'Canine distemper' => ['Coughing', 'Nasal or eye discharge', 'Fever', 'Thickened paw pads', 'Seizure'],
            'Leptospirosis' => ['Increased thirst', 'Muscle pain or tenderness', 'Yellowing of skin or eyes (jaundice)', 'Fever', 'Vomiting'],
            'Kennel cough' => ['Dry hacking cough', 'Gagging or retching', 'Mild fever', 'Nasal discharge'],
        ],
        'Cat' => [
            'Lower urinary tract disease (FLUTD)' => ['Straining to urinate', 'Frequent urination', 'Blood in urine', 'Urinating outside litter box'],
            'Upper respiratory infection' => ['Sneezing', 'Nasal discharge', 'Eye discharge'],
            'Chronic kidney disease' => ['Increased thirst', 'Weight loss', 'Poor appetite', 'Lethargic'],
            'Dental disease / Tooth resorption' => ['Bad breath', 'Drooling', 'Difficulty eating', 'Pawing at mouth'],
            'Feline leukemia virus (FeLV)' => ['Poor coat condition', 'Recurring infections', 'Swollen lymph nodes', 'Pale gums', 'Weight loss'],
            'Feline infectious peritonitis (FIP)' => ['Fever', 'Distended or swollen abdomen', 'Weight loss', 'Lethargic'],
        ],
        'Rabbit' => [
            'Gastrointestinal stasis' => ['Reduced or no appetite', 'No fecal droppings', 'Bloated abdomen', 'Lethargic'],
            'Overgrown teeth' => ['Drooling', 'Dropping food while eating', 'Weight loss'],
            'Respiratory infection' => ['Sneezing', 'Nasal discharge', 'Eye discharge'],
        ],
        'Guinea Pig' => [
            'Vitamin C deficiency (scurvy)' => ['Rough coat', 'Swollen or painful joints', 'Bleeding gums', 'Slow wound healing'],
            'Respiratory infection' => ['Sneezing', 'Nasal discharge', 'Labored breathing'],
            'Pododermatitis (bumblefoot)' => ['Swollen or red feet', 'Limping', 'Sores on feet'],
        ],
        'Hamster' => [
            'Wet tail' => ['Watery diarrhea', 'Wet or matted fur near tail', 'Lethargic', 'Hunched posture'],
            'Cheek pouch impaction/infection' => ['Swollen cheek', 'Reluctance to eat'],
            'Respiratory infection' => ['Sneezing', 'Nasal or eye discharge', 'Wheezing or labored breathing'],
        ],
        'Bird' => [
            'Respiratory infection/distress' => ['Labored breathing', 'Tail bobbing while breathing', 'Nasal discharge', 'Sneezing'],
            'Egg binding' => ['Straining with no egg produced', 'Fluffed up and lethargic', 'Sitting at bottom of cage'],
            'Nutritional deficiency' => ['Poor feather quality', 'Sore feet', 'Increased drinking or urination'],
            'Feather plucking' => ['Feathers missing or bald patches', 'Skin irritation'],
        ],
    ];

    public static function symptomOptionsFor(string $species): array
    {
        $conditions = self::SPECIES_CONDITIONS[$species] ?? [];
        $all = [];
        foreach ($conditions as $symptomList) {
            $all = array_merge($all, $symptomList);
        }
        return array_values(array_unique(array_merge($all, self::EMERGENCY_SYMPTOMS)));
    }

    public static function assess(string $species, array $symptoms): array
    {
        foreach (self::EMERGENCY_SYMPTOMS as $emergency) {
            if (in_array($emergency, $symptoms)) {
                return [
                    'urgency' => 'High',
                    'top_condition' => null,
                    'other_possible' => [],
                    'message' => 'This combination can indicate a medical emergency.',
                    'suggested_action' => 'Please call the clinic or come in immediately — do not wait for an appointment slot.',
                ];
            }
        }

        $conditions = self::SPECIES_CONDITIONS[$species] ?? [];
        $scores = [];

        foreach ($conditions as $name => $checklist) {
            $matched = count(array_intersect($symptoms, $checklist));
            if ($matched > 0) {
                $scores[$name] = ['matched' => $matched, 'total' => count($checklist)];
            }
        }

        if (empty($scores)) {
            return [
                'urgency' => 'Low',
                'top_condition' => null,
                'other_possible' => [],
                'message' => "Those symptoms didn't clearly match a specific pattern in our system.",
                'suggested_action' => 'A vet visit is the safest way to get a proper look — book a routine appointment if your pet seems otherwise okay.',
            ];
        }

        uasort($scores, function ($a, $b) {
            return $b['matched'] <=> $a['matched'] ?: ($b['matched'] / $b['total']) <=> ($a['matched'] / $a['total']);
        });

        $ranked = array_keys($scores);
        $top = $ranked[0];
        $others = array_slice($ranked, 1, 2);

        $isHighSeverity = in_array($top, self::HIGH_SEVERITY_CONDITIONS);

        if ($isHighSeverity) {
            $urgency = $scores[$top]['matched'] >= 3 ? 'High' : 'Medium';
        } else {
            $urgency = $scores[$top]['matched'] >= 3 ? 'Medium' : 'Low';
        }

        $action = match ($urgency) {
            'High' => 'Please call the clinic or come in as soon as possible — these symptoms together warrant prompt evaluation.',
            'Medium' => 'We recommend booking an appointment within the next 24-48 hours.',
            default => 'Monitor at home for now. Book a routine appointment if symptoms continue or worsen.',
        };

        return [
            'urgency' => $urgency,
            'top_condition' => $top,
            'other_possible' => $others,
            'message' => null,
            'suggested_action' => $action,
        ];
    }
}
