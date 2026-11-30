<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\PreConsultation;
use App\Services\GeminiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

class PreConsultController extends Controller
{
    // If the owner types any of these, it is treated as an emergency
    // straight away, without waiting for the AI.
    private const EMERGENCY_PHRASES = [
        'seizure', 'convulsion', 'unconscious', 'collaps', 'not breathing',
        "can't breathe", 'cannot breathe', 'difficulty breathing', 'trouble breathing',
        'hit by a car', 'hit by car', 'poison', 'hirap huminga', 'nabangga', 'nalason',
    ];

    public function create()
    {
        $pets = Auth::user()->pets;

        // Build { species => [symptom, symptom, ...] } for every common
        // species, so the checklist fallback works without a round trip.
        $symptomsBySpecies = [];
        foreach (PreConsultation::COMMON_SPECIES as $species) {
            $symptomsBySpecies[$species] = PreConsultation::symptomOptionsFor($species);
        }

        return view('client.pre_consult', [
            'pets' => $pets,
            'commonSpecies' => PreConsultation::COMMON_SPECIES,
            'symptomsBySpecies' => $symptomsBySpecies,
        ]);
    }

    // Called via fetch() from the chat. Handles:
    //  - "message"                 -> a pet-health or clinic question, AI answer
    //  - "description" (typed)     -> AI screening of what the owner wrote
    //  - "symptoms" (checklist)    -> fallback screening (AI first, rules if AI is down)
    public function chat(Request $request, GeminiService $ai)
    {
        // Protects the free API quota: max 10 AI requests per minute per client.
        $allowed = RateLimiter::attempt('furrhouse-ai:' . Auth::id(), 10, fn () => true, 60);
        if (!$allowed) {
            return response()->json([
                'error' => "You're sending messages quickly. Please wait a moment and try again.",
            ], 429);
        }

        // ---- Free-text question (with the last few turns for context) ----
        if ($request->filled('message')) {
            $request->validate([
                'message' => ['required', 'string', 'max:500'],
                'history' => ['nullable', 'array', 'max:8'],
                'history.*.role' => ['required_with:history', 'in:user,model'],
                'history.*.text' => ['required_with:history', 'string', 'max:1500'],
            ]);

            $reply = $ai->answerQuestion(
                $request->input('message'),
                $request->input('history', [])
            );

            return response()->json([
                'reply' => $reply ?? "Sorry, I can't answer that right now. Please use the quick buttons below or ask the front desk.",
            ]);
        }

        // ---- Symptom check ----
        $data = $request->validate([
            'pet_id' => ['required', 'integer'],
            'species' => ['required', 'string'],
            'symptoms' => ['nullable', 'array'],
            'symptoms.*' => ['string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        // The pet must belong to the logged-in client.
        $pet = Auth::user()->pets()->findOrFail($data['pet_id']);

        $symptoms = array_values(array_unique($data['symptoms'] ?? []));
        $description = trim((string) ($data['description'] ?? '')) ?: null;

        if (empty($symptoms) && !$description) {
            return response()->json(['error' => 'Please tell me the symptoms you have noticed.'], 422);
        }

        if (empty($symptoms)) {
            return $this->typedCheck($pet, $data['species'], $description, $ai);
        }

        $notes = trim((string) ($data['notes'] ?? '')) ?: null;
        return $this->checklistCheck($pet, $data['species'], $symptoms, $notes, $ai);
    }

    // The owner typed what they noticed.
    private function typedCheck(Pet $pet, string $species, string $description, GeminiService $ai)
    {
        $lower = mb_strtolower($description);
        foreach (self::EMERGENCY_PHRASES as $phrase) {
            if (str_contains($lower, $phrase)) {
                return $this->saveAndRespond($pet, 'Owner described: ' . $description, $this->emergencyResult());
            }
        }

        $aiResult = $ai->assessSymptoms($this->petCase($pet, $species) + [
            'owner_description' => $description,
        ]);

        if (!$aiResult) {
            // AI is down, not set up, or rate limited: the chat switches
            // to the clickable checklist.
            return response()->json(['ai_unavailable' => true]);
        }

        return $this->saveAndRespond($pet, 'Owner described: ' . $description, $this->fromAi($aiResult));
    }

    // The owner picked symptoms from the checklist (the fallback path).
    private function checklistCheck(Pet $pet, string $species, array $symptoms, ?string $notes, GeminiService $ai)
    {
        // Rule-based result: emergency gate, safety floor, and fallback.
        $rule = PreConsultation::assess($species, $symptoms);
        $result = $rule + ['summary' => null, 'source' => 'rules'];

        $isEmergency = !empty(array_intersect(PreConsultation::EMERGENCY_SYMPTOMS, $symptoms));

        if (!$isEmergency) {
            $aiResult = $ai->assessSymptoms($this->petCase($pet, $species) + [
                'symptoms' => $symptoms,
                'owner_notes' => $notes,
            ]);

            if ($aiResult) {
                $result = $this->fromAi($aiResult, $rule);
            }
        }

        $text = implode(', ', $symptoms) . ($notes ? ' | Owner notes: ' . $notes : '');
        return $this->saveAndRespond($pet, $text, $result);
    }

    // Only non-identifying details are sent to the AI: never names or contacts.
    private function petCase(Pet $pet, string $species): array
    {
        return [
            'species' => $species,
            'breed' => $pet->breed,
            'sex' => $pet->sex,
            'age' => $pet->age,
            'weight_kg' => $pet->weight,
        ];
    }

    private function fromAi(array $ai, ?array $rule = null): array
    {
        $rank = ['Low' => 1, 'Medium' => 2, 'High' => 3];

        // Safety floor: never go lower than the rule-based urgency.
        $ruleHigher = $rule && $rank[$rule['urgency']] > $rank[$ai['urgency']];

        return [
            'urgency' => $ruleHigher ? $rule['urgency'] : $ai['urgency'],
            'top_condition' => $ai['top_condition'],
            'other_possible' => $ai['other_possible'],
            'message' => $ai['top_condition'] ? null : "Those symptoms didn't clearly match a specific condition.",
            'summary' => $ai['summary'],
            'suggested_action' => $ruleHigher ? $rule['suggested_action'] : $ai['suggested_action'],
            'source' => 'ai',
        ];
    }

    private function emergencyResult(): array
    {
        return [
            'urgency' => 'High',
            'top_condition' => null,
            'other_possible' => [],
            'message' => 'This could be a medical emergency.',
            'summary' => null,
            'suggested_action' => 'Please call the clinic or come in immediately — do not wait for an appointment slot.',
            'source' => 'rules',
        ];
    }

    // Saves what the vet will see in the pet's record, then answers the chat.
    private function saveAndRespond(Pet $pet, string $symptomsText, array $result)
    {
        $stored = '';
        if ($result['top_condition']) {
            $stored = 'Possible: ' . $result['top_condition'];
            if (!empty($result['other_possible'])) {
                $stored .= ' (also: ' . implode(', ', $result['other_possible']) . ')';
            }
            $stored .= '. ';
        }
        $stored .= $result['suggested_action'];
        if ($result['source'] === 'ai') {
            $stored .= ' [AI-assisted]';
        }

        PreConsultation::create([
            'pet_id' => $pet->id,
            'client_id' => Auth::id(),
            'symptoms' => $symptomsText,
            'urgency_level' => $result['urgency'],
            'suggested_action' => $stored,
        ]);

        return response()->json($result);
    }
}