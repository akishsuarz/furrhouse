<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Pet;
use App\Models\Service;
use App\Models\User;
use App\Services\ScheduleService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// Front desk books an appointment on behalf of a pet owner (walk-in or with an account).
class BookingController extends Controller
{
    public function create(Request $request, ScheduleService $schedule)
    {
        // The booking page asks for the free time slots through this same address.
        if ($request->boolean('slots')) {
            return $this->slotsResponse($request, $schedule);
        }

        $q = trim((string) $request->input('q', ''));
        $pet = null;
        $matches = collect();
        $grouped = collect();

        if ($request->filled('pet')) {
            // Step 2: a pet was chosen -> show the booking form.
            $pet = Pet::with('owner')->findOrFail($request->input('pet'));

            // Every active service that fits this pet's species (staff can also book Surgery).
            $services = Service::active()
                ->with('sizePrices')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->filter(fn ($s) => !$s->species || strcasecmp($s->species, (string) $pet->species) === 0);

            $grouped = $this->groupByCategory($services);
        } elseif ($q !== '') {
            // Step 1: search for the pet (by pet name or owner name, "starts with").
            $matches = Pet::with('owner')
                ->searchPetOrOwner($q)
                ->orderBy('pet_name')
                ->limit(40)
                ->get();
        }

        return view('frontdesk.book', [
            'q' => $q,
            'pet' => $pet,
            'matches' => $matches,
            'grouped' => $grouped,
            'vets' => User::where('role', 'vet')->where('is_active', true)->orderBy('last_name')->get(),
            'groomers' => User::where('role', 'groomer')->where('is_active', true)->orderBy('last_name')->get(),
            'closedDays' => array_values((array) config('clinic.closed_days', [0])),
            'hoursText' => $schedule->hoursText(),
        ]);
    }

    public function store(Request $request, ScheduleService $schedule)
    {
        $data = $request->validate([
            'pet_id' => ['required', 'integer', 'exists:pets,id'],
            'service_ids' => ['required', 'array', 'min:1'],
            'service_ids.*' => ['integer', 'distinct', Rule::exists('services', 'id')->where('is_active', true)],
            'pet_size' => ['nullable', 'in:small,medium,large,extra_large'],
            'vet_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'vet')->where('is_active', true)],
            'groomer_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', 'groomer')->where('is_active', true)],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'appointment_time' => ['required', 'date_format:H:i'],
            'payment_method' => ['required', 'in:cash,gcash'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'service_ids.required' => 'Please select at least one service.',
            'service_ids.min' => 'Please select at least one service.',
            'appointment_time.required' => 'Please choose a time slot.',
            'payment_method.required' => 'Please choose how the owner will pay.',
        ]);

        $pet = Pet::with('owner')->findOrFail($data['pet_id']);

        // No size on file? Use the one chosen here and keep it for next time.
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

        // Grooming is priced by size.
        $size = $pet->effective_size;
        if ($services->contains(fn ($s) => $s->size_based_pricing) && !$size) {
            return back()
                ->withErrors(['pet_size' => "Please choose {$pet->pet_name}'s size so grooming can be priced."])
                ->withInput();
        }

        // Who is needed, and for how long.
        $needsVet = $services->contains(fn ($s) => $s->provider_role === 'vet');
        $needsGroomer = $services->contains(fn ($s) => $s->provider_role === 'groomer');
        $slotCount = $schedule->slotsNeeded((int) $services->sum('duration_minutes'));

        // A chosen doctor only counts when the services need that kind of doctor.
        $vetId = $needsVet ? ($data['vet_id'] ?? null) : null;
        $groomerId = $needsGroomer ? ($data['groomer_id'] ?? null) : null;

        $date = Carbon::parse($data['appointment_date'])->startOfDay();

        if (!$schedule->isOpenDay($date)
            || !$schedule->isSlotAvailable($date, $data['appointment_time'], $needsVet, $needsGroomer, $slotCount, $vetId, $groomerId, true)) {
            return back()
                ->withErrors(['appointment_time' => 'That time is not available (the clinic is closed, the slot is full, or the chosen doctor is busy). Please pick another time slot.'])
                ->withInput();
        }

        $prices = $services->mapWithKeys(fn ($s) => [$s->id => $s->priceForSize($size)]);

        DB::transaction(function () use ($data, $pet, $services, $prices, $needsVet, $needsGroomer, $slotCount, $vetId, $groomerId) {
            $appointment = Appointment::create([
                'pet_id' => $pet->id,
                // null for walk-in owners without an account
                'client_id' => $pet->owner_id,
                'vet_id' => $vetId,
                'groomer_id' => $groomerId,
                'service_type' => Str::limit($services->pluck('name')->implode(', '), 250, ''),
                'appointment_date' => $data['appointment_date'],
                'appointment_time' => $data['appointment_time'],
                // Booked by staff, so it is already confirmed.
                'status' => 'confirmed',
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

            // To be collected at the clinic (cash) or via the clinic's GCash QR.
            $appointment->payment()->create([
                'client_id' => $pet->owner_id,
                'amount' => $prices->sum(),
                'method' => $data['payment_method'],
                'status' => 'pending',
            ]);
        });

        $when = Carbon::parse($data['appointment_date'])->format('M d, Y') . ' at ' . ScheduleService::slotLabel((int) substr($data['appointment_time'], 0, 2), $slotCount);
        $doctorNote = ($needsVet && !$vetId) || ($needsGroomer && !$groomerId) ? ' A doctor still needs to be assigned in the Schedule tab.' : '';

        return redirect()
            ->route('frontdesk.payments', ['tab' => 'pending'])
            ->with('success', "Appointment booked for {$pet->pet_name} on {$when}. Total ₱" . number_format($prices->sum(), 2) . ' (' . ($data['payment_method'] === 'gcash' ? 'GCash' : 'Cash') . ').' . $doctorNote . ' It is waiting under Awaiting payment: take the payment there, or leave it pending.');
    }

    // JSON list of the day's slots, used by the booking form.
    private function slotsResponse(Request $request, ScheduleService $schedule)
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => ['integer'],
            'vet_id' => ['nullable', 'integer'],
            'groomer_id' => ['nullable', 'integer'],
        ]);

        $date = Carbon::createFromFormat('Y-m-d', $data['date'])->startOfDay();

        if ($date->lt(today())) {
            return response()->json(['open' => false, 'message' => 'That date has already passed.']);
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
            'slots' => $schedule->daySlots(
                $date, $needsVet, $needsGroomer, $slotCount,
                $needsVet ? ($data['vet_id'] ?? null) : null,
                $needsGroomer ? ($data['groomer_id'] ?? null) : null,
                true
            ),
        ]);
    }

    // Services under headings, in this order (anything else goes last).
    private function groupByCategory($services)
    {
        $categoryOrder = ['General Care', 'Vaccinations', 'Grooming'];

        return $services
            ->groupBy(fn ($s) => $s->category ?: 'Other')
            ->sortBy(function ($group, $category) use ($categoryOrder) {
                $position = array_search($category, $categoryOrder);
                return $position === false ? 99 : $position;
            });
    }
}