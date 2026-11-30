<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\BillingItem;
use App\Models\Pet;
use App\Models\PreConsultation;
use Illuminate\Support\Facades\Auth;

// A full profile page for one of the logged-in client's pets.
class PetProfileController extends Controller
{
    public function show(Pet $pet)
    {
        abort_unless($pet->owner_id === Auth::id(), 403);

        $pet->load([
            'medicalRecords' => fn ($q) => $q->orderByDesc('record_date')->orderByDesc('id'),
            'medicalRecords.vet',
            'vaccinations' => fn ($q) => $q->orderByDesc('date_given')->orderByDesc('id'),
            'appointments' => fn ($q) => $q->orderByDesc('appointment_date')->orderByDesc('appointment_time'),
            'appointments.services',
            'appointments.payment',
        ]);

        $preConsultations = PreConsultation::where('pet_id', $pet->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // Next appointment that hasn't happened or been cancelled.
        $today = today()->toDateString();
        $nextAppointment = $pet->appointments
            ->filter(fn ($a) => $a->appointment_date >= $today && !in_array($a->status, ['completed', 'cancelled', 'no_show']))
            ->sortBy(fn ($a) => $a->appointment_date . ' ' . $a->appointment_time)
            ->first();

        // The newest record of each vaccine decides where it stands (they are sorted newest first).
        // "Needs attention" = declined, due within 30 days, or overdue.
        $latestByVaccine = $pet->vaccinations
            ->groupBy(fn ($v) => mb_strtolower($v->vaccine_name))
            ->map->first();
        $vaccinesDue = $latestByVaccine
            ->filter(fn ($v) => $v->status === 'declined' || ($v->due_date && $v->due_date->lte(now()->addDays(30))))
            ->count();

        return view('client.pet_profile', [
            'pet' => $pet,
            'preConsultations' => $preConsultations,
            'nextAppointment' => $nextAppointment,
            'lastVisit' => $pet->medicalRecords->first()?->record_date,
            'totalCheckups' => $pet->medicalRecords->count(),
            'vaccinesDue' => $vaccinesDue,
            'latestVaccineIds' => $latestByVaccine->pluck('id')->all(),
            // Surgeries and procedures from this pet's bills (recorded in the pet record).
            'procedures' => BillingItem::proceduresForPet($pet->id),
        ]);
    }
}