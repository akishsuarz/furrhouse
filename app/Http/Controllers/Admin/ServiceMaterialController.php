<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Service;
use App\Models\ServiceMaterial;
use Illuminate\Http\Request;

// Admin: what each service uses from the inventory (taken automatically when it is marked Done).
class ServiceMaterialController extends Controller
{
    public function index()
    {
        // Check-ups and consultations are completed by consultation entries, so they have no Done button.
        $services = Service::active()
            ->with('materials.inventory')
            ->orderBy('category')->orderBy('sort_order')->orderBy('name')
            ->get()
            ->reject(fn ($s) => $s->requires_consultation)
            ->values();

        $inventory = Inventory::orderBy('item_name')->get(['id', 'item_name', 'unit', 'quantity']);

        return view('admin.service_materials', compact('services', 'inventory'));
    }

    public function store(Request $request, Service $service)
    {
        $data = $request->validate([
            'inventory_id' => ['required', 'integer', 'exists:inventory,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ], [
            'inventory_id.required' => 'Please choose an inventory item.',
        ]);

        ServiceMaterial::updateOrCreate(
            ['service_id' => $service->id, 'inventory_id' => $data['inventory_id']],
            ['quantity' => $data['quantity'], 'billable' => $request->boolean('billable')]
        );

        return back()->with('success', 'Material saved for ' . $service->name . '.');
    }

    public function update(Request $request, ServiceMaterial $material)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100'],
        ]);

        $material->update(['quantity' => $data['quantity'], 'billable' => $request->boolean('billable')]);

        return back()->with('success', 'Material updated.');
    }

    public function destroy(ServiceMaterial $material)
    {
        $material->delete();

        return back()->with('success', 'Material removed.');
    }
}