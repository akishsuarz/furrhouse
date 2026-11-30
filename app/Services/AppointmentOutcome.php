<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\AppointmentNoShow;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

// How an appointment can end without the visit happening.
class AppointmentOutcome
{
    public const REASONS = [
        'owner_absent' => 'The owner did not arrive',
        'owner_phoned' => 'The owner cancelled by phone',
        'pet_unwell' => 'The pet was unwell, to be rescheduled',
        'er_not_arrived' => 'ER: the pet did not arrive within 2 hours',
        'other' => 'Other reason',
    ];

    public function markNoShow(Appointment $appointment, User $by, string $reasonKey, ?string $note): void
    {
        if (!in_array($appointment->status, ['pending', 'confirmed', 'checked_in'], true)) {
            throw ValidationException::withMessages(['reason' => 'Only an appointment that has not been completed can be marked as a no-show.']);
        }

        $note = trim((string) $note);

        if ($reasonKey === 'other' && $note === '') {
            throw ValidationException::withMessages(['reason' => 'Please write the reason for the no-show.']);
        }

        $reason = self::REASONS[$reasonKey] ?? self::REASONS['other'];
        if ($note !== '') {
            $reason .= ': ' . $note;
        }

        $appointment->forceFill([
            'status' => 'no_show',
            'no_show_reason' => mb_substr($reason, 0, 255),
            'no_show_at' => now(),
            'no_show_by' => $by->id,
        ])->save();

        // Let the pet owner know (walk-in owners have no account).
        $appointment->loadMissing('pet', 'client');

        if ($appointment->client) {
            try {
                $appointment->client->notify(new AppointmentNoShow($appointment));
            } catch (\Throwable $e) {
                Log::warning('No-show notification failed: ' . $e->getMessage());
            }
        }
    }
}