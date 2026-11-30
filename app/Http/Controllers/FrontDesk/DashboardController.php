<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\CheckIn;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Appointment::with('pet')->whereDate('appointment_date', today())->get();

        return view('frontdesk.dashboard', [
            'todayCount' => $today->count(),
            'checkedInCount' => CheckIn::whereDate('checked_in_at', today())->count(),
            'waitingCount' => $today->whereIn('status', ['pending', 'confirmed'])->count(),
            'unpaidCount' => Billing::where('payment_status', 'unpaid')->count(),
            'todayAppointments' => $today->sortBy('appointment_time'),
        ]);
    }
}
