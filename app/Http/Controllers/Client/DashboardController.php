<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Billing;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $pets = $user->pets()->get()->map(function ($pet) {
            $next = Appointment::where('pet_id', $pet->id)
                ->where('appointment_date', '>=', today())
                ->whereIn('status', ['pending', 'confirmed'])
                ->orderBy('appointment_date')->orderBy('appointment_time')
                ->first();
            $pet->next_appointment = $next;
            return $pet;
        });

        $upcoming = Appointment::with(['pet', 'vet'])
            ->where('client_id', $user->id)
            ->where('appointment_date', '>=', today())
            ->orderBy('appointment_date')->orderBy('appointment_time')
            ->get();

        $unpaidTotal = Billing::where('client_id', $user->id)
            ->where('payment_status', 'unpaid')
            ->get()
            ->sum(fn ($b) => $b->total_amount);

        return view('client.dashboard', [
            'pets' => $pets,
            'upcoming' => $upcoming,
            'nextAppointment' => $upcoming->first(),
            'unpaidTotal' => $unpaidTotal,
        ]);
    }
}
