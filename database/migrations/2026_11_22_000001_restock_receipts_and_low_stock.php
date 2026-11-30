<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What the clinic bought to refill the inventory.
        if (!Schema::hasTable('purchase_receipts')) {
            Schema::create('purchase_receipts', function (Blueprint $table) {
                $table->id();
                $table->string('receipt_no', 60)->nullable();            // the supplier's receipt / invoice number
                $table->string('supplier', 150);
                $table->date('purchased_on');
                $table->string('payment_method', 20)->nullable();        // cash | gcash | bank_transfer | other
                $table->decimal('total_cost', 12, 2)->default(0);
                $table->text('notes')->nullable();
                $table->string('attachment_path')->nullable();           // photo / PDF of the paper receipt
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('purchase_receipt_items')) {
            Schema::create('purchase_receipt_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_receipt_id')->constrained('purchase_receipts')->cascadeOnDelete();
                $table->foreignId('inventory_id')->nullable()->constrained('inventory')->nullOnDelete();
                $table->string('item_name', 150);                        // kept as written on the receipt
                $table->string('category', 60)->nullable();
                $table->string('unit', 20)->nullable();
                $table->unsignedInteger('quantity');
                $table->decimal('unit_cost', 10, 2)->default(0);
                $table->decimal('line_total', 12, 2)->default(0);
                $table->date('expiry_date')->nullable();
                $table->string('batch_no', 60)->nullable();
                $table->timestamps();
            });
        }

        // Low stock alerts are sent once per item until it is restocked.
        Schema::table('inventory', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory', 'low_stock_alerted_at')) {
                $table->timestamp('low_stock_alerted_at')->nullable();
            }
        });

        // Items that are already low today are marked as alerted, so the admins are not flooded
        // with emails on day one. They are still listed on the Alerts page.
        DB::statement('UPDATE inventory SET low_stock_alerted_at = NOW() WHERE quantity <= reorder_level AND low_stock_alerted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_receipt_items');
        Schema::dropIfExists('purchase_receipts');

        Schema::table('inventory', function (Blueprint $table) {
            $table->dropColumn('low_stock_alerted_at');
        });
    }
};