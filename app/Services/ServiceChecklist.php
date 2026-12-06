<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Billing;
use App\Models\Inventory;
use App\Models\InventoryLog;
use App\Models\User;
use App\Models\Vaccination;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// The visit checklist: which services of an appointment are done.
class ServiceChecklist
{
    private const VACCINATION_NOTE = 'Recorded from the visit checklist';

    // A consultation entry was saved for the appointment: its check-up / consultation / ER lines are done.
    public static function markConsultationDone(int $appointmentId, ?int $userId): void
    {
        AppointmentService::with('service')
            ->where('appointment_id', $appointmentId)
            ->whereNull('done_at')
            ->get()
            ->filter(fn ($line) => $line->requires_consultation)
            ->each(fn ($line) => $line->forceFill(['done_at' => now(), 'done_by' => $userId])->save());

        self::completeIfAllDone($appointmentId);
    }

    // When every service of a visit is done, the visit is finished and leaves the schedule.
    public static function completeIfAllDone(int $appointmentId): bool
    {
        $appointment = Appointment::with('services')->find($appointmentId);

        if (!$appointment || !in_array($appointment->status, ['pending', 'confirmed', 'checked_in'], true)) {
            return false;
        }

        if ($appointment->services->isEmpty() || $appointment->services->contains(fn ($l) => $l->done_at === null)) {
            return false;
        }

        $appointment->update(['status' => 'completed']);

        return true;
    }

    // The ✔ Done button (services that do not need a consultation entry).
    public function markDone(AppointmentService $line, User $user): string
    {
        $this->authorize($line, $user);

        if ($line->requires_consultation) {
            throw ValidationException::withMessages([
                'service' => 'This service is completed by saving a consultation entry. Use “New consultation entry”.',
            ]);
        }

        if ($line->is_done) {
            return $line->service_name . ' was already marked done.';
        }

        $message = $line->service_name . ' marked done.';
        $stock = ['taken' => [], 'short' => []];

        DB::transaction(function () use ($line, $user, &$message, &$stock) {
            $line->forceFill(['done_at' => now(), 'done_by' => $user->id])->save();

            // A vaccination also goes into the pet's vaccination history (once per day).
            $service = $line->service;
            if ($user->role === 'vet' && $service && mb_strtolower((string) $service->category) === 'vaccinations') {
                $pet = $line->appointment->pet;

                $exists = Vaccination::where('pet_id', $pet->id)
                    ->where('vaccine_name', $line->service_name)
                    ->whereDate('date_given', today())
                    ->where('status', 'given')
                    ->exists();

                if (!$exists) {
                    Vaccination::create([
                        'pet_id' => $pet->id,
                        'vet_id' => $user->id,
                        'vaccine_name' => $line->service_name,
                        'date_given' => today(),
                        'administered_time' => now()->format('H:i'),
                        'due_date' => today()->addYear(),
                        'status' => 'given',
                        'is_external' => false,
                        'notes' => self::VACCINATION_NOTE,
                    ]);

                    $message = $line->service_name . " marked done and recorded in {$pet->pet_name}'s vaccinations (next dose due " . today()->addYear()->format('M d, Y') . ').';
                }
            }

            // The materials this service uses come out of the inventory by themselves.
            $stock = $this->takeMaterials($line, $user);
        });

        if ($stock['taken']) {
            $message .= ' Taken from stock: ' . implode(', ', $stock['taken']) . '.';
        }
        if ($stock['short']) {
            $message .= ' Not enough stock of ' . implode(', ', $stock['short']) . ', so please record it by hand.';
        }

        if (self::completeIfAllDone($line->appointment_id)) {
            $message .= ' All services are done, so this visit is finished and leaves the schedule.';
        }

        return $message;
    }

