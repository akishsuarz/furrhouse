<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Pet;
use Illuminate\Http\Request;

class CheckinController extends Controller
{
    public function form()
    {
        return view('frontdesk.checkin');
    }

    // "When the clinic scans the RFID: The system looks for the
    // RFID_Serial_Number ... opens Cloud's file"
    public function lookup(Request $request)
    {
        $request->validate(['rfid_serial' => ['required', 'string']]);

        $pet = Pet::with('owner')->where('rfid_serial', $request->rfid_serial)->first();

        if (!$pet) {
            return back()->withErrors(['rfid_serial' => 'No pet found with that RFID serial.']);
        }

        $todays_appointment = Appointment::where('pet_id', $pet->id)
            ->whereDate('appointment_date', today())
            ->whereIn('status', ['pending', 'confirmed'])
            ->first();

        if ($todays_appointment) {
            $todays_appointment->update(['status' => 'checked_in']);
        }

        return view('frontdesk.checkin', [
            'pet' => $pet,
            'appointment' => $todays_appointment,
        ]);
    }
}
