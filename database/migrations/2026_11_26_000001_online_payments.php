<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (!Schema::hasColumn('payments', 'provider')) {
                $table->string('provider', 20)->nullable();          // maya | simulated
            }
            if (!Schema::hasColumn('payments', 'provider_ref')) {
                $table->string('provider_ref', 100)->nullable();     // Maya's checkout id
            }
            if (!Schema::hasColumn('payments', 'request_ref')) {
                $table->string('request_ref', 60)->nullable()->index();   // our own reference for the attempt
            }
        });

        // The method can now be maya as well as cash and gcash.
        DB::statement("ALTER TABLE payments MODIFY method VARCHAR(20) NOT NULL DEFAULT 'cash'");
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['provider', 'provider_ref', 'request_ref']);
        });
    }
};