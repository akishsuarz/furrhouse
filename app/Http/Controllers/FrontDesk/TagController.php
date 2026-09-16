<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TagController extends Controller
{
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

        // The QR is generated right here, the moment an RFID tag is
        // physically linked - not at registration. This keeps the QR
        // feature exclusive to pets that have actually visited the clinic.
        $pet->update([
            'rfid_serial' => $data['rfid_serial'],
            'qr_uuid' => $pet->qr_uuid ?? (string) Str::uuid(),
        ]);

        return back()->with('success', "RFID {$data['rfid_serial']} linked to {$pet->pet_name}. QR code below is ready to print.")
            ->with('linked_pet', $pet);
    }
}

