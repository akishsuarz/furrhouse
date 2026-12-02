@extends('layouts.admin-portal')
@section('content')

@php $money = fn ($n) => '₱' . number_format($n, 2); @endphp

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Inventory Management</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Monitor medicines, vaccines, and supplies</p>
    </div>
    <div class="admin-topbar-icons" style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="{{ route('admin.restocks.create') }}" class="confirm-btn" style="width:auto; padding:8px 18px; margin:0; display:inline-block; text-decoration:none;">Record restock receipt</a>
        <a href="{{ route('admin.restocks') }}" class="pill-btn" style="text-decoration:none;">Restock history</a>

        <a href="{{ route('admin.materials') }}" class="pill-btn" style="text-decoration:none;"> Service materials</a>

        <a href="{{ route('admin.inventory.history') }}" class="pill-btn" style="text-decoration:none;">Activity history</a>
    </div>
</div>

{{-- Low stock banner --}}
@if($lowItems->isNotEmpty())
<div style="background:#FBEAE5; border:1.5px solid var(--danger); border-radius:12px; padding:14px 16px; margin-bottom:16px;">
    <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
        <strong style="color:var(--danger);">⚠ {{ $lowItems->count() }} {{ $lowItems->count() === 1 ? 'item needs' : 'items need' }} restocking</strong>
        <a href="{{ route('admin.alerts') }}" class="pill-btn" style="text-decoration:none;">See alerts</a>
    </div>
    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:10px;">
        @foreach($lowItems->take(8) as $it)
            <a href="{{ route('admin.restocks.create', ['item' => $it->id]) }}" style="text-decoration:none; background:#fff; border:1px solid #E8B9B1; border-radius:999px; padding:5px 12px; font-size:0.8rem; color:#8E2F22;">
                {{ $it->item_name }} · {{ $it->quantity }} left (min {{ $it->reorder_level }}) → Restock
            </a>
        @endforeach
        @if($lowItems->count() > 8)<span style="font-size:0.8rem; color:#8E2F22; align-self:center;">+ {{ $lowItems->count() - 8 }} more</span>@endif
    </div>
</div>
@endif

<div class="stat-row">
    <div class="stat-card"><div class="num">{{ $totalItems }}</div><div class="label">Total Items in Inventory</div></div>
    <div class="stat-card" style="border-color:var(--leaf);"><div class="num" style="color:var(--leaf-dark);">{{ $wellStocked }}</div><div class="label">Well Stocked</div></div>
    <div class="stat-card" style="border-color:#E8B923;"><div class="num" style="color:#B8860B;">{{ $lowStock }}</div><div class="label">Low Stock — Reorder Soon</div></div>
    <div class="stat-card alert"><div class="num">{{ $outOfStock }}</div><div class="label">Out of Stock — Reorder Now</div></div>
</div>

