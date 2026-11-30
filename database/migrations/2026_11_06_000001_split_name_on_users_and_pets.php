<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // ---- users: last_name / first_name / middle_name ----
        Schema::table('users', function (Blueprint $t) {
            $t->string('last_name', 50)->nullable()->after('id');
            $t->string('first_name', 50)->nullable()->after('last_name');
            $t->string('middle_name', 50)->nullable()->after('first_name');
            $t->index(['last_name', 'first_name']);
        });

        // The four seeded test accounts get exact names; everyone else is
        // split as best we can: first word = first name, the rest = last name.
        $seeded = [
            'admin@furrhouse.com'     => ['Admin', 'Clinic'],
            'vet@furrhouse.com'       => ['Asher', 'Noah'],
            'frontdesk@furrhouse.com' => ['Staff', 'Front Desk'],
            'client@furrhouse.com'    => ['Dela Cruz', 'Juan'],
        ];

        DB::table('users')->orderBy('id')->get()->each(function ($u) use ($seeded) {
            if (isset($seeded[$u->email])) {
                [$last, $first] = $seeded[$u->email];
            } else {
                $name  = preg_replace('/^dr\.?\s+/i', '', trim($u->full_name ?? ''));
                $parts = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);
                $first = array_shift($parts) ?: '';
                $last  = $parts ? implode(' ', $parts) : $first;
            }
            DB::table('users')->where('id', $u->id)->update([
                'last_name'  => $last,
                'first_name' => $first,
            ]);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn('full_name');
        });

        // ---- pets: walk-in (guest) owner name ----
        Schema::table('pets', function (Blueprint $t) {
            $t->string('guest_owner_last_name', 50)->nullable();
            $t->string('guest_owner_first_name', 50)->nullable();
            $t->string('guest_owner_middle_name', 50)->nullable();
        });

        DB::table('pets')->whereNotNull('guest_owner_name')->orderBy('id')->get()->each(function ($p) {
            $parts = preg_split('/\s+/', trim($p->guest_owner_name), -1, PREG_SPLIT_NO_EMPTY);
            $first = array_shift($parts) ?: '';
            DB::table('pets')->where('id', $p->id)->update([
                'guest_owner_first_name' => $first,
                'guest_owner_last_name'  => $parts ? implode(' ', $parts) : $first,
            ]);
        });

        Schema::table('pets', function (Blueprint $t) {
            $t->dropColumn('guest_owner_name');
        });
    }

    public function down(): void
    {
        // Not reversible on purpose. Restore the database backup instead.
    }
};
