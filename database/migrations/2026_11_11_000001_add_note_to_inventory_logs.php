<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Optional reason / patient written when stock is taken.
        if (!Schema::hasColumn('inventory_logs', 'note')) {
            Schema::table('inventory_logs', function (Blueprint $table) {
                $table->string('note', 255)->nullable()->after('taken_at');
            });
        }
    }

    public function down(): void
    {
        Schema::table('inventory_logs', function (Blueprint $table) {
            $table->dropColumn('note');
        });
    }
};