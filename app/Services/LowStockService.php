<?php

namespace App\Services;

use App\Models\Inventory;
use App\Models\User;
use App\Notifications\LowStockAlert;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

// Tells the admins when an item reaches its minimum stock (once, until it is restocked).
class LowStockService
{
    public function check(?Inventory $item): bool
    {
        if (!$item) {
            return false;
        }

        $item->refresh();

        // Above the minimum again (restocked): the alert is armed for the next time.
        if ($item->quantity > $item->reorder_level) {
            if ($item->low_stock_alerted_at) {
                $item->forceFill(['low_stock_alerted_at' => null])->save();
            }

            return false;
        }

        if ($item->low_stock_alerted_at) {
            return false;       // the admins already know
        }

        $item->forceFill(['low_stock_alerted_at' => now()])->save();
        $this->notifyAdmins($item);

        return true;
    }

    // Used by the daily check. Returns how many alerts were sent.
    public function checkAll(): int
    {
        // Restocked items are re-armed.
        Inventory::whereNotNull('low_stock_alerted_at')
            ->whereColumn('quantity', '>', 'reorder_level')
            ->update(['low_stock_alerted_at' => null]);

        $sent = 0;

        Inventory::whereColumn('quantity', '<=', 'reorder_level')
            ->whereNull('low_stock_alerted_at')
            ->get()
            ->each(function ($item) use (&$sent) {
                if ($this->check($item)) {
                    $sent++;
                }
            });

        return $sent;
    }

    private function notifyAdmins(Inventory $item): void
    {
        $admins = User::where('role', 'admin')->where('is_active', true)->get();

        try {
            Notification::send($admins, new LowStockAlert($item));
        } catch (\Throwable $e) {
            // The in-app alert is saved first; only the email can fail.
            Log::warning('Low stock alert failed: ' . $e->getMessage());
        }
    }
}