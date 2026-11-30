<?php

namespace App\Notifications;

use App\Models\Inventory;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

// Sent to the admins when an inventory item reaches its minimum stock.
class LowStockAlert extends Notification
{
    public function __construct(public Inventory $item)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    private function headline(): string
    {
        return $this->item->quantity <= 0
            ? $this->item->item_name . ' is out of stock'
            : 'Only ' . $this->item->quantity . ' ' . ($this->item->unit ?: 'pcs') . ' of ' . $this->item->item_name . ' left';
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Low stock: ' . $this->item->item_name)
            ->greeting('Hello ' . $notifiable->first_name . '!')
            ->line($this->headline() . '. The minimum stock is ' . $this->item->reorder_level . '.')
            ->line('Please restock it soon so the clinic does not run out.')
            ->action('Record a restock', route('admin.restocks.create', ['item' => $this->item->id]))
            ->line('Furrhouse Veterinary Clinic inventory alert');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'low_stock',
            'title' => 'Low stock: ' . $this->item->item_name,
            'message' => $this->headline() . ' (minimum ' . $this->item->reorder_level . ').',
            'inventory_id' => $this->item->id,
            'url' => route('admin.restocks.create', ['item' => $this->item->id], false),
        ];
    }
}