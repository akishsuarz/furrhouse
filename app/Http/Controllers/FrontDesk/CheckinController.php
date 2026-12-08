<?php

namespace App\Http\Controllers\FrontDesk;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\CheckIn;
use App\Models\Pet;
use App\Models\PreConsultation;
use Illuminate\Http\Request;

class CheckinController extends Controller
{
    public function form(Request $request)
    {
        $data = [
            'todaysLog' => $this->todaysLog(),
            'queueCounts' => $this->queueCounts(),
        ];

        // After a scan we come back here with ?pet=ID, so a refresh does not scan again.
        if ($request->filled('pet') && ($pet = Pet::with('owner')->find($request->query('pet')))) {
            $data += $this->petPanel($pet);
        }

        return view('frontdesk.checkin', $data);
    }

    public function lookup(Request $request)
    {
        $request->validate(['rfid_serial' => ['required', 'string']]);

        $pet = Pet::with('owner')->where('rfid_serial', $request->rfid_serial)->first();

        // Tag doesn't match any pet - matches the mockup's "no pet
        // connected" state, with an inline option to link it right there.
        if (!$pet) {
            return view('frontdesk.checkin', [
                'unrecognizedTag' => $request->rfid_serial,
                'unlinkedPets' => Pet::whereNull('rfid_serial')->orderBy('pet_name')->get(),
                'todaysLog' => $this->todaysLog(),
                'queueCounts' => $this->queueCounts(),
            ]);
        }

        // Scanning only shows the pet and today's appointments. Nothing is checked in until the front desk says so.
        return redirect()->route('frontdesk.checkin', ['pet' => $pet->id]);
    }

    // The pet arrived for this appointment.
    public function arrive(Appointment $appointment)
    {
        if (!in_array($appointment->status, ['pending', 'confirmed'], true)) {
            return back()->withErrors(['checkin' => 'This appointment is already ' . str_replace('_', ' ', $appointment->status) . '.']);
        }

        $appointment->update(['status' => 'checked_in']);

        CheckIn::create([
            'pet_id' => $appointment->pet_id,
            'appointment_id' => $appointment->id,
            'checked_in_at' => now(),
        ]);

        return redirect()->route('frontdesk.checkin', ['pet' => $appointment->pet_id])
            ->with('success', ($appointment->pet->pet_name ?? 'The pet') . ' is checked in.');
    }

    // A pet without any appointment today.
    public function walkin(Pet $pet)
    {
        $hasAppointment = Appointment::where('pet_id', $pet->id)
            ->whereDate('appointment_date', today())
            ->where('status', '!=', 'cancelled')
            ->exists();

        if ($hasAppointment) {
            return back()->withErrors(['checkin' => $pet->pet_name . ' has an appointment today. Check in with that appointment.']);
        }

        $already = CheckIn::where('pet_id', $pet->id)->whereNull('appointment_id')->whereDate('checked_in_at', today())->exists();
        if (!$already) {
            CheckIn::create(['pet_id' => $pet->id, 'appointment_id' => null, 'checked_in_at' => now()]);
        }

        return redirect()->route('frontdesk.checkin', ['pet' => $pet->id])
            ->with('success', $already ? $pet->pet_name . ' was already checked in today.' : $pet->pet_name . ' is checked in as a walk-in.');
    }

    // Everything the pet panel shows: today's appointments, last visit, any AI screening.
    private function petPanel(Pet $pet): array
    {
        return [
            'pet' => $pet,
            'appointments' => Appointment::with(['services', 'vet', 'groomer'])
                ->where('pet_id', $pet->id)
                ->whereDate('appointment_date', today())
                ->where('status', '!=', 'cancelled')
                ->orderBy('appointment_time')
                ->get(),
            'walkedInToday' => CheckIn::where('pet_id', $pet->id)->whereNull('appointment_id')->whereDate('checked_in_at', today())->exists(),
            'lastVisit' => $pet->medicalRecords()->orderByDesc('record_date')->first(),
            'recentPreConsult' => PreConsultation::where('pet_id', $pet->id)->where('created_at', '>=', now()->subDays(2))->latest()->first(),
        ];
    }

    private function todaysLog()
    {
        return CheckIn::with(['pet', 'appointment'])
            ->whereDate('checked_in_at', today())
            ->orderByDesc('checked_in_at')
            ->limit(15)
            ->get();
    }

    private function queueCounts(): array
    {
        $today = Appointment::whereDate('appointment_date', today())->get();
        return [
            'done' => $today->where('status', 'completed')->count(),
            'in_progress' => $today->where('status', 'checked_in')->count(),
            'waiting' => $today->whereIn('status', ['pending', 'confirmed'])->count(),
            'total' => $today->count(),
        ];
    }
}
