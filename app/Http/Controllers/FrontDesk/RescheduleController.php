<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\RescheduleRequest;
use App\Services\RescheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Front desk: answer reschedule requests, and move an appointment directly.
class RescheduleController extends Controller
{
    public function __construct(private RescheduleService $reschedule)
    {
    }

    public function index(Request $request)
    {
        $tab = $request->input('tab') === 'history' ? 'history' : 'pending';
        $with = ['appointment.pet.owner', 'appointment.services', 'appointment.vet', 'appointment.groomer', 'client', 'decider'];

        $pending = RescheduleRequest::with($with)->where('status', 'pending')->orderBy('created_at')->get();
        $pending->each(fn ($r) => $r->check = $this->reschedule->requestCheck($r));

        $history = $tab === 'history'
            ? RescheduleRequest::with($with)->where('status', '!=', 'pending')->latest('id')->paginate(15)->withQueryString()
            : null;

        return view('frontdesk.reschedules', [
            'tab' => $tab,
            'pending' => $pending,
            'history' => $history,
            'historyCount' => RescheduleRequest::where('status', '!=', 'pending')->count(),
        ]);
    }

    public function approve(RescheduleRequest $rescheduleRequest)
    {
        [$appointment, $released] = $this->reschedule->approve($rescheduleRequest, Auth::user());

        $message = 'Approved. The appointment moved to ' . $rescheduleRequest->fresh()->new_when . ' and the pet owner was notified.';
        if ($released) {
            $message .= ' The doctor was busy at that time, so it now needs a doctor in the Schedule.';
        }

        return back()->with('success', $message);
    }

    public function decline(Request $request, RescheduleRequest $rescheduleRequest)
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:200'],
        ], [
            'note.required' => 'Please write why the request is declined, so the pet owner knows.',
        ]);

        $this->reschedule->decline($rescheduleRequest, Auth::user(), $data['note']);

        return back()->with('success', 'Declined. The pet owner was notified with your reason.');
    }

    // The free times for moving this appointment (the Schedule tab asks for them).
    public function slots(Request $request, Appointment $appointment)
    {
        return response()->json($this->reschedule->slots($appointment, $request->input('date'), true));
    }

    // Move it right away, without a request.
    public function move(Request $request, Appointment $appointment)
    {
        $data = $request->validate([
            'new_date' => ['required', 'date_format:Y-m-d'],
            'new_time' => ['required', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:150'],
        ], [
            'new_date.required' => 'Please choose the new date.',
            'new_time.required' => 'Please choose a free time.',
        ]);

        [$moved, $released] = $this->reschedule->moveDirect($appointment, Auth::user(), $data['new_date'], $data['new_time'], $data['note'] ?? null);

        $message = ($moved->pet->pet_name ?? 'The appointment') . ' was moved to ' . $moved->time_range . ' on ' . \Carbon\Carbon::parse($moved->appointment_date)->format('M d, Y') . '.';
        if ($released) {
            $message .= ' The doctor was busy then, so it now needs a doctor.';
        }
        if ($moved->client_id) {
            $message .= ' The pet owner was notified.';
        }

        return redirect()->route('frontdesk.schedule', ['date' => $request->input('date', substr((string) $moved->appointment_date, 0, 10))])
            ->with('success', $message);
    }
}