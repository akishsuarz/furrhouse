<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Client\MyPetsController;
use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Services\DuplicateOwners;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Walk-in registration: a pet owner without a website account, with one or more pets.
class QuickVisitController extends Controller
{
    public function create()
    {
        // Latest walk-in pets, so the front desk can see the registration worked
        // and jump to "create online account" or "billing".
        $recentPets = Pet::where('is_guest', true)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('frontdesk.quick_visit', [
            'speciesOptions' => MyPetsController::SPECIES_OPTIONS,
            'recentPets' => $recentPets,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'consent' => ['accepted'],
            'owner_last_name' => ['required', 'string', 'max:50'],
            'owner_first_name' => ['required', 'string', 'max:50'],
            'owner_middle_name' => ['nullable', 'string', 'max:50'],
            'owner_contact' => ['nullable', 'string', 'max:30'],
            'pets' => ['required', 'array', 'min:1', 'max:10'],
            'pets.*.pet_name' => ['required', 'string', 'max:100'],
            'pets.*.species' => ['required', 'string', 'max:50'],
            'pets.*.species_other' => ['nullable', 'required_if:pets.*.species,Other', 'string', 'max:50'],
            'pets.*.size' => ['required', 'in:small,medium,large,extra_large'],
            'pets.*.weight' => ['nullable', 'numeric', 'min:0'],
            'pets.*.breed' => ['nullable', 'string', 'max:100'],
            'pets.*.sex' => ['nullable', 'in:Male,Female'],
            'pets.*.color' => ['nullable', 'string', 'max:50'],
            'pets.*.birthdate' => ['nullable', 'date', 'before_or_equal:today'],
        ], [
            'consent.accepted' => 'Please confirm that the pet owner agrees to the Terms of Service and the Privacy Policy.',
            'pets.*.pet_name.required' => 'Please enter the name of each pet.',
            'pets.*.species.required' => 'Please choose the species of each pet.',
            'pets.*.size.required' => 'Please choose the size of each pet.',
            'pets.*.species_other.required_if' => 'Please specify the species when "Other" is chosen.',
        ]);

        // The same person (and pet) may already be registered: warn instead of making a second record.
        if (!$request->boolean('allow_duplicate')) {
            $duplicates = DuplicateOwners::find(
                $data['owner_first_name'], $data['owner_last_name'], $data['owner_contact'] ?? null,
                collect($data['pets'])->pluck('pet_name')->all()
            );

            if ($duplicates) {
                return back()->withInput()
                    ->with('duplicates', $duplicates)
                    ->withErrors(['duplicate' => 'This owner may already be registered. Open the existing record below, or tick the box if this is a different person.']);
            }
        }

        $petNames = DB::transaction(function () use ($data) {
            $names = [];

            foreach ($data['pets'] as $p) {
                $species = ($p['species'] === 'Other')
                    ? (trim($p['species_other'] ?? '') ?: 'Other')
                    : $p['species'];

                Pet::create([
                    'owner_id' => null,
                    'is_guest' => true,
                    'guest_owner_last_name' => $data['owner_last_name'],
                    'guest_owner_first_name' => $data['owner_first_name'],
                    'guest_owner_middle_name' => $data['owner_middle_name'] ?? null,
                    'guest_owner_contact' => $data['owner_contact'] ?? null,
                    'pet_name' => $p['pet_name'],
                    'species' => $species,
                    'size' => $p['size'],
                    'weight' => $p['weight'] ?? null,
                    'breed' => $p['breed'] ?? null,
                    'sex' => $p['sex'] ?? null,
                    'color' => $p['color'] ?? null,
                    'birthdate' => $p['birthdate'] ?? null,
                ]);

                $names[] = $p['pet_name'];
            }

            return $names;
        });

        $count = count($petNames);
        $owner = $data['owner_first_name'] . ' ' . $data['owner_last_name'];
        $petWord = $count > 1 ? 'pets' : 'pet';

        return redirect()->route('frontdesk.quick_visit')->with(
            'success',
            "Registered {$owner} with {$count} {$petWord} (" . implode(', ', $petNames) . '). They now appear in Admin → Records.'
        );
    }
}