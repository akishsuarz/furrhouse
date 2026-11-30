<?php

namespace App\Http\Controllers\Vet;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryLog;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// Lets a vet take medicine and supplies straight from the clinic inventory.
class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->input('q', ''));

        $items = Inventory::query()
            ->when($search !== '', fn ($q) => $q->where('item_name', 'like', "%{$search}%")
                ->orWhere('category', 'like', "%{$search}%"))
            ->orderBy('item_name')
            ->get();

        // This vet's own recent stock takes.
        $myLogs = InventoryLog::with('inventory')
            ->where('taken_by', Auth::id())
            ->orderByDesc('taken_at')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        return view('vet.inventory', compact('items', 'search', 'myLogs'));
    }

    public function take(Request $request, Inventory $item, StockService $stock)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = $stock->take($item->id, $data['quantity'], $data['note'] ?? null, Auth::id());

        return back()->with('success', "Took {$data['quantity']} {$updated->unit} of {$updated->item_name}. {$updated->quantity} left in stock.");
    }
}