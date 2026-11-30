<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- Appointments: scheduling details ----
        Schema::table('appointments', function (Blueprint $table) {
            if (!Schema::hasColumn('appointments', 'groomer_id')) {
                $table->foreignId('groomer_id')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('appointments', 'slot_count')) {
                $table->unsignedTinyInteger('slot_count')->default(1);      // how many 1-hour slots it takes
            }
            if (!Schema::hasColumn('appointments', 'needs_vet')) {
                $table->boolean('needs_vet')->default(true);
            }
            if (!Schema::hasColumn('appointments', 'needs_groomer')) {
                $table->boolean('needs_groomer')->default(false);
            }
            if (!Schema::hasColumn('appointments', 'is_emergency')) {
                $table->boolean('is_emergency')->default(false);
            }
            if (!Schema::hasColumn('appointments', 'arrive_by')) {
                $table->timestamp('arrive_by')->nullable();                 // ER: must arrive before this
            }
        });

        // Older appointments: grooming ones need a groomer instead of a vet.
        DB::table('appointments')->where('service_type', 'like', '%Groom%')->update(['needs_groomer' => true]);
        DB::table('appointments')->where('service_type', 'like', '%Groom%')->where('service_type', 'not like', '%,%')->update(['needs_vet' => false]);

        // ---- Services: who performs them, and whether pet owners can book them online ----
        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'provider_role')) {
                $table->string('provider_role', 20)->default('vet');        // 'vet' or 'groomer'
            }
            if (!Schema::hasColumn('services', 'online_bookable')) {
                $table->boolean('online_bookable')->default(true);
            }
        });

        DB::table('services')->where('name', 'Grooming')->update(['provider_role' => 'groomer']);

        // Surgery is scheduled by the front desk only. PLACEHOLDER duration and price.
        $now = now();
        DB::table('services')->insertOrIgnore([
            'name' => 'Surgery',
            'description' => 'Scheduled by the front desk after a consultation.',
            'category' => 'General Care',
            'duration_minutes' => 120,
            'price' => 2500,
            'size_based_pricing' => false,
            'is_active' => true,
            'sort_order' => 4,
            'provider_role' => 'vet',
            'online_bookable' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['provider_role', 'online_bookable']);
        });

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('groomer_id');
            $table->dropColumn(['slot_count', 'needs_vet', 'needs_groomer', 'is_emergency', 'arrive_by']);
        });
    }
};