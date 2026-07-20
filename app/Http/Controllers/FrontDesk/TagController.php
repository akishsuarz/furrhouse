<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;

class TagController extends Controller
{
    // Step from the Q&A:
    // "A staff scans a new/blank RFID at the front desk. The system reads
    // the unique serial number... Staff prints the generated QR then
    // sticks it to the RFID dog tag."
    public function form()
    {
        $pets = Pet::with('owner')->orderBy('pet_name')->get();
        return view('frontdesk.link_tag', compact('pets'));
    }

    public function link(Request $request)
    {
        $data = $request->validate([
            'pet_id' => ['required', 'exists:pets,id'],
            'rfid_serial' => ['required', 'string', 'unique:pets,rfid_serial'],
        ]);

        $pet = Pet::findOrFail($data['pet_id']);
        $pet->update(['rfid_serial' => $data['rfid_serial']]);
        // qr_uuid already exists from registration - the RFID now points to the same pet ID.

        return back()->with('success', "RFID {$data['rfid_serial']} linked to {$pet->pet_name}. QR code below is ready to print.")
            ->with('linked_pet', $pet);
    }
}
