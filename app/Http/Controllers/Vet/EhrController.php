<?php

namespace App\Http\Controllers\Vet;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\Pet;
use App\Models\PreConsultation;
use App\Models\Vaccination;
use App\Services\IdexxBridge;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EhrController extends Controller
{
    public function show(Request $request)
    {
        $pet = null;
        $records = collect();
        $preConsultations = collect();

        if ($request->filled('pet_id')) {
            $pet = Pet::with(['owner', 'vaccinations'])->findOrFail($request->pet_id);
        } elseif ($request->filled('search')) {
            $pet = Pet::where('pet_name', 'like', '%' . $request->search . '%')->first();
            if ($pet) {
                $pet->load(['owner', 'vaccinations']);
            }
        }

        if ($pet) {
            $records = MedicalRecord::where('pet_id', $pet->id)
                ->orderByDesc('record_date')->get();

            // Only fetched/shown if the client has actually submitted one —
            // the view hides this section entirely when empty.
            $preConsultations = PreConsultation::where('pet_id', $pet->id)
                ->orderByDesc('created_at')->get();
        }

        return view('vet.ehr', [
            'pet' => $pet,
            'records' => $records,
            'preConsultations' => $preConsultations,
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

        $bridge->exportMedicalRecord($record->load('pet'));

        return back()->with('success', 'Record saved and sent to IDEXX bridge.');
    }

    public function storeVaccination(Request $request)
    {
        $data = $request->validate([
            'pet_id' => ['required', 'exists:pets,id'],
            'vaccine_name' => ['required', 'string'],
            'date_given' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:date_given'],
        ]);

        $data['vet_id'] = Auth::id();
        Vaccination::create($data);

        return back()->with('success', 'Vaccination recorded.');
    }
}
