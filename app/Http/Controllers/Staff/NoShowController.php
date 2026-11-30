<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Services\AppointmentOutcome;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

// "Mark as no-show": the visit did not happen, and why.
class NoShowController extends Controller
{
    public function store(Request $request, Appointment $appointment, AppointmentOutcome $outcome)
    {
        $user = Auth::user();

        // The front desk can mark any appointment. Vets and groomers only their own.
        $allowed = $user->role === 'frontdesk'
            || ($user->role === 'vet' && (int) $appointment->vet_id === (int) $user->id)
            || ($user->role === 'groomer' && (int) $appointment->groomer_id === (int) $user->id);

        abort_unless($allowed, 403);

        $data = $request->validate([
            'reason' => ['required', Rule::in(array_keys(AppointmentOutcome::REASONS))],
            'note' => ['nullable', 'string', 'max:150'],
        ], [
            'reason.required' => 'Please choose why the visit did not happen.',
        ]);

        $outcome->markNoShow($appointment, $user, $data['reason'], $data['note'] ?? null);

        return back()->with('success', 'Marked as a no-show. The time slot is free again.');
    }
}