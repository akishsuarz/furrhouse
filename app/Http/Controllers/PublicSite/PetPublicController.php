<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Pet;

class PetPublicController extends Controller
{
    public function show(string $uuid)
    {
        $pet = Pet::where('qr_uuid', $uuid)->with('owner')->firstOrFail();

        AuditLog::record(null, 'VIEW_PET_PUBLIC', 'pet', $pet->id);

        // Only non-sensitive fields are passed to the view — no medical
        // records, no address, nothing beyond what's needed to reunite
        // a lost pet with its owner.
        return view('public.pet', [
            'pet_name' => $pet->pet_name,
            'species' => $pet->species,
            'breed' => $pet->breed,
            'color' => $pet->color,
            'sex' => $pet->sex,
            'age' => $pet->age,
            'photo_url' => $pet->photo_url,
            'owner_name' => $pet->owner_name,
            'owner_contact' => $pet->owner_contact,
        ]);
    }
}
