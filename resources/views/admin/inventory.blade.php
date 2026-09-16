@extends('layouts.admin-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Inventory Management</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Monitor medicines, vaccines, and supplies</p>
    </div>
    <div class="admin-topbar-icons">
        @if($lowStock + $outOfStock > 0)
            <span class="status-pill critical">{{ $lowStock + $outOfStock }} Low Stock Alert</span>
        @endif
    </div>
</div>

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
            <tr><th>Item</th><th>Category</th><th>Stock</th><th>Min</th><th>Status</th><th></th></tr>
            @foreach($items as $it)
            <tr data-name="{{ strtolower($it->item_name) }}" data-category="{{ $it->category }}"
                style="{{ in_array($it->status, ['critical','out_of_stock']) ? 'background:#FBEAE5;' : '' }}">
                <td><strong>{{ $it->item_name }}</strong></td>
                <td style="font-size:0.82rem; color:#6b675e;">{{ $it->category }}</td>
                <td style="font-weight:700;">{{ $it->quantity }}</td>
                <td style="color:#8a877c;">{{ $it->reorder_level }}</td>
                <td><span class="status-pill {{ str_replace('_','-',$it->status) }}">{{ $it->status_label }}</span></td>
                <td style="display:flex; gap:6px;">
                    <button type="button" class="pill-btn" style="border:none; cursor:pointer;" onclick="openTakeStock({{ $it->id }}, '{{ $it->item_name }}', {{ $it->quantity }})">Take Stock</button>
                    <form method="POST" action="{{ route('admin.inventory.destroy', $it) }}" onsubmit="return confirm('Delete this item?')">
                        @csrf @method('DELETE')
                        <button class="pill-btn" style="border:none; cursor:pointer; color:var(--danger);">Delete</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </table>
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2>Add / Restock</h2></div>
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
                        <input type="date" name="expiry_date" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:14px;">
                    </div>
                </div>

                <input type="hidden" name="unit" value="pcs">
                <button type="submit" class="confirm-btn">Save to Inventory</button>
            </form>
        </div>

        @if($criticalItems->isNotEmpty())
        <div class="panel" style="background:#FBEAE5; border-color:var(--danger);">
            <div class="panel-head"><h2 style="color:var(--danger);">⚠ Critical Reorder Needed</h2></div>
            @foreach($criticalItems as $it)
            <div style="display:flex; justify-content:space-between; align-items:center; background:white; border-radius:8px; padding:10px 12px; margin-bottom:8px;">
                <div>
                    <strong style="font-size:0.85rem;">{{ $it->item_name }}</strong>
                    <div style="font-size:0.76rem; color:#6b675e;">Only {{ $it->quantity }} left · Min: {{ $it->reorder_level }}</div>
                </div>
                <button type="button" class="status-pill critical" style="border:none; cursor:pointer;" onclick="prefillReorder('{{ $it->item_name }}')">Reorder</button>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>

{{-- Take Stock modal --}}
<div id="takeStockModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.4); align-items:center; justify-content:center; z-index:50;">
    <div style="background:white; border-radius:12px; padding:24px; width:320px;">
        <h3 style="margin:0 0 4px;">Take Stock</h3>
        <p id="takeStockItemName" style="font-size:0.85rem; color:#6b675e; margin-bottom:14px;"></p>
        <form method="POST" id="takeStockForm">
            @csrf
            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Quantity to take</label>
            <input type="number" name="quantity" id="takeStockQty" min="1" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:16px;">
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
</script>

<script>
function prefillReorder(name) {
    document.getElementById('itemNameField').value = name;
    document.getElementById('itemNameField').scrollIntoView({ behavior: 'smooth', block: 'center' });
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
