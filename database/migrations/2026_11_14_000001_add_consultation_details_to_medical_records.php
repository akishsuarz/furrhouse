<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A consultation entry records more than a diagnosis: why the pet came,
        // what the vet found, the weight and temperature, and the follow-up.
        Schema::table('medical_records', function (Blueprint $table) {
            if (!Schema::hasColumn('medical_records', 'reason')) {
                $table->text('reason')->nullable()->after('record_date');
            }
            if (!Schema::hasColumn('medical_records', 'findings')) {
                $table->text('findings')->nullable()->after('reason');
            }
            if (!Schema::hasColumn('medical_records', 'weight_kg')) {
                $table->decimal('weight_kg', 5, 2)->nullable();
            }
            if (!Schema::hasColumn('medical_records', 'temperature_c')) {
                $table->decimal('temperature_c', 4, 1)->nullable();
            }
            if (!Schema::hasColumn('medical_records', 'follow_up_date')) {
                $table->date('follow_up_date')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('medical_records', function (Blueprint $table) {
            $table->dropColumn(['reason', 'findings', 'weight_kg', 'temperature_c', 'follow_up_date']);
        });
    }
};