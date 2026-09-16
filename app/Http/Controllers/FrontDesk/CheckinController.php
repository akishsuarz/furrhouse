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
    public function form()
    {
        return view('frontdesk.checkin', [
            'todaysLog' => $this->todaysLog(),
            'queueCounts' => $this->queueCounts(),
        ]);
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

        $todays_appointment = Appointment::where('pet_id', $pet->id)
            ->whereDate('appointment_date', today())
            ->whereIn('status', ['pending', 'confirmed'])
            ->first();

        if ($todays_appointment) {
            $todays_appointment->update(['status' => 'checked_in']);
        }

        CheckIn::create([
            'pet_id' => $pet->id,
            'appointment_id' => $todays_appointment?->id,
            'checked_in_at' => now(),
        ]);

        $lastVisit = $pet->medicalRecords()->orderByDesc('record_date')->first();
        $recentPreConsult = PreConsultation::where('pet_id', $pet->id)
            ->where('created_at', '>=', now()->subDays(2))
            ->latest()->first();

        return view('frontdesk.checkin', [
            'pet' => $pet,
            'appointment' => $todays_appointment,
            'lastVisit' => $lastVisit,
            'recentPreConsult' => $recentPreConsult,
            'todaysLog' => $this->todaysLog(),
            'queueCounts' => $this->queueCounts(),
        ]);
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
