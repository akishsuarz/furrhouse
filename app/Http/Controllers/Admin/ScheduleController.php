<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Http\Request;

class ScheduleController extends Controller
{
    public const STAFF_ROLES = ['admin', 'vet', 'frontdesk', 'groomer'];
    public const STATUSES = ['working', 'lunch', 'surgery', 'day_off', 'off_duty'];

    public function index()
    {
        $staff = User::whereIn('role', self::STAFF_ROLES)->orderBy('role')->get();

        // Every appointment today, regardless of source (website booking or
        // front-desk walk-in) or whether a vet is assigned yet.
        $todaysAppointments = Appointment::with(['pet', 'vet', 'client', 'bill'])
            ->whereDate('appointment_date', today())
            ->orderBy('appointment_time')
            ->get();

        $todaysVets = $todaysAppointments->whereNotNull('vet_id')
            ->groupBy(fn ($a) => $a->vet->full_name ?? 'Unassigned');

        return view('admin.schedule', compact('staff', 'todaysVets', 'todaysAppointments'));
    }

    public function updateStatus(Request $request, User $user)
    {
        $data = $request->validate([
            'staff_status' => ['required', 'in:' . implode(',', self::STATUSES)],
        ]);

        $user->update(['staff_status' => $data['staff_status']]);

        return back()->with('success', "{$user->full_name}'s status set to " . str_replace('_', ' ', $data['staff_status']) . '.');
    }
}
