<?php

namespace App\Console\Commands;

use App\Services\LowStockService;
use Illuminate\Console\Command;

// Run every morning by the scheduler: alerts the admins about items that reached their minimum stock.
class CheckLowStock extends Command
{
    protected $signature = 'inventory:check-low-stock';

    protected $description = 'Alert the admins about inventory items that reached their minimum stock';

    public function handle(LowStockService $lowStock): int
    {
        $this->info('Low stock alerts sent: ' . $lowStock->checkAll());

        return self::SUCCESS;
    }
}