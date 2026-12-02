<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Http\Request;

// Read-only list of appointments for the administrator (opened from "View all" on the dashboard).
class AppointmentListController extends Controller
{
    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'checked_in' => 'Checked in',
        'in_progress' => 'In progress',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'no_show' => 'No-show',
    ];

    public function index(Request $request)
    {
        // Default is today. "all" shows every date.
        $dateParam = (string) $request->query('date', today()->toDateString());
        $allDates = $dateParam === 'all';
        $date = today();
        if (!$allDates) {
            try {
                $date = Carbon::parse($dateParam)->startOfDay();
            } catch (\Throwable $e) {
                $date = today();
            }
        }

        $status = (string) $request->query('status', '');
        if (!array_key_exists($status, self::STATUSES)) {
            $status = '';
        }
        $search = trim((string) $request->query('q', ''));

        $base = Appointment::query();
        if (!$allDates) {
            $base->whereDate('appointment_date', $date);
        }
        if ($search !== '') {
            $base->where(function ($q) use ($search) {
                $q->whereHas('pet', fn ($p) => $p->where('pet_name', 'like', "%{$search}%"))
                    ->orWhereHas('client', fn ($c) => $c->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%"));
            });
        }

        // How many appointments each status tab would show.
        $counts = (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        $query = (clone $base)->with(['pet', 'client', 'vet', 'services']);
        if ($status !== '') {
            $query->where('status', $status);
        }
        $allDates
            ? $query->orderByDesc('appointment_date')->orderBy('appointment_time')
            : $query->orderBy('appointment_time');

        return view('admin.appointments', [
            'appointments' => $query->paginate(15)->withQueryString(),
            'statuses' => self::STATUSES,
            'counts' => $counts,
            'total' => $counts->sum(),
            'status' => $status,
            'search' => $search,
            'allDates' => $allDates,
            'date' => $date,
        ]);
    }
}
