<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\Pet;
use Illuminate\Http\Request;

class RecordsController extends Controller
{
    // A compact, clickable list. The full record opens on its own page.
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));

        $pets = Pet::with('owner')
            ->withCount('medicalRecords')
            ->when($search !== '', fn ($q) => $q->searchPetOrOwner($search))
            ->orderBy('pet_name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.records', compact('pets', 'search'));
    }

    // Full detail for one pet - only loaded when actually clicked,
    // instead of rendering every pet's entire history on one long page.
    public function show(Pet $pet)
    {
        $pet->load([
            'owner',
            'medicalRecords' => fn ($q) => $q->orderByDesc('record_date')->orderByDesc('id'),
            'medicalRecords.vet',
            'medicalRecords.prescriptionItems',
            'vaccinations' => fn ($q) => $q->orderByDesc('date_given')->orderByDesc('id'),
            'appointments' => fn ($q) => $q->orderByDesc('appointment_date'),
            'appointments.vet',
        ]);

        // Bills and receipts of this pet (drafts are not shown).
        $billings = Billing::with(['billingItems'])
            ->where('pet_id', $pet->id)
            ->visibleToOwner()
            ->orderByDesc('id')
            ->get();

        // The newest record of each vaccine decides where it stands.
        $latestVaccineIds = $pet->vaccinations
            ->groupBy(fn ($v) => mb_strtolower($v->vaccine_name))
            ->map->first()
            ->pluck('id')
            ->all();

        return view('admin.records_detail', [
            'pet' => $pet,
            'billings' => $billings,
            'procedures' => BillingItem::proceduresForPet($pet->id),
            'latestVaccineIds' => $latestVaccineIds,
        ]);
    }
}