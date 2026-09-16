<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Widen the role enum to include groomer.
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','vet','frontdesk','groomer','client') NOT NULL");

        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('full_name');
            $table->boolean('is_active')->default(true)->after('role');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username', 'is_active', 'last_login_at']);
        });
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('admin','vet','frontdesk','client') NOT NULL");
    }
};
