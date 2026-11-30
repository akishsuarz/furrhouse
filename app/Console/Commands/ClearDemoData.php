<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Billing;
use App\Models\BillingItem;
use App\Models\InventoryLog;
use App\Models\MedicalRecord;
use App\Models\Payment;
use App\Models\Pet;
use App\Models\PreConsultation;
use App\Models\PrescriptionItem;
use App\Models\PurchaseReceipt;
use App\Models\User;
use App\Models\Vaccination;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Removes everything that php artisan demo:seed created. Real data is not touched.
class ClearDemoData extends Command
{
    protected $signature = 'demo:clear';

    protected $description = 'Remove the demo data created by demo:seed';

    public function handle(): int
    {
        $ownerIds = User::where('email', 'like', '%@demo.furrhouse.test')->pluck('id');
        $petIds = Pet::whereIn('owner_id', $ownerIds)->pluck('id');
        $appointmentIds = Appointment::whereIn('pet_id', $petIds)->pluck('id');
        $billIds = Billing::whereIn('pet_id', $petIds)->pluck('id');
        $recordIds = MedicalRecord::whereIn('pet_id', $petIds)->pluck('id');

        DB::transaction(function () use ($ownerIds, $petIds, $appointmentIds, $billIds, $recordIds) {
            Payment::whereIn('billing_id', $billIds)->orWhereIn('client_id', $ownerIds)->delete();
            BillingItem::whereIn('billing_id', $billIds)->delete();
            Billing::whereIn('id', $billIds)->delete();

            InventoryLog::where('note', 'like', '[demo]%')->delete();

            PrescriptionItem::whereIn('medical_record_id', $recordIds)->delete();
            MedicalRecord::whereIn('id', $recordIds)->delete();
            Vaccination::whereIn('pet_id', $petIds)->delete();

            AppointmentService::whereIn('appointment_id', $appointmentIds)->delete();
            Appointment::whereIn('id', $appointmentIds)->delete();

            PreConsultation::whereIn('pet_id', $petIds)->delete();

            DB::table('notifications')
                ->where('notifiable_type', User::class)
                ->whereIn('notifiable_id', $ownerIds)
                ->delete();

            if (Schema::hasTable('purchase_receipts')) {
                PurchaseReceipt::where('receipt_no', 'like', 'DEMO-%')->delete();
            }

            Pet::whereIn('id', $petIds)->delete();
            User::whereIn('id', $ownerIds)->delete();
        });

        $this->info('Demo data removed (' . $ownerIds->count() . ' demo pet owners and everything linked to them).');
        $this->line('The inventory items the demo needed (Amoxicillin, syringes, ...) stay, because they are normal inventory items.');

        return self::SUCCESS;
    }
}