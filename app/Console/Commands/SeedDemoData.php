<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\Inventory;
use App\Models\InventoryLog;
use App\Models\MedicalRecord;
use App\Models\Payment;
use App\Models\Pet;
use App\Models\PreConsultation;
use App\Models\PrescriptionItem;
use App\Models\PurchaseReceipt;
use App\Models\PurchaseReceiptItem;
use App\Models\Service;
use App\Models\User;
use App\Models\Vaccination;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

// Fills the system with months of demo activity so the analytics can be shown.
// Everything it creates can be removed again with: php artisan demo:clear
class SeedDemoData extends Command
{
    protected $signature = 'demo:seed {--months=12 : months of history} {--clients=60 : pet owners to create} {--fresh : remove earlier demo data first}';

    protected $description = 'Fill the system with demo data (appointments, invoices, consultations...) for the analytics';

    private $services;
    private $vets;
    private $groomers;
    private $admin;
    private $frontdesk;
    private $inventory;
    private array $owners = [];
    private array $colCache = [];
    private array $usedRefs = [];
    private bool $preConsultOk = true;
    private array $counts = [
        'pet owners' => 0, 'pets' => 0, 'appointments (completed)' => 0, 'appointments (cancelled)' => 0,
        'appointments (upcoming)' => 0, 'consultation entries' => 0, 'vaccinations' => 0,
        'invoices (paid)' => 0, 'invoices (unpaid)' => 0, 'GCash payments' => 0, 'Maya payments' => 0, 'stock takes' => 0,
        'restock receipts' => 0, 'AI chat entries' => 0,
    ];
    private float $revenue = 0;

    private array $firstNames = ['Maria', 'Jose', 'Ana', 'Juan', 'Liza', 'Carlo', 'Grace', 'Mark', 'Joy', 'Paolo', 'Katrina', 'Miguel', 'Angela', 'Rafael', 'Bea', 'Ramon', 'Cheska', 'Dennis', 'Rowena', 'Noel', 'Jasmine', 'Victor', 'Patricia', 'Arman', 'Michelle', 'Gabriel', 'Erika', 'Leo', 'Camille', 'Ronnie'];
    private array $lastNames = ['Santos', 'Reyes', 'Cruz', 'Bautista', 'Garcia', 'Mendoza', 'Torres', 'Flores', 'Ramos', 'Dela Cruz', 'Aquino', 'Castillo', 'Villanueva', 'Navarro', 'Salazar', 'Domingo', 'Pascual', 'Rivera', 'Soriano', 'Valdez'];
    private array $dogNames = ['Brownie', 'Bruno', 'Max', 'Choco', 'Buddy', 'Coco', 'Rocky', 'Bella', 'Luna', 'Charlie', 'Mochi', 'Biscuit', 'Hachi', 'Zeus', 'Daisy', 'Peanut', 'Bobby', 'Lucky'];
    private array $catNames = ['Mimi', 'Muning', 'Whiskers', 'Oreo', 'Cleo', 'Garfield', 'Tiger', 'Nala', 'Simba', 'Kitkat', 'Pusit', 'Ming'];
    private array $dogBreeds = ['Aspin', 'Shih Tzu', 'Labrador', 'Golden Retriever', 'Pomeranian', 'Poodle', 'Beagle', 'Siberian Husky', 'Pug', 'Chihuahua'];
    private array $catBreeds = ['Puspin', 'Persian', 'Siamese', 'British Shorthair', 'Maine Coon'];
    private array $colors = ['Brown', 'Black', 'White', 'Golden', 'Gray', 'Cream', 'Black & white', 'Orange'];
    private array $usedOwnerNames = [];
    private array $suppliers = ['VetPro Supplies', 'PetMed Distribution', 'Manila Animal Health', 'Pharma Direct Trading'];
    private array $reasons = ['Routine check-up', 'Not eating well', 'Vomiting', 'Itchy skin', 'Limping', 'Coughing', 'Annual wellness exam', 'Follow-up visit', 'Loose stools'];
    private array $notes = ['Please call before the visit', 'Pet is nervous around other dogs', 'First visit to the clinic', 'Bringing a stool sample', 'Pet gets carsick'];

    // [diagnosis, treatment, medicine in the inventory]
    private array $cases = [
        ['Healthy: routine wellness exam', 'Continue regular diet, vaccination schedule and deworming', null],
        ['Mild gastroenteritis', 'Fluids and a bland diet for 3 days', 'Metronidazole 250mg'],
        ['Skin allergy (dermatitis)', 'Medicated bath and avoid the triggers', 'Cefalexin 500mg'],
        ['Ear infection (otitis externa)', 'Ear cleaning and ear drops', 'Cefalexin 500mg'],
        ['Intestinal worms', 'Deworming, repeat in 2 weeks', 'Deworming Tablet'],
        ['Tick and flea infestation', 'Topical treatment and cleaning of the environment', 'Flea & Tick Drops'],
        ['Respiratory infection', 'Antibiotics and rest', 'Amoxicillin 250mg'],
        ['Minor wound', 'Wound cleaning and bandage', 'Amoxicillin 250mg'],
        ['Dental tartar build-up', 'Dental scaling recommended', null],
    ];

