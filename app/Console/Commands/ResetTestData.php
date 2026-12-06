<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Clears the testing data so the system starts clean. Staff accounts, services and inventory items stay.
class ResetTestData extends Command
{
    private const KEEP_CLIENT = 'client@furrhouse.com';

    protected $signature = 'clinic:reset-test-data {--clients : also remove the test pet owner accounts and pets (keeps client@furrhouse.com and its pets)} {--yes : do not ask for confirmation}';

    protected $description = 'Delete appointments, consultations, vaccinations, invoices, payments, stock logs, restock receipts, AI chats and notifications';

    // Children first. Every table is only touched when it exists.
    private array $tables = [
        'notifications', 'payments', 'billing_items', 'billing',
        'prescription_items', 'medical_records', 'vaccinations',
        'appointment_services', 'appointments', 'pre_consultations',
        'inventory_logs', 'purchase_receipt_items', 'purchase_receipts',
        'check_ins', 'idexx_sync_queue',
    ];

    public function handle(): int
    {
        $existing = array_values(array_filter($this->tables, fn ($t) => Schema::hasTable($t)));

        $this->warn('This permanently deletes ALL of these: ' . implode(', ', $existing) . '.');
        $this->line('Staff accounts, services and inventory items are kept.');
        if ($this->option('clients')) {
            $this->warn('It also deletes every pet owner account and pet, except ' . self::KEEP_CLIENT . ' and its pets.');
        }

        if (!$this->option('yes') && !$this->confirm('Did you back up the database? Delete the test data now?')) {
            $this->info('Nothing was changed.');

            return self::SUCCESS;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach ($existing as $table) {
                DB::table($table)->truncate();
            }

            if ($this->option('clients')) {
                $keep = User::where('email', self::KEEP_CLIENT)->first();

                $pets = DB::table('pets');
                if ($keep) {
                    $pets->where(fn ($q) => $q->whereNull('owner_id')->orWhere('owner_id', '!=', $keep->id));
                }
                $petCount = $pets->count();
                $pets->delete();

                $owners = DB::table('users')->where('role', 'client');
                if ($keep) {
                    $owners->where('id', '!=', $keep->id);
                }
                $ownerCount = $owners->count();
                $owners->delete();

                $this->line("Removed {$ownerCount} pet owner accounts and {$petCount} pets.");
            }

            // Low stock alerts start fresh.
            if (Schema::hasColumn('inventory', 'low_stock_alerted_at')) {
                DB::table('inventory')->update(['low_stock_alerted_at' => null]);
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        $this->info('Test data removed. The system is clean.');

        return self::SUCCESS;
    }
}