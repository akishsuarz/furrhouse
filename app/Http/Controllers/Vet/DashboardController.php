<?php

namespace App\Http\Controllers\Vet;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $today_list = Appointment::with(['pet', 'client'])
            ->whereDate('appointment_date', today())
            ->where(function ($q) {
                $q->where('vet_id', Auth::id())->orWhereNull('vet_id');
            })
            ->orderBy('appointment_time')
            ->get();

        return view('vet.dashboard', compact('today_list'));
    }
}
