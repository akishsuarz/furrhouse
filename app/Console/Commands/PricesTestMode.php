<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

// For testing online payments with very little money: every service costs one peso, and "off" puts the real prices back.
class PricesTestMode extends Command
{
    protected $signature = 'prices:test-mode {mode : on or off} {--amount=1 : the price of every service while on}';

    protected $description = 'Set every service price to a peso for payment tests (on), or restore the real prices (off)';

    private function backupPath(): string
    {
        return storage_path('app/service-prices-backup.json');
    }

    public function handle(): int
    {
        $mode = strtolower((string) $this->argument('mode'));

        if ($mode === 'on') {
            if (File::exists($this->backupPath())) {
                $this->error('Test prices are already on. Run "php artisan prices:test-mode off" to put the real prices back first.');

                return self::FAILURE;
            }

            $amount = max(1, (float) $this->option('amount'));
            $backup = [
                'services' => DB::table('services')->pluck('price', 'id')->all(),
                'sizes' => DB::table('service_size_prices')->pluck('price', 'id')->all(),
            ];
            File::put($this->backupPath(), json_encode($backup));

            DB::table('services')->update(['price' => $amount]);
            DB::table('service_size_prices')->update(['price' => $amount]);

            $this->info('Every service now costs ₱' . number_format($amount, 2) . '. The real prices are saved. Run "php artisan prices:test-mode off" to restore them.');
            $this->line('Not changed: the ER fee (CLINIC settings), medicines and supplies, and invoices that already exist.');

            return self::SUCCESS;
        }

        if ($mode === 'off') {
            if (!File::exists($this->backupPath())) {
                $this->error('There is no saved price list. Test prices are not on.');

                return self::FAILURE;
            }

            $backup = json_decode(File::get($this->backupPath()), true);
            DB::transaction(function () use ($backup) {
                foreach ($backup['services'] ?? [] as $id => $price) {
                    DB::table('services')->where('id', $id)->update(['price' => $price]);
                }
                foreach ($backup['sizes'] ?? [] as $id => $price) {
                    DB::table('service_size_prices')->where('id', $id)->update(['price' => $price]);
                }
            });
            File::delete($this->backupPath());

            $this->info('The real service prices are back.');

            return self::SUCCESS;
        }

        $this->error('Use "on" or "off".');

        return self::FAILURE;
    }
}
