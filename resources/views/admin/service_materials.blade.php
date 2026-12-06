@extends('layouts.admin-portal')
@section('content')

<style>
    .mat-row { display:flex; gap:10px; align-items:center; flex-wrap:wrap; padding:8px 0; border-bottom:1px solid var(--line); }
    .mat-row:last-child { border-bottom:none; }
    .mat-input { padding:6px 9px; border:1.5px solid var(--line); border-radius:8px; font-size:0.85rem; font-family:inherit; background:#fff; }
</style>

<div style="margin-bottom:12px;">
    <a href="{{ route('admin.inventory') }}" class="pill-btn" style="text-decoration:none;">← Back to Inventory</a>
</div>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);"> Service materials</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">What each service uses from the inventory. When the vet or groomer clicks <strong>Done</strong> on the service, these are taken from stock automatically.</p>
    </div>
</div>

<div class="panel" style="background:#FFFCF3; border-color:#E6D3A8;">
    <div style="font-size:0.86rem; color:#4a463d; line-height:1.6;">
        <strong>Charge on the invoice?</strong> Leave it unticked when the service price already includes the item (for example the vaccine in a vaccination).
        Tick it only for items that are priced separately, and they will be added to the invoice as a separate line.
        Check-ups and consultations are not listed: they are completed by consultation entries.
    </div>
</div>

@foreach($services->groupBy(fn ($s) => $s->category ?: 'Other') as $category => $group)
    <h3 style="margin:18px 0 8px; font-size:0.95rem; color:var(--leaf-dark);">{{ $category }}</h3>

    @foreach($group as $service)
    <div class="panel">
        <div class="panel-head">
            <h2 style="font-size:1rem;">{{ $service->name }}</h2>
            <span style="font-size:0.78rem; color:#8a877c;">{{ $service->provider_role === 'groomer' ? 'Groomer' : 'Veterinarian' }}</span>
        </div>

        @forelse($service->materials as $m)
            <form method="POST" action="{{ route('admin.materials.update', $m) }}" class="mat-row">
                @csrf
                <div style="flex:1; min-width:180px;">
                    <strong style="font-size:0.9rem;">{{ $m->inventory->item_name ?? 'Deleted item' }}</strong>
                    <div style="font-size:0.74rem; color:#8a877c;">{{ $m->inventory ? $m->inventory->quantity . ' ' . $m->inventory->unit . ' in stock' : '' }}</div>
                </div>
                <label style="font-size:0.8rem;">Qty
                    <input type="number" name="quantity" min="1" max="100" value="{{ $m->quantity }}" class="mat-input" style="width:70px;">
                </label>
                <label style="font-size:0.8rem; display:flex; align-items:center; gap:5px;">
                    <input type="checkbox" name="billable" value="1" {{ $m->billable ? 'checked' : '' }}> Charge on the invoice
                </label>
                <button class="pill-btn" style="border:none; cursor:pointer;">Save</button>
                <button type="submit" formaction="{{ route('admin.materials.destroy', $m) }}" class="pill-btn" style="border:none; cursor:pointer; color:var(--danger);" onclick="return confirm('Remove this material from the service?');">Remove</button>
            </form>
        @empty
            <p style="font-size:0.84rem; color:#8a877c; margin:0 0 8px;">No materials yet. Nothing is taken from stock when this service is marked Done.</p>
        @endforelse

        <form method="POST" action="{{ route('admin.materials.store', $service) }}" class="mat-row" style="border-top:1px dashed var(--line); margin-top:6px; padding-top:12px;">
            @csrf
            <select name="inventory_id" required class="mat-input" style="min-width:210px;">
                <option value="">+ Add an inventory item…</option>
                @foreach($inventory as $i)
                    <option value="{{ $i->id }}">{{ $i->item_name }} ({{ $i->quantity }} {{ $i->unit }})</option>
                @endforeach
            </select>
            <label style="font-size:0.8rem;">Qty
                <input type="number" name="quantity" min="1" max="100" value="1" class="mat-input" style="width:70px;">
            </label>
            <label style="font-size:0.8rem; display:flex; align-items:center; gap:5px;">
                <input type="checkbox" name="billable" value="1"> Charge on the invoice
            </label>
            <button class="confirm-btn" style="width:auto; padding:7px 18px; margin:0;">Add</button>
        </form>
    </div>
    @endforeach
@endforeach
@endsection