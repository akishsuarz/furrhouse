<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---- 1. Pet size ----
        if (!Schema::hasColumn('pets', 'size')) {
            Schema::table('pets', function (Blueprint $table) {
                $table->string('size', 20)->nullable()->after('weight');
            });
        }

        // ---- 2. More detail on each service ----
        Schema::table('services', function (Blueprint $table) {
            if (!Schema::hasColumn('services', 'category')) {
                $table->string('category', 50)->nullable()->after('description');
            }
            if (!Schema::hasColumn('services', 'species')) {
                $table->string('species', 20)->nullable()->after('category');   // null = for every species
            }
            if (!Schema::hasColumn('services', 'size_based_pricing')) {
                $table->boolean('size_based_pricing')->default(false)->after('price');
            }
        });

        // ---- 3. Price per pet size (used by Grooming) ----
        if (!Schema::hasTable('service_size_prices')) {
            Schema::create('service_size_prices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();
                $table->string('size', 20);
                $table->decimal('price', 10, 2);
                $table->timestamps();
                $table->unique(['service_id', 'size']);
            });
        }

        // ---- 4. Give existing pets a size from their weight (where known) ----
        DB::table('pets')->whereNull('size')->whereNotNull('weight')->where('weight', '>', 0)->where('weight', '<', 10)->update(['size' => 'small']);
        DB::table('pets')->whereNull('size')->whereNotNull('weight')->where('weight', '>=', 10)->where('weight', '<', 25)->update(['size' => 'medium']);
        DB::table('pets')->whereNull('size')->whereNotNull('weight')->where('weight', '>=', 25)->where('weight', '<', 40)->update(['size' => 'large']);
        DB::table('pets')->whereNull('size')->whereNotNull('weight')->where('weight', '>=', 40)->update(['size' => 'extra_large']);

        // ---- 5. Service data ----
        $now = now();

        DB::table('services')->where('name', 'Annual Check-Up')->update(['category' => 'General Care', 'sort_order' => 1]);
        DB::table('services')->where('name', 'Consultation')->update(['category' => 'General Care', 'sort_order' => 2]);
        DB::table('services')->where('name', 'Dental Care')->update(['category' => 'General Care', 'sort_order' => 3]);
        DB::table('services')->where('name', 'Grooming')->update([
            'category' => 'Grooming',
            'size_based_pricing' => true,
            'sort_order' => 30,
            'description' => "Price depends on your pet's size.",
        ]);

        // The single generic "Vaccination" is replaced by the specific varieties below.
        // It stays in the table (inactive) so old appointments and reports keep working.
        DB::table('services')->where('name', 'Vaccination')->update(['category' => 'Vaccinations', 'is_active' => false]);

        // PLACEHOLDER PRICES: replace with the clinic's real rates.
        $vaccines = [
            ['Anti-Rabies Vaccine',        null,  350, 'Yearly rabies protection for dogs and cats.'],
            ['5-in-1 Vaccine (DHPP)',      'Dog', 600, 'Distemper, hepatitis, parvovirus and parainfluenza.'],
            ['6-in-1 Vaccine',             'Dog', 700, '5-in-1 plus leptospirosis.'],
            ['8-in-1 Vaccine',             'Dog', 800, 'Broader combination vaccine for dogs.'],
            ['Kennel Cough (Bordetella)',  'Dog', 600, 'Protection against kennel cough.'],
            ['3-in-1 Vaccine (FVRCP)',     'Cat', 650, 'Rhinotracheitis, calicivirus and panleukopenia.'],
            ['4-in-1 Vaccine',             'Cat', 750, 'FVRCP plus chlamydia.'],
            ['Feline Leukemia (FeLV)',     'Cat', 800, 'Protection against feline leukemia virus.'],
        ];
        foreach ($vaccines as $i => [$name, $species, $price, $description]) {
            DB::table('services')->insertOrIgnore([
                'name' => $name,
                'description' => $description,
                'category' => 'Vaccinations',
                'species' => $species,
                'duration_minutes' => 15,
                'price' => $price,
                'size_based_pricing' => false,
                'is_active' => true,
                'sort_order' => 10 + $i,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // PLACEHOLDER PRICES: grooming by pet size.
        $groomingId = DB::table('services')->where('name', 'Grooming')->value('id');
        if ($groomingId) {
            foreach (['small' => 600, 'medium' => 800, 'large' => 1000, 'extra_large' => 1300] as $size => $price) {
                DB::table('service_size_prices')->insertOrIgnore([
                    'service_id' => $groomingId,
                    'size' => $size,
                    'price' => $price,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_size_prices');

        Schema::table('services', function (Blueprint $table) {
            $table->dropColumn(['category', 'species', 'size_based_pricing']);
        });

        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn('size');
        });
    }
};