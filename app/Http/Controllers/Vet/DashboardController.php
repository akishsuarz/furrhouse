<?php

namespace App\Http\Controllers\Vet;

use App\Http\Controllers\Controller;
use App\Models\MedicalRecord;
use App\Models\PreConsultation;
use App\Services\StaffScheduleService;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(StaffScheduleService $staff)
    {
        // Today's appointments assigned to this vet (with the owner's AI chat input).
        $today = $staff->forDay('vet', Auth::id(), today(), false);

        // Pet owners who used the AI chat recently: read before their visit.
        $aiInputs = PreConsultation::with('pet.owner')
            ->where('created_at', '>=', now()->subDays(14))
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->filter(fn ($p) => $p->pet)
            ->unique('pet_id')
            ->take(5)
            ->values();

        // Follow-ups planned in consultations, coming up in the next 7 days.
        $followUps = MedicalRecord::with('pet.owner')
            ->whereNotNull('follow_up_date')
            ->whereBetween('follow_up_date', [today(), today()->addDays(7)])
            ->orderBy('follow_up_date')
            ->limit(8)
            ->get()
            ->filter(fn ($r) => $r->pet)
            ->values();

        return view('vet.dashboard', $today + compact('aiInputs', 'followUps'));
    }
}