    public function handle(): int
    {
        mt_srand(20261124);

        if (User::where('email', 'like', '%@demo.furrhouse.test')->exists()) {
            if (!$this->option('fresh')) {
                $this->error('Demo data already exists. Run "php artisan demo:seed --fresh" to replace it, or "php artisan demo:clear" to remove it.');

                return self::FAILURE;
            }
            $this->call('demo:clear');
        }

        $this->services = Service::with('sizePrices')->where('is_active', true)->get();
        $this->vets = User::where('role', 'vet')->where('is_active', true)->get();
        $this->groomers = User::where('role', 'groomer')->where('is_active', true)->get();
        $this->admin = User::where('role', 'admin')->first();
        $this->frontdesk = User::where('role', 'frontdesk')->first() ?? $this->admin;

        if ($this->services->isEmpty()) {
            $this->error('There are no services yet. Run the migrations first (php artisan migrate).');

            return self::FAILURE;
        }
        if ($this->vets->isEmpty()) {
            $this->error('There is no active vet account. Create one in User Management first.');

            return self::FAILURE;
        }

        $months = max(3, min(24, (int) $this->option('months')));
        $clients = max(10, min(300, (int) $this->option('clients')));

        $this->info("Creating {$months} months of demo data for {$clients} pet owners...");
        $this->inventory = $this->ensureInventory();

        DB::transaction(function () use ($months, $clients) {
            $this->createClients($clients, $months);
            $this->createHistory($months);
            $this->createUpcoming();
            $this->createStockTakes($months);
            $this->createRestocks($months);
        });

        $this->newLine(2);
        $this->table(['Created', 'Count'], collect($this->counts)->map(fn ($v, $k) => [$k, $v])->values()->all());
        $this->info('Paid revenue in the demo invoices: ₱' . number_format($this->revenue, 2));
        $this->line('Demo pet owners: client1@demo.furrhouse.test, client2@demo.furrhouse.test ... (password: password123)');
        $this->line('Remove everything again with: php artisan demo:clear');

        return self::SUCCESS;
    }

    // ------------------------------------------------------------------
    // People and pets
    // ------------------------------------------------------------------
    private function createClients(int $n, int $months): void
    {
        $hash = Hash::make('password123');
        $start = now()->startOfMonth()->subMonths($months);
        $spanDays = (int) ($months * 30 * 0.8);

        for ($i = 1; $i <= $n; $i++) {
            // Most owners join early, the rest keep joining over the year.
            $joined = $start->copy()->addDays((int) ($spanDays * (mt_rand(0, 100) / 100) ** 1.6));

            // A name nobody has used yet, so the demo has no "two Jade Delos Reyes".
            do {
                $firstName = $this->pick($this->firstNames);
                $lastName = $this->pick($this->lastNames);
            } while (isset($this->usedOwnerNames[$firstName . '|' . $lastName]));
            $this->usedOwnerNames[$firstName . '|' . $lastName] = true;

            $user = User::forceCreate($this->row('users', [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'middle_name' => $this->chance(0.5) ? $this->pick($this->lastNames) : null,
                'email' => "client{$i}@demo.furrhouse.test",
                'password' => $hash,
                'role' => 'client',
                'contact_number' => '09' . mt_rand(100000000, 999999999),
                'is_active' => true,
                'email_verified_at' => $joined,
                'created_at' => $joined,
                'updated_at' => $joined,
            ]));
            $this->counts['pet owners']++;

            $pets = [];
            $petCount = $this->weighted([1 => 55, 2 => 30, 3 => 15]);
            $ownerPetNames = [];

            for ($p = 0; $p < $petCount; $p++) {
                $isDog = $this->chance(0.62);
                $weight = $isDog ? $this->weighted([4 => 35, 12 => 35, 28 => 25, 42 => 5]) + mt_rand(0, 40) / 10 : 3 + mt_rand(0, 30) / 10;
                $bornAt = now()->subDays(mt_rand(120, 365 * 9));

                // One owner never has two pets with the same name.
                do {
                    $petName = $this->pick($isDog ? $this->dogNames : $this->catNames);
                } while (isset($ownerPetNames[$petName]));
                $ownerPetNames[$petName] = true;

                $pet = Pet::forceCreate($this->row('pets', [
                    'owner_id' => $user->id,
                    'is_guest' => false,
                    'pet_name' => $petName,
                    'species' => $isDog ? 'Dog' : 'Cat',
                    'breed' => $this->pick($isDog ? $this->dogBreeds : $this->catBreeds),
                    'color' => $this->pick($this->colors),
                    'sex' => $this->chance(0.5) ? 'Male' : 'Female',
                    'birthdate' => $bornAt->toDateString(),
                    'weight' => round($weight, 1),
                    'size' => Pet::sizeFromWeight($weight),
                    'created_at' => $joined,
                    'updated_at' => $joined,
                ]));
                $pets[] = $pet;
                $this->counts['pets']++;
            }

            $this->owners[] = ['user' => $user, 'pets' => $pets, 'joined' => $joined];
        }
    }

