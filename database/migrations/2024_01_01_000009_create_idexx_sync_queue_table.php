<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// This table simulates the "waiting to sync" queue described in the
// project's Q&A: when a note is added while offline, it's marked
// pending here, then pushed to the IDEXX bridge once connectivity
// (or a scheduled job) picks it up. See app/Services/IdexxBridge.php.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idexx_sync_queue', function (Blueprint $table) {
            $table->id();
            $table->string('record_type');           // e.g. 'medical_record'
            $table->unsignedBigInteger('record_id');
            $table->enum('status', ['pending', 'synced', 'failed'])->default('pending');
            $table->text('payload')->nullable();      // the XML/JSON that would be sent to IDEXX
            $table->timestamp('synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('idexx_sync_queue');
    }
};
