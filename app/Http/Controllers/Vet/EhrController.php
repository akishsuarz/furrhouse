<?php

namespace App\Http\Controllers\Vet;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\Pet;
use App\Services\IdexxBridge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EhrController extends Controller
{
    public function show(Request $request)
    {
        $pet = null;
        $records = collect();

        if ($request->filled('pet_id')) {
            $pet = Pet::with('owner')->findOrFail($request->pet_id);
            $records = MedicalRecord::where('pet_id', $pet->id)
                ->orderByDesc('record_date')->get();
        } elseif ($request->filled('search')) {
            $pet = Pet::where('pet_name', 'like', '%' . $request->search . '%')->first();
            if ($pet) {
                $records = MedicalRecord::where('pet_id', $pet->id)
                    ->orderByDesc('record_date')->get();
            }
        }

        return view('vet.ehr', [
            'pet' => $pet,
            'records' => $records,
            'appointment_id' => $request->appointment_id,
        ]);
    }

    public function store(Request $request, IdexxBridge $bridge)
    {
        $data = $request->validate([
            'pet_id' => ['required', 'exists:pets,id'],
            'appointment_id' => ['nullable', 'exists:appointments,id'],
            'diagnosis' => ['nullable', 'string'],
            'treatment' => ['nullable', 'string'],
            'prescription' => ['nullable', 'string'],
            'vaccination' => ['nullable', 'string'],
            'record_date' => ['required', 'date'],
        ]);

        $data['vet_id'] = Auth::id();
        $record = MedicalRecord::create($data);

        // Push this record through the IDEXX bridge simulation
        // (see app/Services/IdexxBridge.php for the "how this becomes real" notes).
        $bridge->exportMedicalRecord($record->load('pet'));

        return back()->with('success', 'Record saved and sent to IDEXX bridge.');
    }
}