    // ------------------------------------------------------------------
    // Months of past appointments
    // ------------------------------------------------------------------
    private function createHistory(int $months): void
    {
        $start = now()->startOfMonth()->subMonths($months);
        $bar = $this->output->createProgressBar($months + 1);
        $bar->start();

        for ($m = 0; $m <= $months; $m++) {
            $monthStart = $start->copy()->addMonths($m);
            $isCurrent = $m === $months;
            $availableDays = $isCurrent ? max(1, now()->day - 1) : $monthStart->daysInMonth;

            // Growth over the year plus a gentle seasonal wave: gives the forecast a real trend to fit.
            $base = 30 + $m * 3.5;
            $season = 1 + 0.15 * sin(($monthStart->month - 3) / 12 * 2 * M_PI);
            $count = (int) round($base * $season * mt_rand(92, 108) / 100 * ($availableDays / $monthStart->daysInMonth));
            if ($isCurrent && now()->day <= 1) {
                $count = 0; // it is the 1st: there is no past day in this month yet
            }

            for ($i = 0; $i < $count; $i++) {
                $day = mt_rand(1, $availableDays);
                $date = $monthStart->copy()->day($day);
                if ($date->isSunday() && $this->chance(0.5)) {
                    $date = $monthStart->copy()->day(max(1, $day - 1));
                }

                $eligible = array_values(array_filter($this->owners, fn ($o) => $o['joined']->lte($date)));
                if (!$eligible) {
                    continue;
                }

                $owner = $this->pick($eligible);
                $pet = $this->pick($owner['pets']);
                $status = $this->chance(0.08) ? 'cancelled' : 'completed';

                $this->makeAppointment($owner, $pet, $date, $this->pickHour(), $status, $this->chance(0.03), $this->chance(0.03));
            }

            $bar->advance();
        }

        $bar->finish();
    }

    // The next three weeks, so the Schedule and calendars have something to show.
    private function createUpcoming(): void
    {
        for ($d = 0; $d <= 21; $d++) {
            $date = today()->addDays($d);
            $n = $d === 0 ? 3 : mt_rand(1, 3);

            for ($i = 0; $i < $n; $i++) {
                $owner = $this->pick($this->owners);
                $pet = $this->pick($owner['pets']);
                $hour = $this->pickHour();

                if ($d === 0 && $hour <= now()->hour) {
                    $hour = min(17, max(13, now()->hour + 1));
                }

                $this->makeAppointment($owner, $pet, $date, $hour, $this->chance(0.75) ? 'confirmed' : 'pending');
            }
        }

        // An emergency visit that is on its way right now.
        $owner = $this->pick($this->owners);
        $this->makeAppointment($owner, $this->pick($owner['pets']), today(), now()->hour, 'confirmed', true);
    }

