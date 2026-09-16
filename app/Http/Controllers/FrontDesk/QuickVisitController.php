<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\Pet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class QuickVisitController extends Controller
{
    public function create()
    {
        return view('frontdesk.quick_visit');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'guest_owner_name' => ['required', 'string', 'max:100'],
            'guest_owner_contact' => ['nullable', 'string'],
            'pet_name' => ['required', 'string', 'max:100'],
            'species' => ['required', 'string'],
            'service_type' => ['required', 'string'],
            'service_fee' => ['required', 'numeric', 'min:0'],
            'medicine_fee' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($data) {
            $pet = Pet::create([
                'owner_id' => null,
                'is_guest' => true,
                'guest_owner_name' => $data['guest_owner_name'],
                'guest_owner_contact' => $data['guest_owner_contact'] ?? null,
                'pet_name' => $data['pet_name'],
                'species' => $data['species'],
            ]);

            $appointment = Appointment::create([
                'pet_id' => $pet->id,
                'client_id' => null,
                'service_type' => $data['service_type'],
                'appointment_date' => today(),
                'appointment_time' => now()->format('H:i:s'),
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
            ]);

            Billing::create([
                'appointment_id' => $appointment->id,
                'client_id' => null,
                'service_fee' => $data['service_fee'],
                'medicine_fee' => $data['medicine_fee'] ?? 0,
                'payment_status' => 'unpaid',
            ]);
        });

        return redirect()->route('frontdesk.dashboard')->with('success', "Walk-in visit recorded for {$data['pet_name']} ({$data['guest_owner_name']}).");
    }
}
