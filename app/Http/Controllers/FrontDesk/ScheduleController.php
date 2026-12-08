<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\User;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Front desk: manage the day's schedule and choose which doctor does what.
class ScheduleController extends Controller
{
    public function index(Request $request, ScheduleService $schedule)
    {
        $date = $this->resolveDate($request->input('date'));
        $dateStr = $date->toDateString();

        $vets = User::where('role', 'vet')->where('is_active', true)
            ->orderBy('last_name')->orderBy('first_name')->get();
        $groomers = User::where('role', 'groomer')->where('is_active', true)
            ->orderBy('last_name')->orderBy('first_name')->get();

        $with = ['pet', 'client', 'services', 'vet', 'groomer'];

        // Normal appointments of the chosen day.
        $regular = Appointment::with($with)
            ->whereDate('appointment_date', $dateStr)
            ->where('is_emergency', false)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->orderBy('appointment_time')
            ->get();

        // Emergency (ER) visits that are still open: the pet is on the way or here.
        $emergencies = Appointment::with($with)
            ->where('is_emergency', true)
            ->whereNotIn('status', ['completed', 'cancelled', 'no_show'])
            ->whereDate('appointment_date', '>=', today()->subDay())
            ->orderBy('arrive_by')
            ->get();

        // ---- Day grid: one column per vet and groomer, plus "no doctor yet" ----
        $columns = [];
        foreach ($vets as $v) {
            $columns['v' . $v->id] = ['label' => 'Dr. ' . $v->full_name, 'sub' => 'Veterinarian'];
        }
        foreach ($groomers as $g) {
            $columns['g' . $g->id] = ['label' => $g->full_name, 'sub' => 'Groomer'];
        }
        $columns['u'] = ['label' => 'No doctor yet', 'sub' => 'Unassigned'];

        $cells = [];
        foreach ($regular as $a) {
            $start = (int) substr((string) $a->appointment_time, 0, 2);
            $keys = [];

            if ($a->needs_vet && $a->vet_id) {
                $keys[] = 'v' . $a->vet_id;
            }
            if ($a->needs_groomer && $a->groomer_id) {
                $keys[] = 'g' . $a->groomer_id;
            }
            if (($a->needs_vet && !$a->vet_id) || ($a->needs_groomer && !$a->groomer_id) || empty($keys)) {
                $keys[] = 'u';
            }

            foreach ($keys as $key) {
                // A doctor who is no longer active keeps the appointment visible under "no doctor yet".
                if (!isset($columns[$key])) {
                    $key = 'u';
                }
                for ($i = 0; $i < max(1, (int) $a->slot_count); $i++) {
                    $cells[$start + $i][$key][] = ['appointment' => $a, 'first' => $i === 0];
                }
            }
        }

        $needsDoctor = $regular->filter(fn ($a) => ($a->needs_vet && !$a->vet_id) || ($a->needs_groomer && !$a->groomer_id))->count();
        
        // ---- Other days that have appointments (so far-away dates are easy to find) ----
        $monthParam = $request->input('month');
        $monthStart = preg_match('/^\d{4}-\d{2}$/', (string) $monthParam)
            ? Carbon::createFromFormat('Y-m-d', $monthParam . '-01')->startOfMonth()
            : $date->copy()->startOfMonth();

        $monthCounts = Appointment::selectRaw(
                'appointment_date, count(*) as total, '
                . 'sum(case when is_emergency = 1 then 1 else 0 end) as er, '
                . 'sum(case when (needs_vet = 1 and vet_id is null) or (needs_groomer = 1 and groomer_id is null) then 1 else 0 end) as unassigned'
            )
            ->whereBetween('appointment_date', [$monthStart->toDateString(), $monthStart->copy()->endOfMonth()->toDateString()])
            ->where('status', '!=', 'cancelled')
            ->groupBy('appointment_date')
            ->get()
            ->keyBy(fn ($r) => substr((string) $r->appointment_date, 0, 10));

        $prevScheduled = Appointment::where('status', '!=', 'cancelled')->whereDate('appointment_date', '<', $dateStr)->max('appointment_date');
        $nextScheduled = Appointment::where('status', '!=', 'cancelled')->whereDate('appointment_date', '>', $dateStr)->min('appointment_date');

        $upcomingDays = Appointment::selectRaw('appointment_date, count(*) as total')
            ->where('status', '!=', 'cancelled')
            ->whereDate('appointment_date', '>', today())
            ->groupBy('appointment_date')
            ->orderBy('appointment_date')
            ->limit(10)
            ->get();

        return view('frontdesk.schedule', [
            'date' => $date,
            'prevDate' => $date->copy()->subDay()->toDateString(),
            'nextDate' => $date->copy()->addDay()->toDateString(),
            'isClosedDay' => !$schedule->isOpenDay($date),
            'vets' => $vets,
            'groomers' => $groomers,
            'regular' => $regular,
            'emergencies' => $emergencies,
            'columns' => $columns,
            'cells' => $cells,
            'sessions' => $schedule->sessions(),
            'lunchLabel' => ScheduleService::slotLabel((int) config('clinic.lunch_start', 12), (int) config('clinic.lunch_end', 13) - (int) config('clinic.lunch_start', 12)),
            'needsDoctor' => $needsDoctor,
            'hoursText' => $schedule->hoursText(),
            'monthStart' => $monthStart,
            'monthCounts' => $monthCounts,
            'prevScheduled' => $prevScheduled ? substr((string) $prevScheduled, 0, 10) : null,
            'nextScheduled' => $nextScheduled ? substr((string) $nextScheduled, 0, 10) : null,
            'upcomingDays' => $upcomingDays,
        ]);
    }