    // ------------------------------------------------------------------
    // One appointment, with everything that happens around it
    // ------------------------------------------------------------------
    private function makeAppointment(array $owner, Pet $pet, Carbon $date, int $hour, string $status, bool $er = false, bool $surgery = false): ?Appointment
    {
        $size = $pet->effective_size;
        $isPast = in_array($status, ['completed', 'cancelled'], true);

        if ($er) {
            $specs = [[
                'service' => null, 'name' => 'Emergency (ER) visit fee', 'price' => (float) config('clinic.er_fee', 800),
                'minutes' => 60, 'role' => 'vet', 'requires' => true, 'category' => 'ER', 'surgery' => false,
            ]];
        } else {
            $specs = $this->pickServiceSpecs($pet, $size);

            $surgeryService = $this->services->first(fn ($s) => stripos($s->name, 'surg') !== false);
            if ($surgery && $surgeryService) {
                $specs[] = $this->spec($surgeryService, $size);
            }
        }

        if (!$specs) {
            return null;
        }

        $minutes = array_sum(array_column($specs, 'minutes'));
        $slots = max(1, (int) ceil($minutes / 60));

        if ($hour < 12 && $hour + $slots > 12) {
            $hour = max(7, 12 - $slots);
        }
        if ($hour >= 13 && $hour + $slots > 18) {
            $hour = max(13, 18 - $slots);
        }

        $needsVet = (bool) array_filter($specs, fn ($s) => $s['role'] === 'vet');
        $needsGroomer = (bool) array_filter($specs, fn ($s) => $s['role'] === 'groomer');

        $vet = $needsVet && ($isPast || $this->chance(0.7)) ? $this->pick($this->vets->all()) : null;
        $groomer = $needsGroomer && $this->groomers->isNotEmpty() && ($isPast || $this->chance(0.7)) ? $this->pick($this->groomers->all()) : null;

        // An ER visit that is on its way right now (pending or confirmed) happens "now".
        // A past ER visit happened on its own day, at any hour: the clinic takes emergencies 24 hours.
        $liveEr = $er && in_array($status, ['pending', 'confirmed'], true);

        if ($liveEr) {
            $visitAt = now();
            $createdAt = now();
        } elseif ($er) {
            $visitAt = $date->copy()->setTime(mt_rand(0, 23), mt_rand(0, 59));
            $createdAt = $visitAt->copy()->subMinutes(mt_rand(5, 25));
        } else {
            $visitAt = $date->copy()->setTime($hour, 0);
            $createdAt = $visitAt->copy()->subDays(mt_rand(1, 6));
            if ($createdAt->gt(now())) {
                $createdAt = now()->subHours(mt_rand(1, 48));
            }
        }

        $appointment = Appointment::forceCreate($this->row('appointments', [
            'pet_id' => $pet->id,
            'client_id' => $owner['user']->id,
            'vet_id' => $vet?->id,
            'groomer_id' => $groomer?->id,
            'service_type' => mb_substr(implode(', ', array_column($specs, 'name')), 0, 250),
            'appointment_date' => $liveEr ? today()->toDateString() : $date->toDateString(),
            'appointment_time' => $liveEr ? now()->format('H:i') : ($er ? $visitAt->format('H:i') : sprintf('%02d:00', $hour)),
            'status' => $status,
            'notes' => $er ? 'Demo emergency: vomiting and very weak' : ($this->chance(0.15) ? $this->pick($this->notes) : null),
            'slot_count' => $slots,
            'needs_vet' => $needsVet,
            'needs_groomer' => $needsGroomer,
            'is_emergency' => $er,
            'arrive_by' => $liveEr ? now()->addMinutes(90) : ($er ? $visitAt->copy()->addMinutes(90) : null),
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]));

        // The services of the visit (the checklist).
        $lines = [];
        $cursor = $visitAt->copy();

        foreach ($specs as $s) {
            $doneAt = null;
            $doneBy = null;

            if ($status === 'completed') {
                $cursor->addMinutes(max(5, $s['minutes']));
                $doneAt = $s['requires'] ? $visitAt->copy()->addMinutes(20) : $cursor->copy();
                $doneBy = $s['role'] === 'groomer' ? $groomer?->id : $vet?->id;
            }

            $line = AppointmentService::forceCreate($this->row('appointment_services', [
                'appointment_id' => $appointment->id,
                'service_id' => $s['service']?->id,
                'service_name' => $s['name'],
                'price' => $s['price'],
                'duration_minutes' => $s['minutes'],
                'done_at' => $doneAt,
                'done_by' => $doneBy,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]));

            $lines[] = ['spec' => $s, 'model' => $line];
        }

        if ($status === 'cancelled') {
            $this->counts['appointments (cancelled)']++;

            return $appointment;
        }

        if ($status !== 'completed') {
            $this->counts['appointments (upcoming)']++;

            return $appointment;
        }

        $this->counts['appointments (completed)']++;

        $stockLines = $this->processVisit($appointment, $pet, $owner, $lines, $vet, $visitAt);
        $this->createBill($appointment, $pet, $owner, $lines, $stockLines, $visitAt);

        return $appointment;
    }

