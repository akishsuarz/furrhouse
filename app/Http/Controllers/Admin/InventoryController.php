<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryController extends Controller
{
    public function index()
    {
        $items = Inventory::orderBy('item_name')->get();

        return view('admin.inventory', [
            'items' => $items,
            'categories' => $items->pluck('category')->filter()->unique()->values(),
            'totalItems' => $items->count(),
            'wellStocked' => $items->where('status', 'ok')->count(),
            'lowStock' => $items->where('status', 'low')->count() + $items->where('status', 'critical')->count(),
            'outOfStock' => $items->where('status', 'out_of_stock')->count(),
            'criticalItems' => $items->whereIn('status', ['critical', 'out_of_stock'])->sortBy('quantity'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'item_name' => ['required', 'string'],
            'category' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit' => ['nullable', 'string'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'expiry_date' => ['nullable', 'date'],
        ]);

        // If an item with this exact name already exists, treat this as a
        // restock (add to existing quantity) rather than creating a duplicate.
        $existing = Inventory::where('item_name', $data['item_name'])->first();

        if ($existing) {
            $existing->increment('quantity', $data['quantity']);
            if (!empty($data['expiry_date'])) {
                $existing->update(['expiry_date' => $data['expiry_date']]);
            }
            return back()->with('success', "Restocked {$data['item_name']} (+{$data['quantity']}).");
        }

        Inventory::create($data);

        return back()->with('success', 'Item added.');
    }

    public function updateQuantity(Request $request, Inventory $item)
    {
        $request->validate(['quantity' => ['required', 'integer', 'min:0']]);
        $item->update(['quantity' => $request->quantity]);

        return back()->with('success', 'Stock updated.');
    }

    // Withdraws stock (e.g. dispensing medicine during a visit) rather
    // than deleting the item entirely. Logged to inventory_logs so
    // Analytics can show "most dispensed" items.
    public function takeStock(Request $request, Inventory $item)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:' . $item->quantity],
        ]);

        $item->decrement('quantity', $data['quantity']);

        InventoryLog::create([
            'inventory_id' => $item->id,
            'quantity_taken' => $data['quantity'],
            'taken_by' => Auth::id(),
            'taken_at' => now(),
        ]);

        return back()->with('success', "Took {$data['quantity']} {$item->unit} of {$item->item_name} from stock.");
    }

    public function destroy(Inventory $item)
    {
        $item->delete();
        return back()->with('success', 'Item deleted.');
    }
}
