<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------------- Bills ----------------
        Schema::table('billing', function (Blueprint $table) {
            if (!Schema::hasColumn('billing', 'pet_id')) {
                $table->foreignId('pet_id')->nullable()->after('id')->constrained('pets')->nullOnDelete();
            }
            if (!Schema::hasColumn('billing', 'bill_no')) {
                $table->string('bill_no', 30)->nullable()->unique();
            }
            if (!Schema::hasColumn('billing', 'discount')) {
                $table->decimal('discount', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('billing', 'prepaid_amount')) {
                $table->decimal('prepaid_amount', 10, 2)->default(0);      // already paid online when booking
            }
            if (!Schema::hasColumn('billing', 'notes')) {
                $table->text('notes')->nullable();
            }
            if (!Schema::hasColumn('billing', 'payment_method')) {
                $table->string('payment_method', 10)->nullable();          // cash | gcash | prepaid
            }
            if (!Schema::hasColumn('billing', 'reference_no')) {
                $table->string('reference_no', 100)->nullable();
            }
            if (!Schema::hasColumn('billing', 'paid_at')) {
                $table->timestamp('paid_at')->nullable();
            }
            if (!Schema::hasColumn('billing', 'finalized_at')) {
                $table->timestamp('finalized_at')->nullable();
            }
            if (!Schema::hasColumn('billing', 'finalized_by')) {
                $table->foreignId('finalized_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('billing', 'received_by')) {
                $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('billing', 'receipt_no')) {
                $table->string('receipt_no', 30)->nullable()->unique();
            }
            if (!Schema::hasColumn('billing', 'receipt_issued_at')) {
                $table->timestamp('receipt_issued_at')->nullable();
            }
            if (!Schema::hasColumn('billing', 'admitted_on')) {
                $table->date('admitted_on')->nullable();                   // confinement
            }
            if (!Schema::hasColumn('billing', 'discharged_on')) {
                $table->date('discharged_on')->nullable();
            }
        });

        // A bill's life: draft -> unpaid (finalized) -> paid. Walk-in bills may have no appointment or account.
        DB::statement("ALTER TABLE billing MODIFY payment_status VARCHAR(20) NOT NULL DEFAULT 'unpaid'");
        DB::statement('ALTER TABLE billing MODIFY appointment_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE billing MODIFY client_id BIGINT UNSIGNED NULL');

        // Old bills: fill in the new fields so they show up properly.
        DB::statement('UPDATE billing SET pet_id = (SELECT pet_id FROM appointments WHERE appointments.id = billing.appointment_id) WHERE pet_id IS NULL AND appointment_id IS NOT NULL');
        DB::statement("UPDATE billing SET paid_at = payment_date WHERE payment_status = 'paid' AND paid_at IS NULL AND payment_date IS NOT NULL");
        DB::statement("UPDATE billing SET bill_no = CONCAT('B-', LPAD(id, 6, '0')) WHERE bill_no IS NULL");
        DB::statement("UPDATE billing SET receipt_no = CONCAT('FH-', YEAR(created_at), '-', LPAD(id, 6, '0')), receipt_issued_at = COALESCE(paid_at, created_at) WHERE payment_status = 'paid' AND receipt_no IS NULL");

        // ---------------- Bill lines ----------------
        Schema::table('billing_items', function (Blueprint $table) {
            if (!Schema::hasColumn('billing_items', 'item_type')) {
                $table->string('item_type', 20)->default('other');         // service | procedure | medicine | supply | confinement | other
            }
            if (!Schema::hasColumn('billing_items', 'unit_price')) {
                $table->decimal('unit_price', 10, 2)->default(0);
            }
            if (!Schema::hasColumn('billing_items', 'inventory_id')) {
                $table->foreignId('inventory_id')->nullable()->constrained('inventory')->nullOnDelete();
            }
            if (!Schema::hasColumn('billing_items', 'source')) {
                $table->string('source', 20)->default('manual');          // appointment | stock | manual
            }
            if (!Schema::hasColumn('billing_items', 'source_id')) {
                $table->unsignedBigInteger('source_id')->nullable();
            }
            if (!Schema::hasColumn('billing_items', 'deduct_on_finalize')) {
                $table->boolean('deduct_on_finalize')->default(false);     // take it from the inventory when the bill is finalized
            }
            if (!Schema::hasColumn('billing_items', 'stock_deducted')) {
                $table->boolean('stock_deducted')->default(false);
            }
        });

        // "amount" is the line total (quantity x unit price). Old lines: derive the unit price.
        DB::statement('UPDATE billing_items SET unit_price = IF(quantity > 0, amount / quantity, amount) WHERE unit_price = 0');

        // ---------------- Inventory: selling price, and links from stock takes to patients ----------------
        Schema::table('inventory', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory', 'unit_price')) {
                $table->decimal('unit_price', 10, 2)->default(0);          // what the clinic charges per unit
            }
        });

        Schema::table('inventory_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_logs', 'pet_id')) {
                $table->foreignId('pet_id')->nullable()->constrained('pets')->nullOnDelete();
            }
            if (!Schema::hasColumn('inventory_logs', 'appointment_id')) {
                $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            }
            if (!Schema::hasColumn('inventory_logs', 'billable')) {
                $table->boolean('billable')->default(false);               // used on a patient: goes on the bill
            }
            if (!Schema::hasColumn('inventory_logs', 'billed_item_id')) {
                $table->unsignedBigInteger('billed_item_id')->nullable();  // the bill line it ended up on
            }
        });

        // ---------------- Payments: bill payments and online booking prepayments ----------------
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'kind')) {
                $table->string('kind', 10)->default('booking');            // booking (when booked online) | bill
            }
            if (!Schema::hasColumn('payments', 'billing_id')) {
                $table->foreignId('billing_id')->nullable()->constrained('billing')->nullOnDelete();
            }
        });

        DB::statement('ALTER TABLE payments MODIFY appointment_id BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        // Not reversible on purpose: it would delete bill data. Restore the database backup instead.
    }
};