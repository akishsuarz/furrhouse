<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\MedicalRecord;
use App\Models\PreConsultation;
use Carbon\Carbon;

// What a vet or a groomer has to do on a given day, with the checklist of each visit.
class StaffScheduleService
{
    public function __construct(private ServiceChecklist $checklist)
    {
    }

    /**
     * $includeFinished: also list visits that are completed or marked as no-show
     * (they are hidden by default: a finished visit leaves the schedule).
     */
    public function forDay(string $role, int $userId, Carbon $date, bool $everyone, bool $includeFinished = false): array
    {
        $field = $role === 'groomer' ? 'groomer_id' : 'vet_id';
        $needs = $role === 'groomer' ? 'needs_groomer' : 'needs_vet';

        $appointments = Appointment::with(['pet.owner', 'client', 'services.service.materials.inventory', 'services.doneBy', 'vet', 'groomer'])
            ->whereDate('appointment_date', $date->toDateString())
            ->where('status', '!=', 'cancelled')
            ->when(!$includeFinished, fn ($q) => $q->whereNotIn('status', ['completed', 'no_show']))
            ->where($needs, true)
            ->when(!$everyone, fn ($q) => $q->where($field, $userId))
            ->orderByDesc('is_emergency')
            ->orderBy('appointment_time')
            ->get();

        // The owner's latest AI chat input (last 14 days) for each pet, read before the check-up.
        $aiByPet = $role === 'vet'
            ? PreConsultation::whereIn('pet_id', $appointments->pluck('pet_id')->unique())
                ->where('created_at', '>=', now()->subDays(14))
                ->orderByDesc('created_at')
                ->get()
                ->groupBy('pet_id')
            : collect();

        // How many consultation entries each appointment has.
        $entryCounts = MedicalRecord::whereIn('appointment_id', $appointments->pluck('id'))
            ->selectRaw('appointment_id, count(*) as total')
            ->groupBy('appointment_id')
            ->pluck('total', 'appointment_id');

        $items = $appointments->map(function ($a) use ($role, $aiByPet, $entryCounts) {
            // Only the services THIS kind of staff member performs, in the order of the visit.
            $lines = $a->services
                ->filter(fn ($s) => $s->provider_role === $role)
                ->sortBy('id')
                ->values();

            $timed = $this->checklist->timeline($a, $lines);

            // Older appointments have no service rows, only the text.
            $todo = $lines->pluck('service_name')->values();
            if ($todo->isEmpty() && $a->services->isEmpty()) {
                $todo = collect([$a->service_type]);
            }

            return (object) [
                'appointment' => $a,
                'lines' => $timed,
                'todo' => $todo,
                'totalCount' => $lines->count(),
                'doneCount' => $lines->filter(fn ($l) => $l->is_done)->count(),
                'entries' => (int) ($entryCounts[$a->id] ?? 0),
                'ai' => $aiByPet->get($a->pet_id)?->first(),
                'aiCount' => $aiByPet->get($a->pet_id)?->count() ?? 0,
            ];
        });

        // Every task of the day in time order (the clickable "Services to do" list).
        $tasks = $items->flatMap(fn ($i) => $i->lines->map(fn ($t) => (object) [
            'appointment' => $i->appointment,
            'line' => $t->line,
            'start' => $t->start,
            'end' => $t->end,
            'entries' => $i->entries,
        ]))->values();

        // Per service: how many there are today, and how many are done.
        $serviceTotals = $tasks
            ->groupBy(fn ($t) => $t->line->service_name)
            ->map(fn ($group) => [
                'total' => $group->count(),
                'done' => $group->filter(fn ($t) => $t->line->is_done)->count(),
            ])
            ->sortKeys();

        // Progress of the whole day: the finished visits that are hidden still count as done.
        $progressTotal = $items->sum('totalCount');
        $progressDone = $items->sum('doneCount');

        if (!$includeFinished) {
            $finished = AppointmentService::with('service')
                ->whereHas('appointment', fn ($q) => $q
                    ->whereDate('appointment_date', $date->toDateString())
                    ->where('status', 'completed')
                    ->where($needs, true)
                    ->when(!$everyone, fn ($w) => $w->where($field, $userId)))
                ->get()
                ->filter(fn ($l) => $l->provider_role === $role);

            $progressTotal += $finished->count();
            $progressDone += $finished->filter(fn ($l) => $l->is_done)->count();
        }

        // The next 7 days, so the staff member can see what is coming.
        $counts = Appointment::selectRaw('appointment_date, count(*) as total')
            ->whereBetween('appointment_date', [$date->toDateString(), $date->copy()->addDays(6)->toDateString()])
            ->where('status', '!=', 'cancelled')
            ->when(!$includeFinished, fn ($q) => $q->whereNotIn('status', ['completed', 'no_show']))
            ->where($needs, true)
            ->when(!$everyone, fn ($q) => $q->where($field, $userId))
            ->groupBy('appointment_date')
            ->pluck('total', 'appointment_date');

        $week = collect(range(0, 6))->map(function ($i) use ($date, $counts) {
            $d = $date->copy()->addDays($i);
            $iso = $d->toDateString();

            return (object) [
                'date' => $iso,
                'label' => $d->format('D'),
                'day' => $d->format('j'),
                'total' => (int) ($counts[$iso] ?? 0),
            ];
        });

        // Vets are told when emergencies are still waiting for a vet.
        $unassignedEmergencies = $role === 'vet'
            ? Appointment::where('is_emergency', true)
                ->whereNull('vet_id')
                ->whereNotIn('status', ['completed', 'cancelled', 'no_show'])
                ->count()
            : 0;

        return [
            'items' => $items,
            'tasks' => $tasks,
            'serviceTotals' => $serviceTotals,
            'progressTotal' => $progressTotal,
            'progressDone' => $progressDone,
            'week' => $week,
            'unassignedEmergencies' => $unassignedEmergencies,
        ];
    }
}