<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The clinic's bookable services. Add a row here to offer a new service online.
        if (!Schema::hasTable('services')) {
            Schema::create('services', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100)->unique();
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('duration_minutes')->default(30);
                $table->decimal('price', 10, 2)->default(0);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        // The services chosen for one appointment. Name, price and duration are
        // copied here so later price changes never alter old appointments.
        if (!Schema::hasTable('appointment_services')) {
            Schema::create('appointment_services', function (Blueprint $table) {
                $table->id();
                $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
                $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
                $table->string('service_name', 100);
                $table->decimal('price', 10, 2);
                $table->unsignedSmallInteger('duration_minutes');
                $table->timestamps();
            });
        }

        // Payment record for an appointment (to be completed in Sprint 7).
        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('appointment_id')->constrained('appointments')->cascadeOnDelete();
                $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('amount', 10, 2);
                $table->enum('method', ['cash', 'gcash']);
                $table->enum('status', ['pending', 'paid', 'failed'])->default('pending');
                $table->string('reference_no', 100)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        // The current services. insertOrIgnore skips any name that is already there.
        $now = now();
        DB::table('services')->insertOrIgnore([
            ['name' => 'Annual Check-Up', 'duration_minutes' => 30, 'price' => 350, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Vaccination',     'duration_minutes' => 15, 'price' => 500, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Consultation',    'duration_minutes' => 45, 'price' => 400, 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Grooming',        'duration_minutes' => 60, 'price' => 600, 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Dental Care',     'duration_minutes' => 40, 'price' => 550, 'sort_order' => 5, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('appointment_services');
        Schema::dropIfExists('services');
    }
};