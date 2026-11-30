<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\InventoryLog;
use App\Services\LowStockService;
use App\Services\StockService;
use Carbon\Carbon;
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
            // Everything at or below its minimum stock.
            'lowItems' => $items->filter(fn ($i) => $i->quantity <= $i->reorder_level)->sortBy('quantity')->values(),
        ]);
    }

    // Quick add / restock without a receipt. For a purchase, use "Record restock receipt".
    public function store(Request $request, LowStockService $lowStock)
    {
        $data = $request->validate([
            'item_name' => ['required', 'string'],
            'category' => ['nullable', 'string'],
            'quantity' => ['required', 'integer', 'min:0'],
            'unit' => ['nullable', 'string'],
            'reorder_level' => ['nullable', 'integer', 'min:0'],
            'expiry_date' => ['nullable', 'date'],
            'unit_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
        ]);

        $price = $data['unit_price'] ?? null;
        unset($data['unit_price']);

        // If an item with this exact name already exists, treat this as a
        // restock (add to existing quantity) rather than creating a duplicate.
        $existing = Inventory::where('item_name', $data['item_name'])->first();

        if ($existing) {
            $existing->increment('quantity', $data['quantity']);
            if (!empty($data['expiry_date'])) {
                $existing->update(['expiry_date' => $data['expiry_date']]);
            }
            if ($price !== null) {
                $existing->forceFill(['unit_price' => $price])->save();
            }
            $lowStock->check($existing);

            return back()->with('success', "Restocked {$data['item_name']} (+{$data['quantity']}).");
        }

        $item = Inventory::create($data);
        if ($price !== null) {
            $item->forceFill(['unit_price' => $price])->save();
        }
        $lowStock->check($item);

        return back()->with('success', 'Item added.');
    }

    public function updateQuantity(Request $request, Inventory $item, LowStockService $lowStock)
    {
        $request->validate(['quantity' => ['required', 'integer', 'min:0']]);
        $item->update(['quantity' => $request->quantity]);
        $lowStock->check($item);

        return back()->with('success', 'Stock updated.');
    }

    // Withdraws stock (e.g. dispensing medicine during a visit) rather
    // than deleting the item entirely. Logged to inventory_logs, which feeds
    // the activity history and the "most dispensed" analytics.
    public function takeStock(Request $request, Inventory $item, StockService $stock)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $updated = $stock->take($item->id, $data['quantity'], $data['note'] ?? null, Auth::id());

        return back()->with('success', "Took {$data['quantity']} {$updated->unit} of {$updated->item_name} from stock. {$updated->quantity} left.");
    }

    // Activity history: every stock take by a vet or the admin, newest first.
    public function history(Request $request)
    {
        $itemId = $request->input('item') ?: null;
        $role = in_array($request->input('role'), ['vet', 'admin'], true) ? $request->input('role') : null;

        $monthStart = null;
        if (preg_match('/^\d{4}-\d{2}$/', (string) $request->input('month'))) {
            $monthStart = Carbon::createFromFormat('Y-m-d', $request->input('month') . '-01')->startOfMonth();
        }

        // Filters are applied the same way to the list and to the totals.
        $filtered = fn () => InventoryLog::query()
            ->when($itemId, fn ($q) => $q->where('inventory_id', $itemId))
            ->when($role, fn ($q) => $q->whereHas('takenBy', fn ($u) => $u->where('role', $role)))
            ->when($monthStart, fn ($q) => $q->whereBetween('taken_at', [$monthStart, $monthStart->copy()->endOfMonth()]));

        $logs = $filtered()
            ->with(['inventory', 'takenBy'])
            ->orderByDesc('taken_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $monthOptions = [];
        for ($i = 0; $i < 12; $i++) {
            $m = now()->startOfMonth()->subMonths($i);
            $monthOptions[$m->format('Y-m')] = $m->format('F Y');
        }

        return view('admin.inventory_history', [
            'logs' => $logs,
            'totalTakes' => $filtered()->count(),
            'totalUnits' => (int) $filtered()->sum('quantity_taken'),
            'items' => Inventory::orderBy('item_name')->get(['id', 'item_name']),
            'monthOptions' => $monthOptions,
            'selectedItem' => $itemId,
            'selectedRole' => $role,
            'selectedMonth' => $monthStart?->format('Y-m'),
        ]);
    }

    public function destroy(Inventory $item)
    {
        $item->delete();
        return back()->with('success', 'Item deleted.');
    }
}