    // Undo, for a click by mistake.
    public function markUndone(AppointmentService $line, User $user): string
    {
        $this->authorize($line, $user);

        if ($line->requires_consultation) {
            throw ValidationException::withMessages([
                'service' => 'This service is done through its consultation entries, so it cannot be undone here.',
            ]);
        }

        DB::transaction(function () use ($line) {
            // Put the materials back into the inventory (stops here when they are already on a bill).
            $this->restoreMaterials($line);

            $line->forceFill(['done_at' => null, 'done_by' => null])->save();

            // Take back the vaccination that the Done button recorded.
            Vaccination::where('pet_id', $line->appointment->pet_id)
                ->where('vaccine_name', $line->service_name)
                ->whereDate('date_given', today())
                ->where('notes', self::VACCINATION_NOTE)
                ->delete();

            // A finished visit that is not billed yet is open again.
            $appointment = Appointment::find($line->appointment_id);
            $billed = Billing::where('appointment_id', $line->appointment_id)->where('payment_status', '!=', 'void')->exists();

            if ($appointment && $appointment->status === 'completed' && !$billed) {
                $appointment->update(['status' => 'confirmed']);
            }
        });

        return $line->service_name . ' is marked as not done again. Its materials are back in the inventory.';
    }

    // Takes what the service uses from the stock. Returns what was taken and what was short.
    private function takeMaterials(AppointmentService $line, User $user): array
    {
        $line->loadMissing('service.materials.inventory', 'appointment.pet');

        $taken = [];
        $short = [];
        $pet = $line->appointment->pet;
        $stock = app(StockService::class);

        foreach ($line->service?->materials ?? [] as $material) {
            $item = $material->inventory;

            if (!$item) {
                continue;
            }

            try {
                $stock->take(
                    $item->id,
                    (int) $material->quantity,
                    'Used for ' . $line->service_name . ' on ' . ($pet->pet_name ?? 'a patient'),
                    $user->id,
                    $pet->id ?? null,
                    $line->appointment_id,
                    (bool) $material->billable,
                    null,
                    $line->id
                );

                $taken[] = $material->quantity . ' ' . $item->item_name;
            } catch (ValidationException $e) {
                $short[] = $item->item_name;
            }
        }

        return ['taken' => $taken, 'short' => $short];
    }

    // Undo: the materials go back into the inventory, unless they are already on a bill.
    private function restoreMaterials(AppointmentService $line): void
    {
        $logs = InventoryLog::where('service_line_id', $line->id)->get();

        if ($logs->isEmpty()) {
            return;
        }

        if ($logs->contains(fn ($l) => $l->billed_item_id !== null)) {
            throw ValidationException::withMessages([
                'service' => 'The materials of this service are already on an invoice. Remove them from the invoice first.',
            ]);
        }

        $lowStock = app(LowStockService::class);

        foreach ($logs as $log) {
            $item = Inventory::whereKey($log->inventory_id)->lockForUpdate()->first();

            if ($item) {
                $item->increment('quantity', $log->quantity_taken);
            }

            $log->delete();

            if ($item) {
                $lowStock->check($item);
            }
        }
    }

    // The time of each service inside the appointment, one after the other.
    public function timeline(Appointment $appointment, $lines)
    {
        if ($appointment->is_emergency) {
            return $lines->map(fn ($l) => (object) ['line' => $l, 'start' => null, 'end' => null]);
        }

        $cursor = Carbon::createFromFormat('H:i', substr((string) $appointment->appointment_time, 0, 5));

        return $lines->map(function ($l) use (&$cursor) {
            $start = $cursor->copy();
            $cursor = $cursor->copy()->addMinutes(max(5, (int) ($l->duration_minutes ?: 15)));

            return (object) ['line' => $l, 'start' => $start, 'end' => $cursor->copy()];
        });
    }

    // Only the assigned vet marks vet services; only the assigned groomer marks grooming.
    private function authorize(AppointmentService $line, User $user): void
    {
        $line->loadMissing('service', 'appointment');
        $appointment = $line->appointment;

        if (!in_array($user->role, ['vet', 'groomer'], true)) {
            abort(403);
        }

        if ($appointment->status === 'cancelled') {
            throw ValidationException::withMessages(['service' => 'This appointment was cancelled.']);
        }

        if ($appointment->status === 'no_show') {
            throw ValidationException::withMessages(['service' => 'This appointment was marked as a no-show.']);
        }

        if ($line->provider_role !== $user->role) {
            throw ValidationException::withMessages([
                'service' => $user->role === 'vet' ? 'Grooming is marked done by the groomer.' : 'This service is done by the veterinarian.',
            ]);
        }

        $assigned = $user->role === 'vet' ? $appointment->vet_id : $appointment->groomer_id;

        if ((int) $assigned !== (int) $user->id) {
            throw ValidationException::withMessages([
                'service' => 'This appointment is not assigned to you. Ask the front desk to assign it first.',
            ]);
        }
    }
}