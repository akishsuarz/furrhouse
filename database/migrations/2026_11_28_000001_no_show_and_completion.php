<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "no_show" is a new status, so the status column becomes plain text.
        DB::statement("ALTER TABLE appointments MODIFY status VARCHAR(20) NOT NULL DEFAULT 'pending'");

        Schema::table('appointments', function (Blueprint $table) {
            if (!Schema::hasColumn('appointments', 'no_show_reason')) {
                $table->string('no_show_reason', 255)->nullable();
            }
            if (!Schema::hasColumn('appointments', 'no_show_at')) {
                $table->timestamp('no_show_at')->nullable();
            }
            if (!Schema::hasColumn('appointments', 'no_show_by')) {
                $table->foreignId('no_show_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        // Visits whose services are all done already are finished.
        DB::statement(
            "UPDATE appointments a SET a.status = 'completed' "
            . "WHERE a.status IN ('pending', 'confirmed', 'checked_in') "
            . 'AND EXISTS (SELECT 1 FROM appointment_services s WHERE s.appointment_id = a.id) '
            . 'AND NOT EXISTS (SELECT 1 FROM appointment_services s2 WHERE s2.appointment_id = a.id AND s2.done_at IS NULL)'
        );
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('no_show_by');
            $table->dropColumn(['no_show_reason', 'no_show_at']);
        });
    }
};