    // Consultation entry, vaccinations, medicines and supplies of a completed visit.
    private function processVisit(Appointment $a, Pet $pet, array $owner, array $lines, ?User $vet, Carbon $visitAt): array
    {
        $stockLines = [];
        $vetId = $vet?->id ?? $this->vets->first()->id;

        // Vaccinations: given here, sometimes elsewhere, a few declined.
        foreach ($lines as $l) {
            if (mb_strtolower($l['spec']['category']) !== 'vaccinations') {
                continue;
            }

            $roll = mt_rand(1, 100);
            $declined = $roll <= 4;
            $external = !$declined && $roll <= 10;

            Vaccination::forceCreate($this->row('vaccinations', [
                'pet_id' => $pet->id,
                'vet_id' => $external ? null : $vetId,
                'vaccine_name' => $l['spec']['name'],
                'date_given' => $visitAt->toDateString(),
                'administered_time' => $visitAt->format('H:i:s'),
                'due_date' => $declined ? null : $visitAt->copy()->addYear()->toDateString(),
                'status' => $declined ? 'declined' : 'given',
                'is_external' => $external,
                'place' => $external ? 'Paws & Claws Animal Clinic' : null,
                'remind_on' => $declined ? $visitAt->copy()->addDays(7)->toDateString() : null,
                'notes' => $declined ? 'Owner will decide later' : null,
                'created_at' => $visitAt,
                'updated_at' => $visitAt,
            ]));
            $this->counts['vaccinations']++;
        }

        $needsRecord = (bool) array_filter($lines, fn ($l) => $l['spec']['requires']);
        $surgeryLine = collect($lines)->first(fn ($l) => $l['spec']['surgery']);

        if (!$needsRecord && !$surgeryLine) {
            return $stockLines;
        }

        $case = $surgeryLine ? ['Spay / neuter, recovered well', 'Post-operative care and rest for 10 days', 'Amoxicillin 250mg'] : $this->pick($this->cases);
        $medicine = $case[2] ? $this->inventory->get($case[2]) : null;
        $weight = round(((float) $pet->weight ?: 5) * mt_rand(97, 103) / 100, 2);

        $record = MedicalRecord::forceCreate($this->row('medical_records', [
            'pet_id' => $pet->id,
            'vet_id' => $vetId,
            'appointment_id' => $a->id,
            'record_date' => $visitAt->toDateString(),
            'reason' => $a->is_emergency ? 'Vomiting and very weak' : $this->pick($this->reasons),
            'findings' => 'Alert and responsive. Heart and lungs normal. Hydration acceptable.',
            'weight_kg' => $weight,
            'temperature_c' => round(mt_rand(380, 392) / 10, 1),
            'diagnosis' => $case[0],
            'treatment' => $case[1],
            'procedure_performed' => $surgeryLine ? 'Spay / neuter surgery' : null,
            'prescription' => $medicine ? $medicine->item_name . ' — 1 tablet, twice a day, for 7 days' : null,
            'follow_up_date' => $this->chance(0.2) ? $visitAt->copy()->addDays(mt_rand(7, 14))->toDateString() : null,
            'created_at' => $visitAt,
            'updated_at' => $visitAt,
        ]));
        $this->counts['consultation entries']++;

        // The owner used the AI chat before the visit.
        if ($this->preConsultOk && $this->chance(0.3)) {
            try {
                PreConsultation::forceCreate($this->row('pre_consultations', [
                    'pet_id' => $pet->id,
                    'client_id' => $owner['user']->id,
                    'symptoms' => $record->reason . ' for 2 days',
                    'urgency_level' => $this->weighted(['Low' => 60, 'Medium' => 30, 'High' => 10]),
                    'suggested_action' => 'Book a check-up so the vet can examine your pet. [AI-assisted]',
                    'created_at' => $visitAt->copy()->subDays(mt_rand(1, 3)),
                    'updated_at' => $visitAt->copy()->subDays(mt_rand(1, 3)),
                ]));
                $this->counts['AI chat entries']++;
            } catch (\Throwable $e) {
                $this->preConsultOk = false;
                $this->warn('AI chat entries were skipped (' . $e->getMessage() . ')');
            }
        }

        // The prescribed medicine is taken from stock and billed.
        if ($medicine && $this->chance(0.85)) {
            $qty = mt_rand(5, 14);

            PrescriptionItem::forceCreate($this->row('prescription_items', [
                'medical_record_id' => $record->id,
                'medicine_name' => $medicine->item_name,
                'dosage' => '1 tablet',
                'frequency' => 'Twice a day',
                'duration' => '7 days',
                'instructions' => 'Give with food',
                'inventory_id' => $medicine->id,
                'quantity_dispensed' => $qty,
                'created_at' => $visitAt,
                'updated_at' => $visitAt,
            ]));

            $stockLines[] = $this->stockLine($medicine, $qty, 'medicine', $vetId, $pet, $a, $visitAt, 'Prescribed for ' . $pet->pet_name);
        }

        // Supplies used (always in surgery, sometimes in a normal visit).
        if ($surgeryLine) {
            foreach (['Syringe 3ml', 'Surgical Gloves', 'Suture Thread', 'IV Fluids (Lactated Ringer)'] as $name) {
                $stockLines[] = $this->stockLine($this->inventory->get($name), mt_rand(1, 4), 'supply', $vetId, $pet, $a, $visitAt, 'Used on ' . $pet->pet_name);
            }
        } elseif ($this->chance(0.12)) {
            $stockLines[] = $this->stockLine($this->inventory->get('Syringe 3ml'), mt_rand(1, 2), 'supply', $vetId, $pet, $a, $visitAt, 'Used on ' . $pet->pet_name);
        }

        return $stockLines;
    }

    private function stockLine(Inventory $item, int $qty, string $type, int $vetId, Pet $pet, Appointment $a, Carbon $at, string $note): array
    {
        $log = InventoryLog::forceCreate($this->row('inventory_logs', [
            'inventory_id' => $item->id,
            'quantity_taken' => $qty,
            'taken_by' => $vetId,
            'taken_at' => $at,
            'note' => '[demo] ' . $note,
            'pet_id' => $pet->id,
            'appointment_id' => $a->id,
            'billable' => true,
            'created_at' => $at,
            'updated_at' => $at,
        ]));
        $this->counts['stock takes']++;

        return ['item' => $item, 'qty' => $qty, 'type' => $type, 'log' => $log];
    }

