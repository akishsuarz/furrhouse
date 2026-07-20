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
        return view('client.pre_consult', compact('pets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pet_id' => ['required', 'exists:pets,id'],
            'symptoms' => ['required', 'string'],
        ]);

        [$urgency, $suggestion] = PreConsultation::assessUrgency($data['symptoms']);

        $consult = PreConsultation::create([
            'pet_id' => $data['pet_id'],
            'client_id' => Auth::id(),
            'symptoms' => $data['symptoms'],
            'urgency_level' => $urgency,
            'suggested_action' => $suggestion,
        ]);

        return view('client.pre_consult_result', compact('consult'));
    }
}
