<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $upcoming = Appointment::with('pet')
            ->where('client_id', Auth::id())
            ->where('appointment_date', '>=', today())
            ->orderBy('appointment_date')->orderBy('appointment_time')
            ->get();

        $pets = Auth::user()->pets;

        return view('client.dashboard', compact('upcoming', 'pets'));
    }
}
