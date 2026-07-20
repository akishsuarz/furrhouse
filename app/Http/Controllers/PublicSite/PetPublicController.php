<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Pet;

/**
 * Public QR landing page: clinic.com/pet/{uuid}
 *
 * Per the Q&A: "We will create a public route that only pulls specific
 * non-sensitive columns... What a stranger sees (public): Only the pet's
 * name, contact number of the owner, or call clinic."
 *
 * Uses the pet's UUID (not its numeric ID) so URLs can't be guessed/enumerated.
 */
class PetPublicController extends Controller
{
    public function show(string $uuid)
    {
        $pet = Pet::where('qr_uuid', $uuid)->with('owner')->firstOrFail();

        AuditLog::record(null, 'VIEW_PET_PUBLIC', 'pet', $pet->id);

        // Only non-sensitive fields are passed to the view.
        return view('public.pet', [
            'pet_name' => $pet->pet_name,
            'species' => $pet->species,
            'breed' => $pet->breed,
            'owner_contact' => $pet->owner->contact_number,
        ]);
    }
}
