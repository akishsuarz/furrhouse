<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index()
    {
        return view('admin.inventory', [
            'items' => Inventory::orderBy('item_name')->get(),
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
        ]);

        Inventory::create($data);

        return back()->with('success', 'Item added.');
    }

    public function updateQuantity(Request $request, Inventory $item)
    {
        $request->validate(['quantity' => ['required', 'integer', 'min:0']]);
        $item->update(['quantity' => $request->quantity]);

        return back()->with('success', 'Stock updated.');
    }

    public function destroy(Inventory $item)
    {
        $item->delete();
        return back()->with('success', 'Item deleted.');
    }
}
