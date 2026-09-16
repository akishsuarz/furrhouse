<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Billing;
use App\Models\Pet;
use Illuminate\Http\Request;

class RecordsController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');

        $pets = Pet::with('owner')
            ->withCount('medicalRecords')
            ->when($search, function ($q) use ($search) {
                $q->where('pet_name', 'like', "%{$search}%")
                    ->orWhere('guest_owner_name', 'like', "%{$search}%")
                    ->orWhereHas('owner', fn ($oq) => $oq->where('full_name', 'like', "%{$search}%"));
            })
            ->orderBy('pet_name')
            ->get();

        return view('admin.records', compact('pets', 'search'));
    }

    // Full detail for one pet - only loaded when actually clicked,
    // instead of rendering every pet's entire history on one long page.
    public function show(Pet $pet)
    {
        $pet->load([
            'owner',
            'medicalRecords' => fn ($q) => $q->orderByDesc('record_date'),
            'medicalRecords.vet',
            'vaccinations',
            'appointments' => fn ($q) => $q->orderByDesc('appointment_date'),
            'appointments.vet',
        ]);

        $billings = Billing::whereHas('appointment', fn ($q) => $q->where('pet_id', $pet->id))
            ->with('appointment')
            ->orderByDesc('created_at')
            ->get();

        return view('admin.records_detail', compact('pet', 'billings'));
    }
}
