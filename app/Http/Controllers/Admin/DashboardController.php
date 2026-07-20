<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Inventory;
use App\Models\Pet;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        return view('admin.dashboard', [
            'total_clients' => User::where('role', 'client')->count(),
            'total_pets' => Pet::count(),
            'today_appts' => Appointment::whereDate('appointment_date', today())->count(),
            'low_stock' => Inventory::whereColumn('quantity', '<=', 'reorder_level')->count(),
            'recent_appts' => Appointment::with(['pet', 'client'])
                ->orderByDesc('appointment_date')
                ->orderByDesc('appointment_time')
                ->limit(8)
                ->get(),
        ]);
    }
}