<div class="portal-grid">
    <div class="panel">
        <div class="panel-head">
            <h2>Stock List</h2>
            <div style="display:flex; gap:8px;">
                <input type="search" id="stockSearch" placeholder="Search items..." style="padding:6px 12px; border:1px solid var(--line); border-radius:999px; font-size:0.8rem;">
                <select id="categoryFilter" style="padding:6px 10px; border:1px solid var(--line); border-radius:999px; font-size:0.8rem;">
                    <option value="">All Categories</option>
                    @foreach($categories as $c)
                        <option value="{{ $c }}">{{ $c }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <table class="admin-table" id="stockTable">
            <tr><th>Item</th><th>Category</th><th>Stock</th><th>Min</th><th>Price</th><th>Status</th><th></th></tr>
            @foreach($items as $it)
            <tr data-name="{{ strtolower($it->item_name) }}" data-category="{{ $it->category }}"
                style="{{ in_array($it->status, ['critical','out_of_stock']) ? 'background:#FBEAE5;' : '' }}">
                <td><strong>{{ $it->item_name }}</strong></td>
                <td style="font-size:0.82rem; color:#6b675e;">{{ $it->category }}</td>
                <td style="font-weight:700;">{{ $it->quantity }}</td>
                <td style="color:#8a877c;">{{ $it->reorder_level }}</td>
                <td style="font-size:0.82rem;">{{ $it->unit_price > 0 ? $money($it->unit_price) : '—' }}</td>
                <td><span class="status-pill {{ str_replace('_','-',$it->status) }}">{{ $it->status_label }}</span></td>
                <td>
                    <div class="row-actions">
                    <a href="{{ route('admin.restocks.create', ['item' => $it->id]) }}" class="pill-btn" style="text-decoration:none;">Restock</a>
                    <button type="button" class="pill-btn" style="border:none; cursor:pointer;" onclick="openTakeStock({{ $it->id }}, @js($it->item_name), {{ $it->quantity }})">Take Stock</button>
                    <form method="POST" action="{{ route('admin.inventory.destroy', $it) }}" onsubmit="return confirm('Delete this item?')">
                        @csrf @method('DELETE')
                        <button class="pill-btn" style="border:none; cursor:pointer; color:var(--danger);">Delete</button>
                    </form>
                    </div>
                </td>
            </tr>
            @endforeach
        </table>
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2>Quick add</h2></div>
            <p style="font-size:0.78rem; color:#8a877c; margin:-6px 0 10px;">For a purchase with a receipt, use <strong>Record restock receipt</strong> so the cost and supplier are kept.</p>
            <form method="POST" action="{{ route('admin.inventory.store') }}">
                @csrf
                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Item Name</label>
                <input type="text" name="item_name" id="itemNameField" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 12px;">
                    <div>
                        <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Category</label>
                        <input type="text" name="category" placeholder="Medicine / Vaccine / Supply" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                    </div>
                    <div>
                        <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Qty to Add</label>
                        <input type="number" name="quantity" min="0" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 12px;">
                    <div>
                        <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Min Stock</label>
                        <input type="number" name="reorder_level" min="0" value="10" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                    </div>
                    <div>
                        <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Expiry Date</label>
                        <input type="date" name="expiry_date" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                    </div>
                </div>

                <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Selling price per unit (₱)</label>
                <input type="number" name="unit_price" step="0.01" min="0" placeholder="what the clinic charges" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:14px;">

                <input type="hidden" name="unit" value="pcs">
                <button type="submit" class="confirm-btn">Save to Inventory</button>
            </form>
        </div>

        @if($criticalItems->isNotEmpty())
        <div class="panel" style="background:#FBEAE5; border-color:var(--danger);">
            <div class="panel-head"><h2 style="color:var(--danger);">Critical Reorder Needed</h2></div>
            @foreach($criticalItems as $it)
            <div style="display:flex; justify-content:space-between; align-items:center; background:white; border-radius:8px; padding:10px 12px; margin-bottom:8px;">
                <div>
                    <strong style="font-size:0.85rem;">{{ $it->item_name }}</strong>
                    <div style="font-size:0.76rem; color:#6b675e;">Only {{ $it->quantity }} left · Min: {{ $it->reorder_level }}</div>
                </div>
                <a href="{{ route('admin.restocks.create', ['item' => $it->id]) }}" class="status-pill critical" style="text-decoration:none;">Restock</a>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>

{{-- Take Stock modal --}}
<div id="takeStockModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.4); align-items:center; justify-content:center; z-index:50;">
    <div style="background:white; border-radius:12px; padding:24px; width:340px;">
        <h3 style="margin:0 0 4px;">Take Stock</h3>
        <p id="takeStockItemName" style="font-size:0.85rem; color:#6b675e; margin-bottom:14px;"></p>
        <form method="POST" id="takeStockForm">
            @csrf
            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Quantity to take</label>
            <input type="number" name="quantity" id="takeStockQty" min="1" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Reason / patient (optional)</label>
            <input type="text" name="note" maxlength="255" placeholder="e.g. used for vaccination clinic" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:16px;">

            <div style="display:flex; gap:8px;">
                <button type="button" class="pill-btn" style="flex:1;" onclick="closeTakeStock()">Cancel</button>
                <button type="submit" class="confirm-btn" style="flex:1; margin-top:0;">Confirm</button>
            </div>
        </form>
    </div>
</div>

<script>
function openTakeStock(id, name, currentQty) {
    document.getElementById('takeStockModal').style.display = 'flex';
    document.getElementById('takeStockItemName').textContent = `${name} — ${currentQty} currently in stock`;
    document.getElementById('takeStockQty').max = currentQty;
    document.getElementById('takeStockForm').action = `/admin/inventory/${id}/take`;
}
function closeTakeStock() {
    document.getElementById('takeStockModal').style.display = 'none';
}

document.getElementById('stockSearch').addEventListener('input', filterTable);
document.getElementById('categoryFilter').addEventListener('change', filterTable);

function filterTable() {
    const search = document.getElementById('stockSearch').value.toLowerCase();
    const category = document.getElementById('categoryFilter').value;
    document.querySelectorAll('#stockTable tr[data-name]').forEach(row => {
        const matchesSearch = row.dataset.name.includes(search);
        const matchesCategory = !category || row.dataset.category === category;
        row.style.display = (matchesSearch && matchesCategory) ? '' : 'none';
    });
}
</script>
@endsection