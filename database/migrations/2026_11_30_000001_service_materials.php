<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What each service uses from the inventory (taken automatically when the service is marked Done).
        if (!Schema::hasTable('service_materials')) {
            Schema::create('service_materials', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
                $table->foreignId('inventory_id')->constrained('inventory')->cascadeOnDelete();
                $table->unsignedSmallInteger('quantity')->default(1);
                $table->boolean('billable')->default(false);     // also charged on the bill (off: the service price covers it)
                $table->timestamps();
                $table->unique(['service_id', 'inventory_id']);
            });
        }

        // Which stock takes came from a service being marked Done (so Undo can put them back).
        Schema::table('inventory_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('inventory_logs', 'service_line_id')) {
                $table->unsignedBigInteger('service_line_id')->nullable()->index();
            }
        });

        // Defaults for vaccinations: the vaccine with the same name as the service, plus a syringe.
        $syringe = DB::table('inventory')->whereRaw('LOWER(item_name) LIKE ?', ['%syringe%'])->orderBy('id')->first();

        foreach (DB::table('services')->where('category', 'Vaccinations')->get() as $service) {
            $vaccine = DB::table('inventory')->whereRaw('LOWER(item_name) = ?', [mb_strtolower($service->name)])->first();

            foreach (array_filter([$vaccine, $syringe]) as $item) {
                DB::table('service_materials')->insertOrIgnore([
                    'service_id' => $service->id,
                    'inventory_id' => $item->id,
                    'quantity' => 1,
                    'billable' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_materials');

        Schema::table('inventory_logs', function (Blueprint $table) {
            $table->dropColumn('service_line_id');
        });
    }
};