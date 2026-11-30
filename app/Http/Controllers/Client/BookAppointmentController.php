<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Service;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookAppointmentController extends Controller
{
    public function create(Request $request, ScheduleService $schedule)
    {
        $pets = Auth::user()->pets;

        // Services come from the database, so new ones show up here automatically.
        $services = Service::active()
            ->onlineBookable()
            ->with('sizePrices')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        // Group under headings, in this order (anything else goes last).
        $categoryOrder = ['General Care', 'Vaccinations', 'Grooming'];
        $grouped = $services
            ->groupBy(fn ($s) => $s->category ?: 'Other')
            ->sortBy(function ($group, $category) use ($categoryOrder) {
                $position = array_search($category, $categoryOrder);
                return $position === false ? 99 : $position;
            });

        return view('client.book_appointment', [
            'pets' => $pets,
            'grouped' => $grouped,
            'erFee' => (float) config('clinic.er_fee', 0),
            'erOpen' => true,
            'hoursText' => $schedule->hoursText(),
            'closedDays' => array_values((array) config('clinic.closed_days', [0])),
            'maxDate' => today()->addDays((int) config('clinic.booking_days_ahead', 60))->toDateString(),
            'initialMode' => $request->boolean('er') ? 'er' : 'regular',
            'initialPet' => $request->input('pet'),
        ]);
    }

    // The free time slots of one day for the services the client ticked (called by the booking page).
    public function slots(Request $request, ScheduleService $schedule)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => ['integer'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();

        if ($date->lt(today())) {
            return response()->json(['open' => false, 'message' => 'That date has already passed.']);
        }
        if ($date->gt(today()->addDays((int) config('clinic.booking_days_ahead', 60)))) {
            return response()->json(['open' => false, 'message' => 'Appointments can only be booked up to ' . (int) config('clinic.booking_days_ahead', 60) . ' days ahead.']);
        }
        if (!$schedule->isOpenDay($date)) {
            return response()->json(['open' => false, 'message' => 'The clinic is closed on ' . $date->format('l') . 's.']);
        }

        $services = Service::whereIn('id', $data['services'])->get();
        $needsVet = $services->contains(fn ($s) => $s->provider_role === 'vet');
        $needsGroomer = $services->contains(fn ($s) => $s->provider_role === 'groomer');
        $minutes = (int) $services->sum('duration_minutes');
        $slotCount = $schedule->slotsNeeded($minutes);

        return response()->json([
            'open' => true,
            'minutes' => $minutes,
            'slot_count' => $slotCount,
            'slots' => $schedule->daySlots($date, $needsVet, $needsGroomer, $slotCount),
        ]);
    }

    public function store(Request $request, ScheduleService $schedule)
    {
        if ($request->input('mode') === 'er') {
            return $this->storeEmergency($request, $schedule);
        }

        $data = $request->validate([
            'pet_id' => ['required', 'integer'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => [
                'integer', 'distinct',
                Rule::exists('services', 'id')->where('is_active', true)->where('online_bookable', true),
            ],
            'pet_size' => ['nullable', 'in:small,medium,large,extra_large'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'service_ids.required' => 'Please select at least one service.',
            'service_ids.min' => 'Please select at least one service.',
            'appointment_time.required' => 'Please choose a time slot.',
        ]);

        // The pet must belong to the logged-in client.
        $pet = Auth::user()->pets()->findOrFail($data['pet_id']);

        // No size on file (and no weight to estimate it from)? Use the one chosen on
        // the booking page and keep it for next time.
        if (empty($pet->effective_size) && !empty($data['pet_size'])) {
            $pet->update(['size' => $data['pet_size']]);
            $pet->refresh();
        }

        $services = Service::with('sizePrices')
            ->whereIn('id', $data['service_ids'])
            ->orderBy('sort_order')
            ->get();

        // Species-specific services (e.g. dog-only vaccines) must match the pet.
        foreach ($services as $service) {
            if ($service->species && strcasecmp($service->species, (string) $pet->species) !== 0) {
                return back()
                    ->withErrors(['service_ids' => "{$service->name} is only available for {$service->species}s."])
                    ->withInput();
            }
        }

        // Grooming is priced by size, so the pet needs one.
        $size = $pet->effective_size;
        if ($services->contains(fn ($s) => $s->size_based_pricing) && !$size) {
            return back()
                ->withErrors(['pet_size' => "Please choose {$pet->pet_name}'s size so we can price grooming."])
                ->withInput();
        }

        // The chosen time must still be free for a booking of this length.
        $date = Carbon::parse($data['appointment_date'])->startOfDay();
        $needsVet = $services->contains(fn ($s) => $s->provider_role === 'vet');
        $needsGroomer = $services->contains(fn ($s) => $s->provider_role === 'groomer');
        $slotCount = $schedule->slotsNeeded((int) $services->sum('duration_minutes'));


        // Price of each service for THIS pet.
        $prices = $services->mapWithKeys(fn ($s) => [$s->id => $s->priceForSize($size)]);

        $appointment = DB::transaction(function () use ($data, $pet, $services, $prices, $needsVet, $needsGroomer, $slotCount) {
            $appointment = Appointment::create([
                'pet_id' => $pet->id,
                'client_id' => Auth::id(),
                // Readable summary kept on the appointment so every existing page still works.
                'service_type' => Str::limit($services->pluck('name')->implode(', '), 250, ''),
                'appointment_date' => $data['appointment_date'],
                'appointment_time' => $data['appointment_time'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
                'slot_count' => $slotCount,
                'needs_vet' => $needsVet,
                'needs_groomer' => $needsGroomer,
            ]);

            foreach ($services as $service) {
                $appointment->services()->create([
                    'service_id' => $service->id,
                    'service_name' => $service->name,
                    'price' => $prices[$service->id],
                    'duration_minutes' => $service->duration_minutes,
                ]);
            }

            // Online bookings are always paid by GCash (cash is for walk-ins at the front desk).
            $appointment->payment()->create([
                'client_id' => Auth::id(),
                'amount' => $prices->sum(),
                'method' => 'gcash',
                'status' => 'pending',
            ]);

            return $appointment;
        });

        return redirect()->route('client.payment', $appointment)
            ->with('success', 'Appointment requested! Please pay via online payment to complete your booking.');
    }

    // Emergency (ER) visit: booked right away for an extra fee, and the pet
    // must arrive within the time window (2 hours by default).
    private function storeEmergency(Request $request, ScheduleService $schedule)
    {
        $data = $request->validate([
            'pet_id' => ['required', 'integer'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $pet = Auth::user()->pets()->findOrFail($data['pet_id']);

        if (!$schedule->isWithinOpeningHours()) {
            return back()
                ->withErrors(['pet_id' => 'ER visits can be booked during clinic hours (' . $schedule->hoursText() . '). Outside those hours, please call the clinic.'])
                ->withInput();
        }

        $alreadyBooked = Appointment::where('pet_id', $pet->id)
            ->where('is_emergency', true)
            ->whereNotIn('status', ['completed', 'cancelled', 'no_show'])
            ->where('arrive_by', '>', now())
            ->exists();

        if ($alreadyBooked) {
            return back()
                ->withErrors(['pet_id' => "{$pet->pet_name} already has an emergency visit booked. Please come to the clinic as soon as you can."])
                ->withInput();
        }

        $fee = (float) config('clinic.er_fee', 0);
        $arriveBy = now()->addMinutes((int) config('clinic.er_arrive_within_minutes', 120));

        $appointment = DB::transaction(function () use ($data, $pet, $fee, $arriveBy) {
            $appointment = Appointment::create([
                'pet_id' => $pet->id,
                'client_id' => Auth::id(),
                'service_type' => 'Emergency (ER) visit',
                'appointment_date' => today()->toDateString(),
                'appointment_time' => now()->format('H:i'),
                // Confirmed straight away: the pet is on the way, payment can follow.
                'status' => 'confirmed',
                'notes' => $data['notes'] ?? null,
                'slot_count' => 1,
                'needs_vet' => true,
                'needs_groomer' => false,
                'is_emergency' => true,
                'arrive_by' => $arriveBy,
            ]);

            $appointment->services()->create([
                'service_id' => null,
                'service_name' => 'Emergency (ER) visit fee',
                'price' => $fee,
                'duration_minutes' => 60,
            ]);

            $appointment->payment()->create([
                'client_id' => Auth::id(),
                'amount' => $fee,
                'method' => 'gcash',
                'status' => 'pending',
            ]);

            return $appointment;
        });

        return redirect()->route('client.payment', $appointment)
            ->with('success', "Emergency visit booked. Please bring {$pet->pet_name} to the clinic by " . $arriveBy->format('g:i A') . ' (within 2 hours).');
    }

    // Payment page shown right after booking: the total and the GCash QR.
    public function payment(Appointment $appointment)
    {
        abort_unless($appointment->client_id === Auth::id(), 403);

        $appointment->load(['pet', 'services', 'payment']);

        return view('client.payment', compact('appointment'));
    }

    // The client sends the GCash reference number (and optionally a screenshot).
    // The front desk then checks it against the clinic's GCash account.
    public function submitPayment(Request $request, Appointment $appointment)
    {
        abort_unless($appointment->client_id === Auth::id(), 403);

        $payment = $appointment->payment;
        abort_unless($payment, 404);

        if (!in_array($payment->status, ['pending', 'rejected'], true)) {
            return back()->withErrors(['reference_no' => 'This payment has already been submitted.']);
        }

        // Spaces are fine when typing the number; they are removed before checking.
        $request->merge(['reference_no' => preg_replace('/\s+/', '', (string) $request->input('reference_no'))]);

        $data = $request->validate([
            'reference_no' => ['required', 'digits_between:10,20', Rule::unique('payments', 'reference_no')->ignore($payment->id)],
            'proof' => ['nullable', 'image', 'max:4096'],
        ], [
            'reference_no.required' => 'Please enter your GCash reference number.',
            'reference_no.digits_between' => 'The GCash reference number should be digits only (usually 13 digits).',
            'reference_no.unique' => 'That reference number has already been used.',
        ]);

        $proofPath = $request->hasFile('proof')
            ? $request->file('proof')->store('payment-proofs', 'public')
            : $payment->proof_path;

        $payment->update([
            'status' => 'submitted',
            'reference_no' => $data['reference_no'],
            'proof_path' => $proofPath,
            'submitted_at' => now(),
            'rejection_reason' => null,
        ]);

        return redirect()->route('client.payment', $appointment)
            ->with('success', 'Thank you! We received your reference number. The front desk will verify your payment shortly.');
    }
}