    // ------------------------------------------------------------------
    // The bill, the payment and the receipt of a completed visit
    // ------------------------------------------------------------------
    private function createBill(Appointment $a, Pet $pet, array $owner, array $lines, array $stockLines, Carbon $visitAt): void
    {
        $items = [];

        foreach ($lines as $l) {
            $items[] = [
                'type' => $l['spec']['surgery'] ? 'procedure' : 'service', 'description' => $l['spec']['name'], 'qty' => 1,
                'unit' => $l['spec']['price'], 'inventory_id' => null, 'source' => 'appointment', 'source_id' => $l['model']->id, 'log' => null,
            ];
        }

        foreach ($stockLines as $s) {
            $items[] = [
                'type' => $s['type'], 'description' => $s['item']->item_name, 'qty' => $s['qty'],
                'unit' => (float) ($s['item']->unit_price ?? 0), 'inventory_id' => $s['item']->id, 'source' => 'stock', 'source_id' => $s['log']->id, 'log' => $s['log'],
            ];
        }

        // A few patients stay in the clinic (confinement).
        $admitted = null;
        $discharged = null;
        $needsStay = collect($lines)->contains(fn ($l) => $l['spec']['surgery']) ? $this->chance(0.35) : $this->chance(0.02);
        if ($needsStay) {
            $days = mt_rand(1, 4);
            $rate = (float) config('clinic.confinement_rate', 800);
            $admitted = $visitAt->toDateString();
            $discharged = $visitAt->copy()->addDays($days)->toDateString();
            $items[] = [
                'type' => 'confinement', 'description' => 'Confinement: ' . $days . ($days === 1 ? ' day' : ' days'), 'qty' => $days,
                'unit' => $rate, 'inventory_id' => null, 'source' => 'manual', 'source_id' => null, 'log' => null,
            ];
        }

        $subtotal = array_sum(array_map(fn ($i) => $i['qty'] * $i['unit'], $items));
        $discount = $this->chance(0.06) ? min($subtotal, mt_rand(5, 20) * 10) : 0;
        $total = max(0, $subtotal - $discount);

        // Older bills are all paid; the most recent ones are sometimes still waiting.
        $paid = $visitAt->diffInDays(now()) > 7 ? true : $this->chance(0.8);
        $method = $this->weighted(['cash' => 50, 'gcash' => 25, 'maya' => 25]);
        $finalizedAt = $visitAt->copy()->addMinutes(40);
        $paidAt = $method === 'gcash' ? $visitAt->copy()->addHours(3) : ($method === 'maya' ? $visitAt->copy()->addHour() : $visitAt->copy()->addMinutes(55));
        $reference = null;

        if ($paid && in_array($method, ['gcash', 'maya'], true)) {
            do {
                // GCash: 13 digits. Maya: the checkout reference the system makes (FH-B000123-ABCD).
                $reference = $method === 'gcash'
                    ? (string) mt_rand(1000000000000, 9999999999999)
                    : 'FH-B' . str_pad((string) mt_rand(1, 999999), 6, '0', STR_PAD_LEFT) . '-' . strtoupper(substr(md5((string) mt_rand()), 0, 4));
            } while (isset($this->usedRefs[$reference]));
            $this->usedRefs[$reference] = true;
        }

        $sumOf = fn (array $types) => array_sum(array_map(fn ($i) => in_array($i['type'], $types, true) ? $i['qty'] * $i['unit'] : 0, $items));

        $bill = Billing::forceCreate($this->row('billing', [
            'pet_id' => $pet->id,
            'appointment_id' => $a->id,
            'client_id' => $owner['user']->id,
            // The three old lump-sum columns are filled too, so any report that still reads them works.
            'service_fee' => $sumOf(['service', 'procedure', 'confinement']),
            'medicine_fee' => $sumOf(['medicine', 'supply']),
            'other_fee' => 0,
            'discount' => $discount,
            'prepaid_amount' => 0,
            'payment_status' => $paid ? 'paid' : 'unpaid',
            'payment_date' => $paid ? $paidAt->toDateString() : null,
            'payment_method' => $paid ? $method : null,
            'reference_no' => $reference,
            'paid_at' => $paid ? $paidAt : null,
            'finalized_at' => $finalizedAt,
            'finalized_by' => $this->frontdesk?->id,
            'received_by' => $paid ? $this->frontdesk?->id : null,
            'admitted_on' => $admitted,
            'discharged_on' => $discharged,
            'created_at' => $visitAt,
            'updated_at' => $paid ? $paidAt : $finalizedAt,
        ]));

        $numbers = ['bill_no' => 'INV-' . str_pad((string) $bill->id, 6, '0', STR_PAD_LEFT)];
        if ($paid) {
            $numbers['receipt_no'] = config('clinic.receipt_prefix', 'FH') . '-' . $paidAt->year . '-' . str_pad((string) $bill->id, 6, '0', STR_PAD_LEFT);
            $numbers['receipt_issued_at'] = $paidAt;
        }
        $bill->forceFill($this->row('billing', $numbers))->save();

        foreach ($items as $i) {
            $line = BillingItem::forceCreate($this->row('billing_items', [
                'billing_id' => $bill->id,
                'item_type' => $i['type'],
                'description' => $i['description'],
                'quantity' => $i['qty'],
                'unit_price' => $i['unit'],
                'amount' => round($i['qty'] * $i['unit'], 2),
                'inventory_id' => $i['inventory_id'],
                'source' => $i['source'],
                'source_id' => $i['source_id'],
                'deduct_on_finalize' => false,
                'stock_deducted' => $i['inventory_id'] !== null,
                'created_at' => $visitAt,
                'updated_at' => $visitAt,
            ]));

            if ($i['log'] && Schema::hasColumn('inventory_logs', 'billed_item_id')) {
                DB::table('inventory_logs')->where('id', $i['log']->id)->update(['billed_item_id' => $line->id]);
            }
        }

        if (!$paid) {
            $this->counts['invoices (unpaid)']++;

            return;
        }

        $this->counts['invoices (paid)']++;
        $this->revenue += $total;

        if (in_array($method, ['gcash', 'maya'], true)) {
            Payment::forceCreate($this->row('payments', [
                'appointment_id' => null,
                'billing_id' => $bill->id,
                'kind' => 'bill',
                'client_id' => $owner['user']->id,
                'amount' => $total,
                'method' => $method,
                'provider' => $method === 'maya' ? 'maya' : null,
                'request_ref' => $method === 'maya' ? $reference : null,
                'status' => 'paid',
                'reference_no' => $reference,
                'submitted_at' => $paidAt->copy()->subMinutes(30),
                'verified_by' => $this->frontdesk?->id,
                'verified_at' => $paidAt,
                'paid_at' => $paidAt,
                'created_at' => $paidAt->copy()->subMinutes(30),
                'updated_at' => $paidAt,
            ]));
            $this->counts[$method === 'maya' ? 'Maya payments' : 'GCash payments']++;
        }
    }

