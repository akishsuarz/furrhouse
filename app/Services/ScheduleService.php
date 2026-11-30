<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\User;
use Carbon\Carbon;

// The clinic calendar: which hourly slots exist, and which are still free.
class ScheduleService
{
    /** Working hours split around lunch, e.g. [[7,8,9,10,11],[13,14,15,16,17]]. */
    public function sessions(): array
    {
        $open = (int) config('clinic.open_hour', 7);
        $close = (int) config('clinic.close_hour', 18);
        $lunchStart = (int) config('clinic.lunch_start', 12);
        $lunchEnd = (int) config('clinic.lunch_end', 13);

        $morning = $lunchStart > $open ? range($open, $lunchStart - 1) : [];
        $afternoon = $close > $lunchEnd ? range($lunchEnd, $close - 1) : [];

        return array_values(array_filter([$morning, $afternoon]));
    }

    public function isOpenDay(Carbon $date): bool
    {
        return !in_array($date->dayOfWeek, (array) config('clinic.closed_days', [0]), true);
    }

    // Is the clinic open right now (lunch included, so emergencies can still come in)?
    public function isWithinOpeningHours(?Carbon $now = null): bool
    {
        $now ??= now();

        if (!$this->isOpenDay($now)) {
            return false;
        }

        $minutes = $now->hour * 60 + $now->minute;

        return $minutes >= (int) config('clinic.open_hour', 7) * 60
            && $minutes < (int) config('clinic.close_hour', 18) * 60;
    }

