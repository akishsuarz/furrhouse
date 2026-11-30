<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Which services are completed by saving a consultation entry (check-up, consultation).
        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'requires_consultation')) {
                $table->boolean('requires_consultation')->default(false);
            }
        });

        DB::statement("UPDATE services SET requires_consultation = 1 WHERE LOWER(name) LIKE '%check%up%' OR LOWER(name) LIKE '%checkup%' OR LOWER(name) LIKE '%consult%'");

        // The checklist: when a service on an appointment was done, and by whom.
        Schema::table('appointment_services', function (Blueprint $table) {
            if (!Schema::hasColumn('appointment_services', 'done_at')) {
                $table->timestamp('done_at')->nullable();
            }
            if (!Schema::hasColumn('appointment_services', 'done_by')) {
                $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            }
        });

        // Older visits: services of completed appointments count as done, and check-ups
        // that already have a consultation entry are done.
        DB::statement("UPDATE appointment_services aps JOIN appointments a ON a.id = aps.appointment_id SET aps.done_at = a.updated_at WHERE a.status = 'completed' AND aps.done_at IS NULL");
        DB::statement('UPDATE appointment_services aps JOIN services s ON s.id = aps.service_id JOIN medical_records m ON m.appointment_id = aps.appointment_id SET aps.done_at = m.created_at WHERE s.requires_consultation = 1 AND aps.done_at IS NULL');
        DB::statement('UPDATE appointment_services aps JOIN medical_records m ON m.appointment_id = aps.appointment_id SET aps.done_at = m.created_at WHERE aps.service_id IS NULL AND aps.done_at IS NULL');
    }

    public function down(): void
    {
        Schema::table('appointment_services', function (Blueprint $table) {
            $table->dropConstrainedForeignId('done_by');
            $table->dropColumn('done_at');
        });

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn('requires_consultation');
        });
    }
};