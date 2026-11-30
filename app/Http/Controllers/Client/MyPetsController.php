<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MyPetsController extends Controller
{
    public const SPECIES_OPTIONS = ['Dog', 'Cat', 'Rabbit', 'Guinea Pig', 'Hamster', 'Bird'];

    public function index()
    {
        $pets = Auth::user()->pets()->with('medicalRecords')->get();
        return view('client.my_pets', [
            'pets' => $pets,
            'speciesOptions' => self::SPECIES_OPTIONS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pet_name' => ['required', 'string', 'max:100'],
            'species_select' => ['required', 'string'],
            'species_other' => [$request->input('species_select') === 'Other' ? 'required' : 'nullable', 'string', 'max:50'],
            'size' => ['required', 'in:small,medium,large,extra_large'],
            'breed' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:50'],
            'sex' => ['nullable', 'in:Male,Female'],
            'birthdate' => ['nullable', 'date'],
            'weight' => ['nullable', 'numeric', 'min:0'],
            'past_diseases' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'max:4096'], // 4MB max
        ], [
            'size.required' => 'Please choose your pet\'s size.',
            'species_other.required' => 'Please specify your pet\'s species.',
        ]);

        $species = $data['species_select'] === 'Other'
            ? ($data['species_other'] ?? 'Other')
            : $data['species_select'];

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('pets', 'public');
        }

        Pet::create([
            'owner_id' => Auth::id(),
            'pet_name' => $data['pet_name'],
            'species' => $species,
            'breed' => $data['breed'] ?? null,
            'color' => $data['color'] ?? null,
            'photo_path' => $photoPath,
            'sex' => $data['sex'] ?? null,
            'birthdate' => $data['birthdate'] ?? null,
            'weight' => $data['weight'] ?? null,
            'size' => $data['size'],
            'past_diseases' => $data['past_diseases'] ?? null,
        ]);

        return back()->with('success', 'Pet added to your account.');
    }
}