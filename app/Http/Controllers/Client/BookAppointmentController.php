<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BookAppointmentController extends Controller
{
    public function create()
    {
        $pets = Auth::user()->pets;
        return view('client.book_appointment', compact('pets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'pet_id' => ['required', 'exists:pets,id'],
            'service_type' => ['required', 'string'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'appointment_time' => ['required'],
            'notes' => ['nullable', 'string'],
        ]);

        $data['client_id'] = Auth::id();
        $data['status'] = 'pending';

        Appointment::create($data);

        return redirect()->route('client.dashboard')->with('success', 'Appointment requested. You will be notified once confirmed.');
    }
}
