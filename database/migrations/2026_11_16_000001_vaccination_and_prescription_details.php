<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Vaccinations: other clinics, declined doses, reminders ----
        Schema::table('vaccinations', function (Blueprint $table) {
            if (!Schema::hasColumn('vaccinations', 'status')) {
                $table->string('status', 20)->default('given')->after('due_date');   // given | declined
            }
            if (!Schema::hasColumn('vaccinations', 'is_external')) {
                $table->boolean('is_external')->default(false);                      // given at another clinic
            }
            if (!Schema::hasColumn('vaccinations', 'administered_time')) {
                $table->time('administered_time')->nullable();
            }
            if (!Schema::hasColumn('vaccinations', 'place')) {
                $table->string('place', 150)->nullable();                            // the other clinic
            }
            if (!Schema::hasColumn('vaccinations', 'notes')) {
                $table->string('notes', 500)->nullable();                            // e.g. reason for declining
            }
            if (!Schema::hasColumn('vaccinations', 'remind_on')) {
                $table->date('remind_on')->nullable();                               // declined: remind the owner on this day
            }
            if (!Schema::hasColumn('vaccinations', 'last_reminded_at')) {
                $table->timestamp('last_reminded_at')->nullable();
            }
        });

        // ---- Prescriptions: one row per medicine ----
        if (!Schema::hasTable('prescription_items')) {
            Schema::create('prescription_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('medical_record_id')->constrained('medical_records')->cascadeOnDelete();
                $table->string('medicine_name', 150);
                $table->string('dosage', 100)->nullable();
                $table->string('frequency', 100)->nullable();
                $table->string('duration', 100)->nullable();
                $table->string('instructions', 500)->nullable();
                $table->foreignId('inventory_id')->nullable()->constrained('inventory')->nullOnDelete();
                $table->unsignedInteger('quantity_dispensed')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prescription_items');

        Schema::table('vaccinations', function (Blueprint $table) {
            $table->dropColumn(['status', 'is_external', 'administered_time', 'place', 'notes', 'remind_on', 'last_reminded_at']);
        });
    }
};