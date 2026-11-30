<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\RescheduleRequest;
use App\Models\User;
use App\Notifications\AppointmentRescheduled;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

// Moving an appointment: the pet owner's request, the front desk's approval, and direct moves.
class RescheduleService
{
    private const OPEN = ['pending', 'confirmed', 'checked_in'];

    public function __construct(private ScheduleService $schedule)
    {
    }

    public function noticeDays(): int
    {
        return max(1, (int) config('clinic.reschedule_notice_days', 2));
    }

    // The last day on which the pet owner can still ask: the appointment day minus the notice days.
    public function lastRequestDay(Appointment $a): Carbon
    {
        return Carbon::parse($a->appointment_date)->startOfDay()->subDays($this->noticeDays());
    }

    // Why the pet owner cannot ask for a reschedule (null = they can).
    public function clientBlockReason(Appointment $a): ?string
    {
        if (!in_array($a->status, ['pending', 'confirmed'], true)) {
            return 'Only an appointment that is still waiting can be rescheduled.';
        }

        if ($a->is_emergency) {
            return 'Emergency (ER) visits cannot be rescheduled.';
        }

        $date = Carbon::parse($a->appointment_date)->startOfDay();

        if ($date->lt(today())) {
            return 'This appointment day has already passed.';
        }

        if ($date->isToday()) {
            return 'An appointment cannot be rescheduled on the same day, even for a different time.';
        }

        if ($date->lt(today()->addDays($this->noticeDays()))) {
            return 'A reschedule must be requested at least ' . $this->noticeDays() . ' days before the appointment (not on the day before or later). Please call the clinic.';
        }

        $max = (int) config('clinic.reschedule_max', 2);
        if ((int) $a->reschedule_count >= $max) {
            return 'This appointment was already rescheduled ' . $max . ' times.';
        }

        if ($this->pendingFor($a)) {
            return 'A reschedule request is already waiting for the front desk.';
        }

        return null;
    }

    public function pendingFor(Appointment $a): ?RescheduleRequest
    {
        return RescheduleRequest::where('appointment_id', $a->id)->where('status', 'pending')->latest('id')->first();
    }

    // ------------------------------------------------------------------
    // Free times for the page (the appointment itself never blocks its own time)
    // ------------------------------------------------------------------
    public function slots(Appointment $a, ?string $dateStr, bool $forStaff): array
    {
        try {
            $date = Carbon::createFromFormat('Y-m-d', (string) $dateStr)->startOfDay();
        } catch (\Throwable $e) {
            return ['open' => false, 'message' => 'Choose a valid date.'];
        }

        $earliest = $forStaff ? today() : today()->addDay();

        if ($date->lt($earliest)) {
            return ['open' => false, 'message' => $forStaff ? 'That date has already passed.' : 'Choose a date from tomorrow onward.'];
        }

        if ($date->gt(today()->addDays((int) config('clinic.booking_days_ahead', 60)))) {
            return ['open' => false, 'message' => 'Appointments can only be booked up to ' . (int) config('clinic.booking_days_ahead', 60) . ' days ahead.'];
        }

        if (!$this->schedule->isOpenDay($date)) {
            return ['open' => false, 'message' => 'The clinic is closed on ' . $date->format('l') . 's.'];
        }

        return [
            'open' => true,
            'slots' => $this->schedule->daySlots($date, (bool) $a->needs_vet, (bool) $a->needs_groomer, max(1, (int) $a->slot_count), null, null, $forStaff, $a->id),
        ];
    }

    // ------------------------------------------------------------------
    // The pet owner asks
    // ------------------------------------------------------------------
    public function submit(Appointment $a, User $client, string $date, string $time, ?string $reason): RescheduleRequest
    {
        if ($block = $this->clientBlockReason($a)) {
            throw ValidationException::withMessages(['new_date' => $block]);
        }

        $d = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        $time = substr($time, 0, 5);

        if ($d->lt(today()->addDay())) {
            throw ValidationException::withMessages(['new_date' => 'The new date must be tomorrow or later.']);
        }
        if ($d->gt(today()->addDays((int) config('clinic.booking_days_ahead', 60)))) {
            throw ValidationException::withMessages(['new_date' => 'That date is too far ahead.']);
        }
        if (!$this->schedule->isOpenDay($d)) {
            throw ValidationException::withMessages(['new_date' => 'The clinic is closed on that day.']);
        }
        if ($this->isSameTime($a, $d, $time)) {
            throw ValidationException::withMessages(['new_time' => 'That is the date and time you already have.']);
        }
        if (!$this->schedule->isSlotAvailable($d, $time, (bool) $a->needs_vet, (bool) $a->needs_groomer, max(1, (int) $a->slot_count), null, null, false, $a->id)) {
            throw ValidationException::withMessages(['new_time' => 'That time is not available. Please pick another time slot.']);
        }

        return RescheduleRequest::create([
            'appointment_id' => $a->id,
            'client_id' => $client->id,
            'source' => 'client',
            'status' => 'pending',
            'old_date' => substr((string) $a->appointment_date, 0, 10),
            'old_time' => substr((string) $a->appointment_time, 0, 5),
            'new_date' => $d->toDateString(),
            'new_time' => $time,
            'reason' => $reason ? trim($reason) : null,
        ]);
    }

