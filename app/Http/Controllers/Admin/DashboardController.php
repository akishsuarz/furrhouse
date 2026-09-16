<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Billing;
use App\Models\Inventory;
use App\Models\Pet;

class DashboardController extends Controller
{
    public function index()
    {
        $todayAppointments = Appointment::with(['pet', 'client'])
            ->whereDate('appointment_date', today())
            ->orderBy('appointment_time')
            ->get();

        $recentBillings = Billing::with(['appointment.pet'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $todayRevenue = Billing::whereDate('created_at', today())
            ->where('payment_status', 'paid')
            ->get()
            ->sum(fn ($b) => $b->total_amount);

        return view('admin.dashboard', [
            'todayApptCount' => $todayAppointments->count(),
            'activeCheckIns' => $todayAppointments->where('status', 'checked_in')->count(),
            'todayBillingCount' => Billing::whereDate('created_at', today())->count(),
            'lowStockCount' => Inventory::whereColumn('quantity', '<=', 'reorder_level')->count(),
            'totalPets' => Pet::where('is_guest', false)->count(),
            'todayAppointments' => $todayAppointments,
            'recentBillings' => $recentBillings,
            'todayRevenue' => $todayRevenue,
        ]);
    }
}
