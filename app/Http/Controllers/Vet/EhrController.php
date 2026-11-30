<?php

namespace App\Http\Controllers\Vet;

use App\Http\Controllers\Controller;
use App\Models\BillingItem;
use App\Models\IdexxSyncQueue;
use App\Models\Inventory;
use App\Models\MedicalRecord;
use App\Models\Pet;
use App\Models\PreConsultation;
use App\Models\Service;
use App\Models\Vaccination;
use App\Notifications\VaccinationDeclined;
use App\Services\StockService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EhrController extends Controller
{
    // Patient Records: search, then click a pet to open its complete health record.
    public function index(Request $request)
    {
        // Older links (dashboard, schedule) still pass ?pet_id=...: send them to the pet's record.
        if ($request->filled('pet_id')) {
            return redirect()->route('vet.patient', array_filter([
                'pet' => $request->input('pet_id'),
                'appointment_id' => $request->input('appointment_id'),
            ]));
        }

        $search = trim((string) $request->input('search', ''));
        $matches = collect();
        $aiInputs = collect();
        $recent = collect();

        if ($search !== '') {
            $matches = Pet::with('owner')
                ->searchPetOrOwner($search)
                ->orderBy('pet_name')
                ->limit(40)
                ->get();
        } else {
            // Pets whose owner used the AI chat in the last 14 days (read before the visit).
            $aiInputs = PreConsultation::with('pet.owner')
                ->where('created_at', '>=', now()->subDays(14))
                ->orderByDesc('created_at')
                ->limit(40)
                ->get()
                ->filter(fn ($p) => $p->pet)
                ->unique('pet_id')
                ->take(8)
                ->values();

            // Pets this vet saw most recently.
            $recent = MedicalRecord::with('pet.owner')
                ->where('vet_id', Auth::id())
                ->orderByDesc('record_date')->orderByDesc('id')
                ->limit(40)
                ->get()
                ->filter(fn ($r) => $r->pet)
                ->unique('pet_id')
                ->take(8)
                ->values();
        }

        return view('vet.ehr', compact('search', 'matches', 'aiInputs', 'recent'));
    }

    // The complete health record of one pet.
    public function patient(Request $request, Pet $pet)
    {
        $pet->load([
            'owner',
            'vaccinations' => fn ($q) => $q->orderByDesc('date_given')->orderByDesc('id'),
            'vaccinations.vet',
            'medicalRecords' => fn ($q) => $q->orderByDesc('record_date')->orderByDesc('id'),
            'medicalRecords.vet',
            'medicalRecords.prescriptionItems',
            'appointments' => fn ($q) => $q->orderByDesc('appointment_date')->orderByDesc('appointment_time')->limit(25),
            'appointments.services',
            'appointments.vet',
        ]);

        $preConsultations = PreConsultation::where('pet_id', $pet->id)
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        $lastRecord = $pet->medicalRecords->first();
        $lastVisit = $lastRecord ? Carbon::parse($lastRecord->record_date)->endOfDay() : null;

        // What the owner told the AI chat AFTER the last visit: the input to read before the next one.
        $newInputs = $preConsultations
            ->filter(fn ($p) => !$lastVisit || $p->created_at->gt($lastVisit))
            ->values();

        // Every prescription, structured or written as plain text.
        $medicines = $pet->medicalRecords
            ->filter(fn ($r) => $r->prescriptionItems->isNotEmpty() || filled($r->prescription))
            ->values();

        $weights = $pet->medicalRecords->filter(fn ($r) => $r->weight_kg !== null)->sortBy('record_date')->values();

        $today = today()->toDateString();
        $todayAppointment = $pet->appointments->first(
            fn ($a) => substr((string) $a->appointment_date, 0, 10) === $today
                && !in_array($a->status, ['completed', 'cancelled', 'no_show'], true)
        );

        // The newest record of each vaccine decides where it stands (vaccinations are sorted newest first).
        $latestByVaccine = $pet->vaccinations
            ->groupBy(fn ($v) => mb_strtolower($v->vaccine_name))
            ->map->first();

        $vaccinesDue = $latestByVaccine
            ->filter(fn ($v) => $v->status === 'declined' || ($v->due_date && $v->due_date->lte(now()->addDays(30))))
            ->count();

        // Suggestions for the vaccine name box: the clinic's vaccines plus what this pet already has.
        $vaccineNames = Service::where('category', 'Vaccinations')->orderBy('name')->pluck('name')
            ->merge($pet->vaccinations->pluck('vaccine_name'))
            ->unique()
            ->values();

        $tab = in_array($request->input('tab'), ['overview', 'consultations', 'medicines', 'vaccinations', 'procedures', 'appointments', 'aichat'], true)
            ? $request->input('tab')
            : 'overview';

        // Where the back button goes.
        if ($request->filled('appointment_id')) {
            $backUrl = route('vet.schedule');
            $backLabel = 'Back to My Schedule';
        } elseif ($request->filled('search')) {
            $backUrl = route('vet.ehr', ['search' => $request->input('search')]);
            $backLabel = 'Back to search results';
        } else {
            $backUrl = route('vet.ehr');
            $backLabel = 'Back to Patient Records';
        }

        return view('vet.patient', [
            'pet' => $pet,
            'preConsultations' => $preConsultations,
            'newInputs' => $newInputs,
            'lastRecord' => $lastRecord,
            'medicines' => $medicines,
            'weights' => $weights,
            'todayAppointment' => $todayAppointment,
            'appointmentId' => $request->input('appointment_id') ?: $todayAppointment?->id,
            'vaccinesDue' => $vaccinesDue,
            'latestVaccines' => $latestByVaccine->values(),
            'latestVaccineIds' => $latestByVaccine->pluck('id')->all(),
            'vaccineNames' => $vaccineNames,
            'procedures' => $this->procedureHistory($pet),
            'tab' => $tab,
            'backUrl' => $backUrl,
            'backLabel' => $backLabel,
        ]);
    }

    // The "new consultation" form, with the owner's AI chat input next to it for reference.
    public function createConsultation(Request $request, Pet $pet)
    {
        $pet->load('owner');

        $preConsultations = PreConsultation::where('pet_id', $pet->id)
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $lastRecord = $pet->medicalRecords()->orderByDesc('record_date')->orderByDesc('id')->first();

        // Prefill the reason with what the owner told the AI chat in the last 14 days.
        $recentInput = $preConsultations->first(fn ($p) => $p->created_at->gte(now()->subDays(14)));
        $suggestedReason = $recentInput ? 'Owner reported (AI chat): ' . $recentInput->symptoms : '';

        $appointmentId = $request->input('appointment_id');
        if (!$appointmentId) {
            $appointmentId = $pet->appointments()
                ->whereDate('appointment_date', today())
                ->whereNotIn('status', ['completed', 'cancelled', 'no_show'])
                ->value('id');
        }

        // Items in stock, for the medicine suggestions and the supplies list.
        $inventoryItems = Inventory::orderBy('item_name')->get(['id', 'item_name', 'unit', 'quantity']);

        return view('vet.consultation_form', compact(
            'pet', 'preConsultations', 'lastRecord', 'suggestedReason', 'appointmentId', 'inventoryItems'
        ));
    }

    public function storeConsultation(Request $request, Pet $pet, StockService $stock)
    {
        $data = $request->validate([
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'appointment_id' => ['nullable', 'integer', Rule::exists('appointments', 'id')->where('pet_id', $pet->id)],
            'reason' => ['nullable', 'string', 'max:2000'],
            'weight_kg' => ['nullable', 'numeric', 'min:0.01', 'max:300'],
            'temperature_c' => ['nullable', 'numeric', 'min:30', 'max:45'],
            'findings' => ['nullable', 'string', 'max:5000'],
            'diagnosis' => ['nullable', 'string', 'max:5000'],
            'treatment' => ['nullable', 'string', 'max:5000'],
            'procedure_performed' => ['nullable', 'string', 'max:200'],
            'prescription' => ['nullable', 'string', 'max:5000'],
            'follow_up_date' => ['nullable', 'date', 'after:record_date'],
            'medicines' => ['nullable', 'array', 'max:15'],
            'medicines.*.name' => ['nullable', 'string', 'max:150'],
            'medicines.*.dosage' => ['nullable', 'string', 'max:100'],
            'medicines.*.frequency' => ['nullable', 'string', 'max:100'],
            'medicines.*.duration' => ['nullable', 'string', 'max:100'],
            'medicines.*.instructions' => ['nullable', 'string', 'max:500'],
            'medicines.*.dispense_qty' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'supplies' => ['nullable', 'array', 'max:20'],
            'supplies.*.inventory_id' => ['nullable', 'integer', 'exists:inventory,id'],
            'supplies.*.quantity' => ['nullable', 'integer', 'min:1', 'max:1000'],
        ], [
            'record_date.before_or_equal' => 'The visit date cannot be in the future.',
            'follow_up_date.after' => 'The follow-up date must be after the visit date.',
            'temperature_c.min' => 'Please check the temperature (in °C).',
            'temperature_c.max' => 'Please check the temperature (in °C).',
        ]);

        // Only rows where a medicine name was typed.
        $medicines = collect($data['medicines'] ?? [])
            ->filter(fn ($m) => filled(trim((string) ($m['name'] ?? ''))))
            ->values();

        // Supplies used on the patient (taken from stock and put on the bill).
        $supplies = collect($data['supplies'] ?? [])
            ->filter(fn ($s) => !empty($s['inventory_id']) && !empty($s['quantity']))
            ->values();

        // An empty entry would just be noise in the record.
        $hasText = collect(['reason', 'findings', 'diagnosis', 'treatment', 'procedure_performed', 'prescription'])
            ->contains(fn ($key) => filled(trim((string) ($data[$key] ?? ''))));

        if (!$hasText && $medicines->isEmpty() && $supplies->isEmpty()) {
            throw ValidationException::withMessages([
                'reason' => 'Please fill in at least one of: reason for the visit, findings, diagnosis, treatment, procedure, medicines or supplies.',
            ]);
        }

        // Medicines taken from stock must exist in the inventory.
        $inventoryByName = Inventory::all()->keyBy(fn ($i) => mb_strtolower($i->item_name));
        foreach ($medicines as $m) {
            if (!empty($m['dispense_qty']) && !$inventoryByName->has(mb_strtolower(trim($m['name'])))) {
                throw ValidationException::withMessages([
                    'medicines' => "“{$m['name']}” is not in the inventory, so it can't be taken from stock. Clear its quantity or pick a name from the list.",
                ]);
            }
        }

        // Plain-text copy of the prescription (the pet owner's OTP-protected page shows this).
        $lines = $medicines->map(function ($m) {
            $parts = array_filter([
                trim($m['dosage'] ?? ''),
                trim($m['frequency'] ?? ''),
                filled(trim($m['duration'] ?? '')) ? 'for ' . trim($m['duration']) : '',
            ]);
            $line = trim($m['name']) . ($parts ? ' — ' . implode(', ', $parts) : '');

            return filled(trim($m['instructions'] ?? '')) ? $line . '. ' . trim($m['instructions']) : $line;
        })->all();

        $prescriptionText = trim(implode("\n", array_filter([
            $lines ? implode("\n", $lines) : null,
            filled(trim((string) ($data['prescription'] ?? ''))) ? trim($data['prescription']) : null,
        ]))) ?: null;

        DB::transaction(function () use ($data, $pet, $medicines, $supplies, $inventoryByName, $prescriptionText, $stock) {
            $record = MedicalRecord::create([
                'pet_id' => $pet->id,
                'vet_id' => Auth::id(),
                'appointment_id' => $data['appointment_id'] ?? null,
                'record_date' => $data['record_date'],
                'reason' => $data['reason'] ?? null,
                'findings' => $data['findings'] ?? null,
                'weight_kg' => $data['weight_kg'] ?? null,
                'temperature_c' => $data['temperature_c'] ?? null,
                'diagnosis' => $data['diagnosis'] ?? null,
                'treatment' => $data['treatment'] ?? null,
                'procedure_performed' => filled(trim((string) ($data['procedure_performed'] ?? ''))) ? trim($data['procedure_performed']) : null,
                'prescription' => $prescriptionText,
                'follow_up_date' => $data['follow_up_date'] ?? null,
            ]);

            foreach ($medicines as $m) {
                $item = $inventoryByName->get(mb_strtolower(trim($m['name'])));
                $qty = !empty($m['dispense_qty']) ? (int) $m['dispense_qty'] : null;

                // Prescribed from stock: take it from the inventory and log it in the activity history.
                if ($qty && $item) {
                    $stock->take($item->id, $qty, "Prescribed for {$pet->pet_name}", Auth::id(), $pet->id, $data['appointment_id'] ?? null, true);
                }

                $record->prescriptionItems()->create([
                    'medicine_name' => $item?->item_name ?? trim($m['name']),
                    'dosage' => $m['dosage'] ?? null,
                    'frequency' => $m['frequency'] ?? null,
                    'duration' => $m['duration'] ?? null,
                    'instructions' => $m['instructions'] ?? null,
                    'inventory_id' => $item?->id,
                    'quantity_dispensed' => $qty,
                ]);
            }

            // Supplies used during the visit or surgery: taken from stock now, and billed to the patient.
            foreach ($supplies as $s) {
                $stock->take(
                    (int) $s['inventory_id'],
                    (int) $s['quantity'],
                    "Used on {$pet->pet_name}",
                    Auth::id(),
                    $pet->id,
                    $data['appointment_id'] ?? null,
                    true
                );
            }

            // The visit's check-up / consultation / ER services are now done.
            if (!empty($data['appointment_id'])) {
                \App\Services\ServiceChecklist::markConsultationDone((int) $data['appointment_id'], Auth::id());
            }

            // The pet's current weight follows the latest weighing.
            if (!empty($data['weight_kg'])) {
                $pet->update(['weight' => $data['weight_kg']]);
            }

            // Hand the record to the IDEXX sync queue.
            IdexxSyncQueue::create([
                'record_type' => 'medical_record',
                'record_id' => $record->id,
                'status' => 'pending',
                'payload' => json_encode([
                    'pet' => $pet->pet_name,
                    'species' => $pet->species,
                    'date' => $data['record_date'],
                    'diagnosis' => $data['diagnosis'] ?? null,
                    'treatment' => $data['treatment'] ?? null,
                    'procedure' => $data['procedure_performed'] ?? null,
                    'prescription' => $prescriptionText,
                ]),
            ]);
        });

        return redirect()
            ->route('vet.patient', ['pet' => $pet, 'tab' => 'consultations'])
            ->with('success', "Consultation saved. It now appears in {$pet->pet_name}'s health record, and the pet owner can see it in their pet records.");
    }

    // Record a vaccination: given here, given at another clinic, or declined by the owner.
    public function storeVaccination(Request $request)
    {
        $data = $request->validate([
            'pet_id' => ['required', 'exists:pets,id'],
            'type' => ['required', 'in:given,external,declined'],
            'vaccine_name' => ['required', 'string', 'max:100'],
            'date_given' => ['required', 'date', 'before_or_equal:today'],
            'administered_time' => ['nullable', 'date_format:H:i'],
            'place' => ['nullable', 'string', 'max:150', 'required_if:type,external'],
            'due_date' => ['nullable', 'date', 'after_or_equal:date_given'],
            'remind_in_days' => ['nullable', 'integer', 'in:3,7,14,30'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'place.required_if' => 'Please enter the clinic where the vaccine was given.',
            'due_date.after_or_equal' => 'The next dose cannot be before the date given.',
        ]);

        $pet = Pet::with('owner')->findOrFail($data['pet_id']);
        $type = $data['type'];

        $vaccination = Vaccination::create([
            'pet_id' => $pet->id,
            'vet_id' => Auth::id(),
            'vaccine_name' => trim($data['vaccine_name']),
            'date_given' => $data['date_given'],
            // Given here: if no time was typed, use the current time.
            'administered_time' => $data['administered_time'] ?? ($type === 'given' ? now()->format('H:i') : null),
            'due_date' => $type === 'declined' ? null : ($data['due_date'] ?? null),
            'status' => $type === 'declined' ? 'declined' : 'given',
            'is_external' => $type === 'external',
            'place' => $type === 'external' ? $data['place'] : null,
            'notes' => $data['notes'] ?? null,
            'remind_on' => $type === 'declined' ? today()->addDays((int) ($data['remind_in_days'] ?? 7)) : null,
        ]);

        $message = match ($type) {
            'external' => "Recorded: {$vaccination->vaccine_name} given at {$data['place']}. {$pet->pet_name} counts as vaccinated.",
            'declined' => "Recorded: the owner declined {$vaccination->vaccine_name}.",
            default => "Recorded: {$vaccination->vaccine_name} given. {$pet->pet_name}'s vaccination is up to date.",
        };

        // The owner declined: send the vaccination reminder to the pet owner right away.
        if ($type === 'declined') {
            if ($pet->owner) {
                try {
                    $vaccination->setRelation('pet', $pet);
                    $pet->owner->notify(new VaccinationDeclined($vaccination));
                    $message .= ' The pet owner was notified with a vaccination reminder, and will be reminded again on ' . $vaccination->remind_on->format('M d, Y') . '.';
                } catch (\Throwable $e) {
                    Log::warning('Vaccination notification failed: ' . $e->getMessage());
                    $message .= ' The reminder email could not be sent, but the in-app reminder was saved.';
                }
            } else {
                $message .= ' This owner has no online account, so no notification was sent. Please remind them in person.';
            }
        }

        return redirect()
            ->route('vet.patient', ['pet' => $pet->id, 'tab' => 'vaccinations'])
            ->with('success', $message);
    }

    // Surgeries and procedures on this pet: from its bills, plus ones the vet wrote in a
    // consultation that have no bill line yet.
    private function procedureHistory(Pet $pet)
    {
        $billed = BillingItem::proceduresForPet($pet->id);

        $fromBills = $billed->map(fn ($i) => [
            'date' => $i->performed_on,
            'name' => $i->description,
            'vet' => $i->billing->appointment?->vet?->full_name,
            'status' => $i->billing->payment_status === 'paid' ? 'Paid' : 'Billed',
        ]);

        $fromConsultations = $pet->medicalRecords
            ->filter(fn ($r) => filled($r->procedure_performed))
            ->reject(fn ($r) => $billed->contains(fn ($i) => $i->source === 'consultation' && (int) $i->source_id === $r->id))
            ->map(fn ($r) => [
                'date' => Carbon::parse($r->record_date),
                'name' => $r->procedure_performed,
                'vet' => $r->vet?->full_name,
                'status' => 'Not billed yet',
            ]);

        return $fromBills->concat($fromConsultations)
            ->sortByDesc(fn ($e) => $e['date']->timestamp)
            ->values();
    }
}