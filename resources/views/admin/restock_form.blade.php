@extends('layouts.admin-portal')
@section('content')

@php
    $stockMap = $items->mapWithKeys(fn ($i) => [$i->id => [
        'qty' => (int) $i->quantity, 'unit' => $i->unit ?: 'pcs', 'price' => (float) ($i->unit_price ?? 0),
    ]]);
@endphp

<style>
    .req { color:#c0392b; font-weight:700; }
    .rs-label { font-size:0.82rem; font-weight:600; display:block; margin:10px 0 3px; }
    .rs-input { width:100%; padding:8px 11px; border:1.5px solid var(--line); border-radius:8px; font-family:inherit; font-size:0.88rem; background:#fff; }
    .rs-card { border:1.5px solid var(--line); border-radius:12px; padding:12px 14px 14px; margin-top:12px; background:#fcfbf7; }
    .rs-head { display:flex; justify-content:space-between; align-items:center; }
    .rs-head strong { color:var(--leaf-dark); font-size:0.88rem; }
    .rs-remove { background:none; border:none; color:#b04a3a; cursor:pointer; font-size:0.8rem; font-weight:600; }
    .rs-hint { font-size:0.74rem; color:#8a877c; margin-top:3px; }
</style>

<div style="margin-bottom:12px;">
    <a href="{{ route('admin.restocks') }}" class="pill-btn" style="text-decoration:none;">← Back to Restock History</a>
</div>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Record restock receipt</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Enter what the clinic bought. Saving adds the quantities to the inventory and keeps this receipt as a record.</p>
    </div>
</div>

<form method="POST" action="{{ route('admin.restocks.store') }}" enctype="multipart/form-data" id="restockForm">
    @csrf

    <div class="panel">
        <div class="panel-head"><h2>Receipt details</h2></div>
        <p style="font-size:0.75rem; color:#8a877c; margin:0;"><span class="req">*</span> Required field</p>

        <div style="display:grid; grid-template-columns:1.4fr 1fr 1fr 1fr; gap:0 14px;">
            <div>
                <label class="rs-label">Supplier <span class="req">*</span></label>
                <input type="text" name="supplier" list="supplierList" class="rs-input" required maxlength="150" value="{{ old('supplier') }}" placeholder="Where it was bought">
                <datalist id="supplierList">@foreach($suppliers as $s)<option value="{{ $s }}">@endforeach</datalist>
            </div>
            <div>
                <label class="rs-label">Supplier's receipt no.</label>
                <input type="text" name="receipt_no" class="rs-input" maxlength="60" value="{{ old('receipt_no') }}" placeholder="Invoice / OR number">
            </div>
            <div>
                <label class="rs-label">Date bought <span class="req">*</span></label>
                <input type="date" name="purchased_on" class="rs-input" required max="{{ now()->format('Y-m-d') }}" value="{{ old('purchased_on', now()->format('Y-m-d')) }}">
            </div>
            <div>
                <label class="rs-label">Paid by</label>
                <select name="payment_method" class="rs-input">
                    <option value="">—</option>
                    @foreach(['cash' => 'Cash', 'gcash' => 'GCash', 'bank_transfer' => 'Bank transfer', 'other' => 'Other'] as $v => $l)
                        <option value="{{ $v }}" {{ old('payment_method') === $v ? 'selected' : '' }}>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 14px;">
            <div>
                <label class="rs-label">Photo or PDF of the paper receipt (optional)</label>
                <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.pdf" class="rs-input">
            </div>
            <div>
                <label class="rs-label">Notes (optional)</label>
                <input type="text" name="notes" class="rs-input" maxlength="1000" value="{{ old('notes') }}" placeholder="e.g. delivered by the supplier, partial order">
            </div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Items bought</h2></div>
        <p style="font-size:0.78rem; color:#8a877c; margin:-6px 0 0;">Choose an item from the inventory, or pick <strong>New item</strong> to add one that is not there yet. The cost is what the clinic paid per unit.</p>

        <div id="itemList"></div>
        <button type="button" class="pill-btn" id="addItemBtn" style="margin-top:12px;">Add another item</button>

        <div style="display:flex; justify-content:flex-end; border-top:1px solid var(--line); margin-top:16px; padding-top:10px; font-size:1.05rem;">
            <span style="margin-right:12px;">Receipt total</span><strong id="grandTotal" style="color:var(--leaf-dark);">₱0.00</strong>
        </div>
    </div>

    <datalist id="categoryList">@foreach($categories as $c)<option value="{{ $c }}">@endforeach</datalist>

    <div style="display:flex; gap:10px; margin-top:6px;">
        <button type="submit" class="confirm-btn" style="width:auto; padding:11px 30px; margin:0;">Save restock receipt</button>
        <a href="{{ route('admin.restocks') }}" class="pill-btn" style="display:flex; align-items:center; text-decoration:none;">Cancel</a>
    </div>
</form>

<script>
const stock = @json($stockMap);
const itemOptions = @json($items->map(fn ($i) => ['id' => $i->id, 'name' => $i->item_name])->values());
const oldItems = @json(array_values(old('items', [])));
const preselected = @json($preselected);
const itemList = document.getElementById('itemList');
const addItemBtn = document.getElementById('addItemBtn');
const MAX_ITEMS = 40;
let idx = 0;

function esc(s) {
    const d = document.createElement('div');
    d.textContent = s == null ? '' : String(s);
    return d.innerHTML.replace(/"/g, '&quot;');
}
function money(n) {
    return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function addItem(v = {}) {
    const i = idx++;
    const card = document.createElement('div');
    card.className = 'rs-card';

    const options = itemOptions.map(o => `<option value="${o.id}" ${String(v.inventory_id) === String(o.id) ? 'selected' : ''}>${esc(o.name)}</option>`).join('');
    const isNew = !v.inventory_id && v.new_name;

    card.innerHTML = `
        <div class="rs-head"><strong class="rs-title"></strong><button type="button" class="rs-remove">Remove</button></div>

        <div style="display:grid; grid-template-columns:2fr 0.8fr 1fr 1fr; gap:0 12px;">
            <div>
                <label class="rs-label">Item</label>
                <select name="items[${i}][inventory_id]" class="rs-input it-select">
                    <option value="">${isNew ? 'New item' : '— Choose an item —'}</option>
                    <option value="" class="it-new" ${isNew ? 'selected' : ''}>New item…</option>
                    ${options}
                </select>
                <div class="rs-hint it-hint"></div>
            </div>
            <div>
                <label class="rs-label">Quantity <span class="req">*</span></label>
                <input type="number" min="1" name="items[${i}][quantity]" class="rs-input it-qty" value="${esc(v.quantity)}">
            </div>
            <div>
                <label class="rs-label">Cost per unit (₱) <span class="req">*</span></label>
                <input type="number" step="0.01" min="0" name="items[${i}][unit_cost]" class="rs-input it-cost" value="${esc(v.unit_cost)}">
            </div>
            <div>
                <label class="rs-label">Line total</label>
                <div class="it-total" style="padding:8px 0; font-weight:700;">₱0.00</div>
            </div>
        </div>

        <div class="it-newbox" style="display:none; background:#F3ECE1; border-radius:10px; padding:4px 12px 12px; margin-top:8px;">
            <div style="display:grid; grid-template-columns:2fr 1.2fr 0.8fr 0.8fr; gap:0 12px;">
                <div><label class="rs-label">New item name <span class="req">*</span></label><input type="text" name="items[${i}][new_name]" maxlength="150" class="rs-input it-newname" value="${esc(v.new_name)}"></div>
                <div><label class="rs-label">Category</label><input type="text" name="items[${i}][category]" list="categoryList" maxlength="60" class="rs-input" value="${esc(v.category)}" placeholder="Medicine / Vaccine / Supply"></div>
                <div><label class="rs-label">Unit</label><input type="text" name="items[${i}][unit]" maxlength="20" class="rs-input" value="${esc(v.unit)}" placeholder="pcs, box, vial"></div>
                <div><label class="rs-label">Min stock</label><input type="number" min="0" name="items[${i}][reorder_level]" class="rs-input" value="${esc(v.reorder_level || 10)}"></div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0 12px;">
            <div><label class="rs-label">Selling price per unit (₱)</label><input type="number" step="0.01" min="0" name="items[${i}][selling_price]" class="rs-input it-sell" value="${esc(v.selling_price)}" placeholder="optional"><div class="rs-hint it-sellhint"></div></div>
            <div><label class="rs-label">Expiry date</label><input type="date" name="items[${i}][expiry_date]" class="rs-input" value="${esc(v.expiry_date)}"></div>
            <div><label class="rs-label">Batch / lot no.</label><input type="text" name="items[${i}][batch_no]" maxlength="60" class="rs-input" value="${esc(v.batch_no)}"></div>
        </div>
    `;

    const select = card.querySelector('.it-select');
    const hint = card.querySelector('.it-hint');
    const sellHint = card.querySelector('.it-sellhint');
    const newBox = card.querySelector('.it-newbox');
    const qty = card.querySelector('.it-qty');
    const cost = card.querySelector('.it-cost');
    const total = card.querySelector('.it-total');

    // "New item" is the blank choice with the new-item fields shown.
    let creatingNew = !!isNew;

    function refresh() {
        const chosen = select.value;
        const item = chosen ? stock[chosen] : null;
        newBox.style.display = creatingNew && !chosen ? '' : 'none';
        hint.textContent = item ? 'In stock now: ' + item.qty + ' ' + item.unit : '';
        sellHint.textContent = item && item.price > 0 ? 'Currently ' + money(item.price) + ' (leave empty to keep)' : '';
        const line = (parseFloat(qty.value) || 0) * (parseFloat(cost.value) || 0);
        total.textContent = money(line);
        updateGrand();
    }

    select.addEventListener('change', () => {
        creatingNew = select.selectedOptions[0] && select.selectedOptions[0].classList.contains('it-new');
        if (select.value) { creatingNew = false; }
        refresh();
    });
    [qty, cost].forEach(el => el.addEventListener('input', refresh));

    card.querySelector('.rs-remove').addEventListener('click', () => { card.remove(); renumber(); updateGrand(); });

    itemList.appendChild(card);
    renumber();
    refresh();
}

function renumber() {
    const cards = itemList.querySelectorAll('.rs-card');
    cards.forEach((c, n) => { c.querySelector('.rs-title').textContent = 'Item ' + (n + 1); });
    addItemBtn.style.display = cards.length >= MAX_ITEMS ? 'none' : 'inline-block';
}

function updateGrand() {
    let sum = 0;
    itemList.querySelectorAll('.rs-card').forEach(c => {
        sum += (parseFloat(c.querySelector('.it-qty').value) || 0) * (parseFloat(c.querySelector('.it-cost').value) || 0);
    });
    document.getElementById('grandTotal').textContent = money(sum);
}

addItemBtn.addEventListener('click', () => addItem());

if (oldItems.length) {
    oldItems.forEach(r => addItem(r));
} else if (preselected) {
    addItem({ inventory_id: preselected });
} else {
    addItem();
}
</script>
@endsection