    // "Mon–Sat · 7:00 AM – 6:00 PM (lunch 12:00 – 1:00 PM)"
    public function hoursText(): string
    {
        $names = [0 => 'Sun', 1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat'];
        $closed = (array) config('clinic.closed_days', [0]);
        $openDays = array_values(array_diff(array_keys($names), $closed));
        $days = count($openDays) === 7 ? 'Every day' : (count($openDays) ? $names[reset($openDays)] . '–' . $names[end($openDays)] : 'Closed');

        $open = Carbon::createFromTime((int) config('clinic.open_hour', 7))->format('g:i A');
        $close = Carbon::createFromTime((int) config('clinic.close_hour', 18))->format('g:i A');
        $lunch = self::slotLabel((int) config('clinic.lunch_start', 12), (int) config('clinic.lunch_end', 13) - (int) config('clinic.lunch_start', 12));

        return "{$days} · {$open} – {$close} (lunch {$lunch})";
    }

    // "9:00 – 10:00 AM", or "11:00 AM – 1:00 PM" when it crosses noon.
    public static function slotLabel(int $hour, int $slots = 1): string
    {
        $start = Carbon::createFromTime($hour, 0);
        $end = Carbon::createFromTime(min(23, $hour + max(1, $slots)), 0);

        if ($start->format('A') === $end->format('A')) {
            return $start->format('g:i') . ' – ' . $end->format('g:i A');
        }

        return $start->format('g:i A') . ' – ' . $end->format('g:i A');
    }

    // One slot per hour of service time (at least one).
    public function slotsNeeded(int $minutes): int
    {
        return max(1, (int) ceil($minutes / 60));
    }

    // How many active vets / groomers there are to take appointments.
    public function capacity(string $role): int
    {
        return User::where('role', $role)->where('is_active', true)->count();
    }

    /**
     * Every slot of one day for a booking that needs a vet and/or a groomer for
     * $slotCount hours in a row. Each row says whether it can still be booked.
     *
     * $vetId / $groomerId: when the front desk has already chosen a doctor, only the
     * times that doctor is free are offered.
     * $forStaff: the front desk may book the current hour; pet owners need notice.
     */
    public function daySlots(
        Carbon $date,
        bool $needsVet,
        bool $needsGroomer,
        int $slotCount,
        ?int $vetId = null,
        ?int $groomerId = null,
        bool $forStaff = false,
        ?int $ignoreAppointmentId = null
    ): array {
        $slotCount = max(1, $slotCount);
        [$vetLoad, $groomerLoad, $assignedVet, $assignedGroomer] = $this->loadFor($date, $ignoreAppointmentId);
        $vetCapacity = $this->capacity('vet');
        $groomerCapacity = $this->capacity('groomer');
        $earliest = $forStaff
            ? now()->startOfHour()
            : now()->addMinutes((int) config('clinic.min_notice_minutes', 60));

        $lunchStart = (int) config('clinic.lunch_start', 12);
        $lunchEnd = (int) config('clinic.lunch_end', 13);

        $rows = [];

        foreach ($this->sessions() as $sessionIndex => $hours) {
            // Lunch row between the morning and the afternoon.
            if ($sessionIndex > 0) {
                $rows[] = [
                    'time' => null,
                    'label' => self::slotLabel($lunchStart, $lunchEnd - $lunchStart),
                    'available' => false,
                    'note' => 'Lunch break',
                    'lunch' => true,
                ];
            }

            foreach ($hours as $index => $hour) {
                $note = null;

                if ($needsVet && $vetCapacity === 0) {
                    $note = 'No vet on duty';
                } elseif ($needsGroomer && $groomerCapacity === 0) {
                    $note = 'No groomer on duty';
                } elseif ($index + $slotCount > count($hours)) {
                    // The visit would run into lunch or past closing time.
                    $note = 'Not enough time';
                } elseif ($date->copy()->setTime($hour, 0)->lt($earliest)) {
                    $note = 'Passed';
                } else {
                    for ($i = 0; $i < $slotCount; $i++) {
                        $h = $hours[$index + $i];

                        $vetFull = $needsVet && ($vetLoad[$h] ?? 0) >= $vetCapacity;
                        $groomerFull = $needsGroomer && ($groomerLoad[$h] ?? 0) >= $groomerCapacity;
                        if ($vetFull || $groomerFull) {
                            $note = 'Fully booked';
                            break;
                        }

                        $vetTaken = $needsVet && $vetId && ($assignedVet[$vetId][$h] ?? 0) > 0;
                        $groomerTaken = $needsGroomer && $groomerId && ($assignedGroomer[$groomerId][$h] ?? 0) > 0;
                        if ($vetTaken || $groomerTaken) {
                            $note = 'Doctor busy';
                            break;
                        }
                    }
                }

                $rows[] = [
                    'time' => sprintf('%02d:00', $hour),
                    'label' => self::slotLabel($hour, $slotCount),
                    'available' => $note === null,
                    'note' => $note,
                    'lunch' => false,
                ];
            }
        }

        return $rows;
    }

    // Is this exact start time free for a booking like this one?
    public function isSlotAvailable(
        Carbon $date,
        string $time,
        bool $needsVet,
        bool $needsGroomer,
        int $slotCount,
        ?int $vetId = null,
        ?int $groomerId = null,
        bool $forStaff = false,
        ?int $ignoreAppointmentId = null
    ): bool {
        $time = substr($time, 0, 5);

        foreach ($this->daySlots($date, $needsVet, $needsGroomer, $slotCount, $vetId, $groomerId, $forStaff, $ignoreAppointmentId) as $slot) {
            if ($slot['time'] === $time) {
                return $slot['available'];
            }
        }

        return false;
    }

    /**
     * Another appointment that already uses this doctor at an overlapping time
     * (null when the doctor is free). Emergency visits are never counted.
     */
    public function staffConflict(Appointment $appointment, string $role, int $staffId): ?Appointment
    {
        $field = $role === 'groomer' ? 'groomer_id' : 'vet_id';
        $start = (int) substr((string) $appointment->appointment_time, 0, 2);
        $end = $start + max(1, (int) $appointment->slot_count);

        return Appointment::with('pet')
            ->whereDate('appointment_date', $appointment->appointment_date)
            ->where($field, $staffId)
            ->where('id', '!=', $appointment->id)
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->where('is_emergency', false)
            ->get()
            ->first(function ($other) use ($start, $end) {
                $otherStart = (int) substr((string) $other->appointment_time, 0, 2);
                $otherEnd = $otherStart + max(1, (int) $other->slot_count);

                return $otherStart < $end && $start < $otherEnd;
            });
    }

    /**
     * How many vets / groomers are already booked in each hour of the day, and
     * which doctor is booked when. Returns:
     *   [vetByHour, groomerByHour, assignedVet[id][hour], assignedGroomer[id][hour]]
     * Emergency visits are not counted: they are handled by the front desk on
     * top of the normal schedule.
     */
    public function loadFor(Carbon $date, ?int $ignoreAppointmentId = null): array
    {
        $vet = [];
        $groomer = [];
        $assignedVet = [];
        $assignedGroomer = [];

        $appointments = Appointment::whereDate('appointment_date', $date->toDateString())
            ->where('status', '!=', 'cancelled')
            ->where('is_emergency', false)
            ->when($ignoreAppointmentId, fn ($q) => $q->where('id', '!=', $ignoreAppointmentId))
            ->get(['id', 'appointment_time', 'slot_count', 'needs_vet', 'needs_groomer', 'vet_id', 'groomer_id']);

        foreach ($appointments as $a) {
            $startHour = (int) substr((string) $a->appointment_time, 0, 2);

            for ($i = 0; $i < max(1, (int) $a->slot_count); $i++) {
                $hour = $startHour + $i;

                if ($a->needs_vet) {
                    $vet[$hour] = ($vet[$hour] ?? 0) + 1;
                    if ($a->vet_id) {
                        $assignedVet[$a->vet_id][$hour] = ($assignedVet[$a->vet_id][$hour] ?? 0) + 1;
                    }
                }

                if ($a->needs_groomer) {
                    $groomer[$hour] = ($groomer[$hour] ?? 0) + 1;
                    if ($a->groomer_id) {
                        $assignedGroomer[$a->groomer_id][$hour] = ($assignedGroomer[$a->groomer_id][$hour] ?? 0) + 1;
                    }
                }
            }
        }

        return [$vet, $groomer, $assignedVet, $assignedGroomer];
    }
}