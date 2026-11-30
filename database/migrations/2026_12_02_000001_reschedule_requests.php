<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('reschedule_requests')) {
            Schema::create('reschedule_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('source', 12)->default('client');          // client | frontdesk
                $table->string('status', 12)->default('pending');         // pending | approved | declined | cancelled
                $table->date('old_date');
                $table->string('old_time', 8);
                $table->date('new_date');
                $table->string('new_time', 8);
                $table->string('reason', 255)->nullable();                // the pet owner's reason
                $table->string('decision_note', 255)->nullable();         // why it was declined / the front desk's note
                $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('appointments', function (Blueprint $table) {
            if (!Schema::hasColumn('appointments', 'reschedule_count')) {
                $table->unsignedTinyInteger('reschedule_count')->default(0);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reschedule_requests');

        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('reschedule_count');
        });
    }
};