    // Choose (or change) the doctor for an appointment.
    public function assign(Request $request, Appointment $appointment, ScheduleService $schedule)
    {
        $data = $request->validate([
            'vet_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'vet')->where('is_active', true)],
            'groomer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'groomer')->where('is_active', true)],
        ]);

        if (in_array($appointment->status, ['completed', 'cancelled', 'no_show'], true)) {
            return back()->withErrors(['vet_id' => 'This appointment is already ' . $appointment->status . '.']);
        }

        $vetId = $appointment->needs_vet ? ($data['vet_id'] ?? null) : null;
        $groomerId = $appointment->needs_groomer ? ($data['groomer_id'] ?? null) : null;

        // A doctor can't be in two places at once (emergencies may be placed on top of the schedule).
        $warning = null;
        foreach ([['vet', $vetId], ['groomer', $groomerId]] as [$role, $staffId]) {
            if (!$staffId) {
                continue;
            }

            $conflict = $schedule->staffConflict($appointment, $role, (int) $staffId);
            if ($conflict) {
                $who = User::find($staffId)?->full_name ?? 'That doctor';
                $message = "{$who} is already booked at " . $conflict->time_range . ' with ' . ($conflict->pet->pet_name ?? 'another patient') . '.';

                if (!$appointment->is_emergency) {
                    return back()->withErrors(['vet_id' => $message . ' Choose another doctor or time.']);
                }
                $warning = $message . ' The emergency was assigned anyway.';
            }
        }

        $vetChanged = $appointment->needs_vet && (int) $vetId !== (int) $appointment->vet_id;
        $groomerChanged = $appointment->needs_groomer && (int) $groomerId !== (int) $appointment->groomer_id;

        $appointment->update([
            'vet_id' => $appointment->needs_vet ? $vetId : $appointment->vet_id,
            'groomer_id' => $appointment->needs_groomer ? $groomerId : $appointment->groomer_id,
        ]);

        $label = $appointment->pet->pet_name ?? 'The appointment';

        // Say only what actually changed: the doctor, the groomer, or both.
        $assigned = array_filter([$vetChanged && $vetId ? 'doctor' : null, $groomerChanged && $groomerId ? 'groomer' : null]);
        $removed = array_filter([$vetChanged && !$vetId ? 'doctor' : null, $groomerChanged && !$groomerId ? 'groomer' : null]);

        $parts = [];
        if ($assigned) {
            $parts[] = ucfirst(implode(' and ', $assigned)) . " assigned for {$label}.";
        }
        if ($removed) {
            $parts[] = ucfirst(implode(' and ', $removed)) . " removed for {$label}.";
        }
        if (!$parts) {
            $parts[] = "No change for {$label}.";
        }
        if ($warning) {
            $parts[] = $warning;
        }

        return redirect()
            ->route('frontdesk.schedule', ['date' => $request->input('date', substr((string) $appointment->appointment_date, 0, 10))])
            ->with('success', implode(' ', $parts));
    }

    // Cancel an appointment that has not started yet (this frees the time slot).
    public function cancel(Request $request, Appointment $appointment)
    {
        if (!in_array($appointment->status, ['pending', 'confirmed'], true)) {
            return back()->withErrors(['vet_id' => 'Only appointments that have not started can be cancelled.']);
        }

        if ($appointment->isPrepaid()) {
            return back()->withErrors(['vet_id' => 'This appointment is already paid online, so it cannot be cancelled (the clinic gives no refunds). Reschedule it instead, or mark it as a no-show if the owner does not come.']);
        }

        $appointment->update(['status' => 'cancelled']);

        return redirect()
            ->route('frontdesk.schedule', ['date' => $request->input('date', substr((string) $appointment->appointment_date, 0, 10))])
            ->with('success', 'Appointment cancelled.');
    }

    private function resolveDate(?string $input): Carbon
    {
        if ($input && preg_match('/^\d{4}-\d{2}-\d{2}$/', $input)) {
            try {
                return Carbon::createFromFormat('Y-m-d', $input)->startOfDay();
            } catch (\Throwable $e) {
                // fall through to today
            }
        }

        return today();
    }
}