    // ------------------------------------------------------------------
    // Inventory activity and restocks
    // ------------------------------------------------------------------
    private function createStockTakes(int $months): void
    {
        $from = now()->startOfMonth()->subMonths($months);
        $takers = array_filter([$this->vets->first(), $this->admin]);

        for ($week = $from->copy(); $week->lt(now()); $week->addWeek()) {
            for ($i = 0; $i < 2; $i++) {
                $item = $this->pick($this->inventory->values()->all());
                $at = $week->copy()->addDays(mt_rand(0, 6))->setTime(mt_rand(8, 17), mt_rand(0, 59));
                if ($at->gt(now())) {
                    continue;
                }

                InventoryLog::forceCreate($this->row('inventory_logs', [
                    'inventory_id' => $item->id,
                    'quantity_taken' => mt_rand(1, 6),
                    'taken_by' => $this->pick($takers)->id,
                    'taken_at' => $at,
                    'note' => '[demo] used for clinic procedures',
                    'billable' => false,
                    'created_at' => $at,
                    'updated_at' => $at,
                ]));
                $this->counts['stock takes']++;
            }
        }
    }

    private function createRestocks(int $months): void
    {
        if (!Schema::hasTable('purchase_receipts') || !Schema::hasTable('purchase_receipt_items')) {
            $this->warn('Restock receipts were skipped (run php artisan migrate first).');

            return;
        }

        $start = now()->startOfMonth()->subMonths($months);

        for ($m = 0; $m <= $months; $m++) {
            $monthStart = $start->copy()->addMonths($m);

            for ($r = 0; $r < 2; $r++) {
                $day = mt_rand(1, $m === $months ? max(1, now()->day - 1) : $monthStart->daysInMonth);
                $date = $monthStart->copy()->day($day);

                $receipt = PurchaseReceipt::forceCreate($this->row('purchase_receipts', [
                    'receipt_no' => 'DEMO-' . strtoupper(substr(md5((string) mt_rand()), 0, 6)),
                    'supplier' => $this->pick($this->suppliers),
                    'purchased_on' => $date->toDateString(),
                    'payment_method' => $this->pick(['cash', 'gcash', 'bank_transfer']),
                    'total_cost' => 0,
                    'recorded_by' => $this->admin?->id,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]));

                $total = 0;
                $picked = collect($this->inventory->values()->all())->shuffle()->take(mt_rand(3, 5));

                foreach ($picked as $item) {
                    $qty = mt_rand(10, 60);
                    $cost = round(max(1, (float) $item->unit_price * mt_rand(55, 70) / 100), 2);

                    PurchaseReceiptItem::forceCreate($this->row('purchase_receipt_items', [
                        'purchase_receipt_id' => $receipt->id,
                        'inventory_id' => $item->id,
                        'item_name' => $item->item_name,
                        'category' => $item->category,
                        'unit' => $item->unit,
                        'quantity' => $qty,
                        'unit_cost' => $cost,
                        'line_total' => round($qty * $cost, 2),
                        'expiry_date' => $date->copy()->addMonths(mt_rand(10, 20))->toDateString(),
                        'batch_no' => 'LOT-' . mt_rand(1000, 9999),
                        'created_at' => $date,
                        'updated_at' => $date,
                    ]));
                    $total += $qty * $cost;
                }

                $receipt->forceFill(['total_cost' => round($total, 2)])->save();
                $this->counts['restock receipts']++;
            }
        }
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------
    private function ensureInventory()
    {
        $catalog = [
            ['Amoxicillin 250mg', 'Medicine', 25], ['Metronidazole 250mg', 'Medicine', 40], ['Cefalexin 500mg', 'Medicine', 45],
            ['Deworming Tablet', 'Medicine', 60], ['Flea & Tick Drops', 'Medicine', 380],
            ['Anti-Rabies Vaccine', 'Vaccine', 350], ['5-in-1 Vaccine', 'Vaccine', 600],
            ['Syringe 3ml', 'Supply', 15], ['Surgical Gloves', 'Supply', 12], ['Suture Thread', 'Supply', 150],
            ['IV Fluids (Lactated Ringer)', 'Supply', 220], ['Cotton Roll', 'Supply', 90],
        ];

        $items = collect();

        foreach ($catalog as [$name, $category, $price]) {
            $item = Inventory::where('item_name', $name)->first();

            if (!$item) {
                $item = Inventory::forceCreate($this->row('inventory', [
                    'item_name' => $name, 'category' => $category, 'quantity' => 150, 'unit' => 'pcs',
                    'reorder_level' => 15, 'expiry_date' => now()->addMonths(12)->toDateString(), 'unit_price' => $price,
                ]));
            } elseif (Schema::hasColumn('inventory', 'unit_price') && (float) ($item->unit_price ?? 0) <= 0) {
                $item->forceFill(['unit_price' => $price])->save();
            }

            $items->put($name, $item);
        }

        return $items;
    }

    private function pickServiceSpecs(Pet $pet, ?string $size): array
    {
        $eligible = $this->services
            ->filter(fn ($s) => (!$s->species || strcasecmp($s->species, (string) $pet->species) === 0) && stripos($s->name, 'surg') === false)
            ->values();

        if ($eligible->isEmpty()) {
            return [];
        }

        $chosen = [];
        $count = $this->weighted([1 => 55, 2 => 33, 3 => 12]);

        for ($i = 0; $i < $count; $i++) {
            $category = $this->weighted(['General Care' => 40, 'Vaccinations' => 30, 'Grooming' => 22, 'Other' => 8]);
            $pool = $eligible->filter(fn ($s) => ($s->category ?: 'Other') === $category && !isset($chosen[$s->id]))->values();

            if ($pool->isNotEmpty()) {
                $service = $pool[mt_rand(0, $pool->count() - 1)];
                $chosen[$service->id] = $service;
            }
        }

        if (!$chosen) {
            $service = $eligible[mt_rand(0, $eligible->count() - 1)];
            $chosen[$service->id] = $service;
        }

        return array_values(array_map(fn ($s) => $this->spec($s, $size), $chosen));
    }

    private function spec(Service $s, ?string $size): array
    {
        return [
            'service' => $s,
            'name' => $s->name,
            'price' => $s->priceForSize($size),
            'minutes' => (int) ($s->duration_minutes ?: 30),
            'role' => $s->provider_role ?: (stripos($s->name, 'groom') !== false ? 'groomer' : 'vet'),
            'requires' => (bool) ($s->requires_consultation ?? false) || (bool) preg_match('/check.?up|consult/i', $s->name),
            'category' => (string) $s->category,
            'surgery' => stripos($s->name, 'surg') !== false,
        ];
    }

    private function pickHour(): int
    {
        return $this->weighted([7 => 6, 8 => 10, 9 => 12, 10 => 12, 11 => 9, 13 => 8, 14 => 10, 15 => 9, 16 => 7, 17 => 4]);
    }

    // Only the columns that exist in this database are written.
    private function row(string $table, array $data): array
    {
        $this->colCache[$table] ??= Schema::getColumnListing($table);

        return array_intersect_key($data, array_flip($this->colCache[$table]));
    }

    private function chance(float $p): bool
    {
        return mt_rand(1, 10000) <= (int) ($p * 10000);
    }

    private function pick(array $list)
    {
        return $list[mt_rand(0, count($list) - 1)];
    }

    private function weighted(array $map)
    {
        $roll = mt_rand(1, (int) array_sum($map));

        foreach ($map as $key => $weight) {
            $roll -= $weight;
            if ($roll <= 0) {
                return $key;
            }
        }

        return array_key_first($map);
    }
}