    public function cancelRequest(RescheduleRequest $request): void
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['request' => 'This request was already answered.']);
        }

        $request->update(['status' => 'cancelled', 'decided_at' => now()]);
    }

    // ------------------------------------------------------------------
    // The front desk answers
    // ------------------------------------------------------------------

    // For the requests page: can it be approved right now, and what happens to the doctor?
    public function requestCheck(RescheduleRequest $request): array
    {
        $a = $request->appointment;

        if (!$a || !in_array($a->status, self::OPEN, true)) {
            return ['ok' => false, 'note' => 'The appointment is no longer open.'];
        }

        $date = Carbon::parse($request->new_date)->startOfDay();

        if ($date->lt(today())) {
            return ['ok' => false, 'note' => 'The requested day has already passed.'];
        }

        $place = $this->placeDoctors($a, $date, substr((string) $request->new_time, 0, 5), true);

        if ($place === null) {
            return ['ok' => false, 'note' => 'That time is no longer available.'];
        }

        return ['ok' => true, 'note' => $place[2]
            ? 'Free, but the doctor is busy then: the appointment will need a new doctor.'
            : 'The time is free' . ($a->vet_id || $a->groomer_id ? ' and the doctor stays.' : '.')];
    }

    // Returns [appointment, doctorReleased].
    public function approve(RescheduleRequest $request, User $by): array
    {
        $released = false;

        $appointment = DB::transaction(function () use ($request, $by, &$released) {
            $locked = RescheduleRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['request' => 'This request was already answered.']);
            }

            $a = Appointment::whereKey($locked->appointment_id)->lockForUpdate()->firstOrFail();

            if (!in_array($a->status, self::OPEN, true)) {
                throw ValidationException::withMessages(['request' => 'The appointment is no longer open, so it cannot be moved. Decline the request.']);
            }

            $date = Carbon::parse($locked->new_date)->startOfDay();
            $time = substr((string) $locked->new_time, 0, 5);

            if ($date->lt(today())) {
                throw ValidationException::withMessages(['request' => 'The requested day has already passed. Decline the request.']);
            }
            if (!$this->schedule->isOpenDay($date)) {
                throw ValidationException::withMessages(['request' => 'The clinic is closed on that day. Decline the request.']);
            }

            $place = $this->placeDoctors($a, $date, $time, true);

            if ($place === null) {
                throw ValidationException::withMessages(['request' => 'That time is no longer available. Decline the request, or ask the pet owner for another time.']);
            }

            [$vetId, $groomerId, $released] = $place;

            $oldWhen = $locked->old_when;

            $a->forceFill([
                'appointment_date' => $date->toDateString(),
                'appointment_time' => $time,
                'vet_id' => $vetId,
                'groomer_id' => $groomerId,
                'reschedule_count' => (int) $a->reschedule_count + 1,
            ])->save();

            $locked->update(['status' => 'approved', 'decided_by' => $by->id, 'decided_at' => now()]);

            return $a;
        });

        $this->tell($appointment, 'approved', null, null);

        return [$appointment, $released];
    }

    public function decline(RescheduleRequest $request, User $by, string $note): void
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['request' => 'This request was already answered.']);
        }

        $request->update([
            'status' => 'declined',
            'decision_note' => mb_substr(trim($note), 0, 255),
            'decided_by' => $by->id,
            'decided_at' => now(),
        ]);

        $this->tell($request->appointment, 'declined', $request->decision_note, null);
    }

    // ------------------------------------------------------------------
    // The front desk moves an appointment directly (from the Schedule tab)
    // ------------------------------------------------------------------
    // Returns [appointment, doctorReleased].
    public function moveDirect(Appointment $a, User $by, string $dateStr, string $time, ?string $note): array
    {
        $released = false;
        $oldWhen = '';

        $appointment = DB::transaction(function () use ($a, $by, $dateStr, $time, $note, &$released, &$oldWhen) {
            $locked = Appointment::whereKey($a->id)->lockForUpdate()->firstOrFail();

            if ($locked->is_emergency) {
                throw ValidationException::withMessages(['new_date' => 'Emergency (ER) visits cannot be rescheduled.']);
            }
            if (!in_array($locked->status, self::OPEN, true)) {
                throw ValidationException::withMessages(['new_date' => 'Only an appointment that has not been completed can be rescheduled.']);
            }

            $date = Carbon::createFromFormat('Y-m-d', $dateStr)->startOfDay();
            $time = substr($time, 0, 5);

            if ($date->lt(today())) {
                throw ValidationException::withMessages(['new_date' => 'The new date cannot be in the past.']);
            }
            if (!$this->schedule->isOpenDay($date)) {
                throw ValidationException::withMessages(['new_date' => 'The clinic is closed on that day.']);
            }
            if ($this->isSameTime($locked, $date, $time)) {
                throw ValidationException::withMessages(['new_time' => 'That is the date and time the appointment already has.']);
            }

            $place = $this->placeDoctors($locked, $date, $time, true);

            if ($place === null) {
                throw ValidationException::withMessages(['new_time' => 'That time is not available. Please pick another time.']);
            }

            [$vetId, $groomerId, $released] = $place;

            $oldDate = substr((string) $locked->appointment_date, 0, 10);
            $oldTime = substr((string) $locked->appointment_time, 0, 5);

            // A waiting request from the pet owner is closed: the front desk already moved it.
            RescheduleRequest::where('appointment_id', $locked->id)->where('status', 'pending')
                ->update(['status' => 'cancelled', 'decision_note' => 'The front desk moved the appointment.', 'decided_by' => $by->id, 'decided_at' => now()]);

            $record = RescheduleRequest::create([
                'appointment_id' => $locked->id,
                'client_id' => $locked->client_id,
                'source' => 'frontdesk',
                'status' => 'approved',
                'old_date' => $oldDate,
                'old_time' => $oldTime,
                'new_date' => $date->toDateString(),
                'new_time' => $time,
                'decision_note' => $note ? trim($note) : null,
                'decided_by' => $by->id,
                'decided_at' => now(),
            ]);

            $oldWhen = Carbon::parse($oldDate)->format('M d, Y') . ' · ' . \App\Services\ScheduleService::slotLabel((int) substr($oldTime, 0, 2), max(1, (int) $locked->slot_count));

            $locked->forceFill([
                'appointment_date' => $date->toDateString(),
                'appointment_time' => $time,
                'vet_id' => $vetId,
                'groomer_id' => $groomerId,
            ])->save();

            return $locked;
        });

        $this->tell($appointment, 'moved', $note, $oldWhen);

        return [$appointment, $released];
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------
    private function isSameTime(Appointment $a, Carbon $date, string $time): bool
    {
        return $date->toDateString() === substr((string) $a->appointment_date, 0, 10)
            && substr($time, 0, 5) === substr((string) $a->appointment_time, 0, 5);
    }

    /**
     * Can the appointment take this new time? Returns [vetId, groomerId, doctorReleased] or null.
     * The doctor stays when free at the new time. When the doctor is busy but there is still room,
     * the appointment goes back to "needs a doctor".
     */
    private function placeDoctors(Appointment $a, Carbon $date, string $time, bool $forStaff): ?array
    {
        $slots = max(1, (int) $a->slot_count);
        $vet = $a->needs_vet ? $a->vet_id : null;
        $groomer = $a->needs_groomer ? $a->groomer_id : null;

        if ($this->schedule->isSlotAvailable($date, $time, (bool) $a->needs_vet, (bool) $a->needs_groomer, $slots, $vet, $groomer, $forStaff, $a->id)) {
            return [$vet, $groomer, false];
        }

        if (($vet || $groomer) && $this->schedule->isSlotAvailable($date, $time, (bool) $a->needs_vet, (bool) $a->needs_groomer, $slots, null, null, $forStaff, $a->id)) {
            return [null, null, true];
        }

        return null;
    }

    private function tell(Appointment $appointment, string $kind, ?string $note, ?string $oldWhen): void
    {
        $appointment->refresh()->loadMissing('pet', 'client');

        if (!$appointment->client) {
            return;      // walk-in owners have no account to notify
        }

        try {
            $appointment->client->notify(new AppointmentRescheduled($appointment, $kind, $note, $oldWhen));
        } catch (\Throwable $e) {
            Log::warning('Reschedule notification failed: ' . $e->getMessage());
        }
    }
}