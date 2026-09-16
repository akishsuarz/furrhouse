<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Guest/walk-in pets: no owner account required. Using the same
        // Pet model for guests (rather than a parallel table) means every
        // existing feature - medical records, appointments, billing,
        // analytics - automatically includes walk-ins with no extra code.
        DB::statement('ALTER TABLE pets MODIFY owner_id BIGINT UNSIGNED NULL');
        Schema::table('pets', function (Blueprint $table) {
            $table->boolean('is_guest')->default(false)->after('owner_id');
            $table->string('guest_owner_name')->nullable()->after('is_guest');
            $table->string('guest_owner_contact')->nullable()->after('guest_owner_name');
        });

        DB::statement('ALTER TABLE appointments MODIFY client_id BIGINT UNSIGNED NULL');
        DB::statement('ALTER TABLE billing MODIFY client_id BIGINT UNSIGNED NULL');

        // Staff schedule/status fields. clock_in_at / clock_out_at are
        // added now so next sprint's self-service clock-in has schema
        // ready - this sprint only exposes an admin-set status override.
        Schema::table('users', function (Blueprint $table) {
            $table->enum('staff_status', ['working', 'lunch', 'surgery', 'day_off', 'off_duty'])
                ->default('off_duty')->after('is_active');
            $table->timestamp('clock_in_at')->nullable()->after('staff_status');
            $table->timestamp('clock_out_at')->nullable()->after('clock_in_at');
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn(['is_guest', 'guest_owner_name', 'guest_owner_contact']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['staff_status', 'clock_in_at', 'clock_out_at']);
        });
    }
};
