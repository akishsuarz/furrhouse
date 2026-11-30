<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\RescheduleRequest;
use App\Services\RescheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// The pet owner's appointments, and asking for another date.
class AppointmentController extends Controller
{
    public function __construct(private RescheduleService $reschedule)
    {
    }

    public function index()
    {
        $appointments = Appointment::with(['pet', 'services', 'payment'])
            ->where('client_id', Auth::id())
            ->orderBy('appointment_date')->orderBy('appointment_time')
            ->get();

        $isUpcoming = fn ($a) => in_array($a->status, ['pending', 'confirmed', 'checked_in'], true)
            && Carbon::parse($a->appointment_date)->gte(today());

        $upcoming = $appointments->filter($isUpcoming)->values();

        $history = $appointments->reject($isUpcoming)
            ->sortByDesc(fn ($a) => $a->appointment_date . ' ' . $a->appointment_time)
            ->take(10)
            ->values();

        return view('client.appointments', [
            'upcoming' => $upcoming,
            'history' => $history,
            'blocks' => $upcoming->mapWithKeys(fn ($a) => [$a->id => $this->reschedule->clientBlockReason($a)]),
            'pending' => RescheduleRequest::whereIn('appointment_id', $upcoming->pluck('id'))->where('status', 'pending')->get()->keyBy('appointment_id'),
            'decisions' => RescheduleRequest::with('appointment.pet')
                ->where('client_id', Auth::id())
                ->where('source', 'client')
                ->whereIn('status', ['approved', 'declined'])
                ->latest('decided_at')->limit(4)->get(),
            'noticeDays' => $this->reschedule->noticeDays(),
            'reschedule' => $this->reschedule,
        ]);
    }

    public function create(Appointment $appointment)
    {
        abort_unless($appointment->client_id === Auth::id(), 403);

        if ($block = $this->reschedule->clientBlockReason($appointment)) {
            return redirect()->route('client.appointments')->withErrors(['reschedule' => $block]);
        }

        $appointment->load(['pet', 'services']);

        return view('client.reschedule', [
            'appointment' => $appointment,
            'lastDay' => $this->reschedule->lastRequestDay($appointment),
            'maxDate' => today()->addDays((int) config('clinic.booking_days_ahead', 60))->toDateString(),
        ]);
    }

    // The free times of the chosen day (called by the page).
    public function slots(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->client_id === Auth::id(), 403);

        return response()->json($this->reschedule->slots($appointment, $request->input('date'), false));
    }

    public function store(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->client_id === Auth::id(), 403);

        $data = $request->validate([
            'new_date' => ['required', 'date_format:Y-m-d'],
            'new_time' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:255'],
        ], [
            'new_date.required' => 'Please choose the new date.',
            'new_time.required' => 'Please choose a time.',
        ]);

        $this->reschedule->submit($appointment, Auth::user(), $data['new_date'], $data['new_time'], $data['reason'] ?? null);

        return redirect()->route('client.appointments')
            ->with('success', 'Your reschedule request was sent. The front desk will answer soon, and your current appointment stays until then.');
    }

    public function cancelRequest(RescheduleRequest $rescheduleRequest)
    {
        abort_unless($rescheduleRequest->client_id === Auth::id(), 403);

        $this->reschedule->cancelRequest($rescheduleRequest);

        return back()->with('success', 'The reschedule request was cancelled.');
    }
}