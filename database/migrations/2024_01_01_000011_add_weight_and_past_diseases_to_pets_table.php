<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->decimal('weight', 6, 2)->nullable()->after('birthdate'); // in kg
            $table->text('past_diseases')->nullable()->after('weight');
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn(['weight', 'past_diseases']);
        });
    }
};
