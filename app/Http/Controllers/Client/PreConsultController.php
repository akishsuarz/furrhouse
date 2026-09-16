<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\PreConsultation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PreConsultController extends Controller
{
    public function create()
    {
        $pets = Auth::user()->pets;

        // Build { species => [symptom, symptom, ...] } for every common
        // species, so the chat can show the right checklist client-side
        // without a round trip.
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

    // Called via fetch() once the client taps "That's all" in the chat.
    public function chat(Request $request)
    {
        $data = $request->validate([
            'pet_id' => ['required', 'exists:pets,id'],
            'species' => ['required', 'string'],
            'symptoms' => ['required', 'array', 'min:1'],
            'symptoms.*' => ['string'],
        ]);

        $result = PreConsultation::assess($data['species'], $data['symptoms']);

        PreConsultation::create([
            'pet_id' => $data['pet_id'],
            'client_id' => Auth::id(),
            'symptoms' => implode(', ', $data['symptoms']),
            'urgency_level' => $result['urgency'],
            'suggested_action' => $result['suggested_action'],
        ]);

        return response()->json($result);
    }
}
