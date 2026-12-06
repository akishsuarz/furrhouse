<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Invoices were numbered B-000123. They are now INV-000123 (a bill is called an invoice in the system).
// Receipts keep their own numbers (FH-2026-000123).
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("UPDATE billing SET bill_no = CONCAT('INV-', LPAD(id, 6, '0')) WHERE bill_no LIKE 'B-%'");
    }

    public function down(): void
    {
        DB::statement("UPDATE billing SET bill_no = CONCAT('B-', LPAD(id, 6, '0')) WHERE bill_no LIKE 'INV-%'");
    }
};
