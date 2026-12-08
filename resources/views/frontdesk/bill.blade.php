@extends('layouts.frontdesk-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $isDraft = $bill->payment_status === 'draft';
    $isUnpaid = $bill->payment_status === 'unpaid';
    $isPaid = $bill->payment_status === 'paid';
    $typeColors = ['service' => '#2a5d8a', 'procedure' => '#6A4C9C', 'medicine' => '#4a7a1e', 'supply' => '#8A6D3B', 'confinement' => '#b7791f', 'other' => '#6b675e'];
    $statusColors = ['draft' => '#b7791f', 'unpaid' => '#2a5d8a', 'paid' => '#4a7a1e'];
    $backTab = $isDraft ? 'draft' : ($isPaid ? 'paid' : 'unpaid');
    $confinementLine = $bill->billingItems->firstWhere('item_type', 'confinement');
@endphp

<style>
    .bl-input { width:100%; padding:6px 8px; border:1.5px solid var(--line); border-radius:7px; font-size:0.82rem; font-family:inherit; background:#fff; }
    .bl-input[readonly] { background:#F3F1EA; color:#6b675e; }
    .bl-label { font-size:0.8rem; font-weight:600; display:block; margin:10px 0 3px; }
    .type-pill { color:#fff; border-radius:999px; padding:2px 10px; font-size:0.68rem; font-weight:700; white-space:nowrap; }
    .tot-row { display:flex; justify-content:space-between; padding:5px 0; font-size:0.9rem; }
    @media print { .portal-sidebar, .no-print, .portal-alert-success, .portal-alert-error, #sbToggle, #sbBackdrop { display:none !important; } .portal-main { margin:0 !important; padding:0 !important; } }
</style>

<div class="no-print" style="margin-bottom:12px;">
    <a href="{{ route('frontdesk.billing', ['tab' => $backTab]) }}" class="pill-btn" style="text-decoration:none;">← Back to Billing</a>
</div>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">
            Invoice {{ $bill->bill_no ?: '#' . $bill->id }}
            <span class="type-pill" style="background:{{ $statusColors[$bill->payment_status] ?? '#6b675e' }}; vertical-align:middle; font-size:0.75rem;">{{ $bill->status_label }}</span>
        </h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">
            <strong>{{ $bill->pet->pet_name ?? '—' }}</strong> · {{ $bill->pet->species ?? '' }} · Owner: {{ $bill->client->formal_name ?? ($bill->pet->owner_formal_name ?? '—') }}
            @if($bill->appointment)
                · Appointment {{ \Carbon\Carbon::parse($bill->appointment->appointment_date)->format('M d, Y') }}
                @if($bill->appointment->vet) · Dr. {{ $bill->appointment->vet->full_name }}@endif
            @else
                · Walk-in (no appointment)
            @endif
        </p>
    </div>
    <div class="admin-topbar-icons no-print">
        <button type="button" class="pill-btn" style="cursor:pointer;" onclick="window.print()">Print</button>
    </div>
</div>

<div class="portal-grid" style="grid-template-columns:1.6fr 1fr; align-items:start;">
    <div>
        {{-- ================= Items ================= --}}
        <div class="panel">
            <div class="panel-head">
                <h2>Items</h2>
                @if($isDraft)
                <form method="POST" action="{{ route('frontdesk.bill.refresh', $bill) }}" class="no-print">
                    @csrf
                    <button class="pill-btn" style="border:none; cursor:pointer;" title="Add services, supplies and online payments from the visit that are not on the invoice yet">↻ Pull latest from the visit</button>
                </form>
                @endif
            </div>

            <table class="admin-table">
                <tr>
                    <th>Type</th><th>Description</th><th style="width:70px;">Qty</th><th style="width:110px;">Unit price</th><th style="width:100px;">Total</th>@if($isDraft)<th class="no-print"></th>@endif
                </tr>
                @forelse($bill->billingItems as $item)
                @php $locked = $item->stock_deducted; @endphp
                <tr>
                    <td>
                        <span class="type-pill" style="background:{{ $typeColors[$item->item_type] ?? '#6b675e' }};">{{ $item->type_label }}</span>
                        @if($item->source === 'stock')<div style="font-size:0.66rem; color:#8a877c;">used on the patient</div>@endif
                        @if($item->source === 'appointment')<div style="font-size:0.66rem; color:#8a877c;">from the appointment</div>@endif
                    </td>
                    @if($isDraft)
                        <td><input form="upd-{{ $item->id }}" name="description" class="bl-input" value="{{ $item->description }}" maxlength="200" required {{ $locked ? 'readonly' : '' }}></td>
                        <td><input form="upd-{{ $item->id }}" name="quantity" type="number" min="1" class="bl-input" value="{{ $item->quantity }}" required {{ $locked ? 'readonly' : '' }}></td>
                        <td><input form="upd-{{ $item->id }}" name="unit_price" type="number" step="0.01" min="0" class="bl-input" value="{{ $item->unit_price }}" required></td>
                        <td style="font-weight:700;">{{ $money($item->amount) }}</td>
                        <td class="no-print" style="white-space:nowrap;">
                            <button form="upd-{{ $item->id }}" class="pill-btn" style="border:none; cursor:pointer;">Save</button>
                            <button form="rm-{{ $item->id }}" class="pill-btn" style="border:none; cursor:pointer; color:var(--danger);" onclick="return confirm('Remove this line from the invoice?');">✕</button>
                        </td>
                    @else
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ $money($item->unit_price) }}</td>
                        <td style="font-weight:700;">{{ $money($item->amount) }}</td>
                    @endif
                </tr>
                @empty
                <tr><td colspan="{{ $isDraft ? 6 : 5 }}" style="color:#8a877c;">No items yet. Add them below.</td></tr>
                @endforelse
            </table>

            @if($isDraft)
                {{-- One small form per line (the row inputs point at them with the form attribute) --}}
                @foreach($bill->billingItems as $item)
                    <form id="upd-{{ $item->id }}" method="POST" action="{{ route('frontdesk.bill.items.update', [$bill, $item]) }}">@csrf</form>
                    <form id="rm-{{ $item->id }}" method="POST" action="{{ route('frontdesk.bill.items.remove', [$bill, $item]) }}">@csrf</form>
                @endforeach
            @endif

            @if($bill->notes && !$isDraft)
                <p style="background:#FAF8F2; border-radius:8px; padding:8px 12px; font-size:0.84rem; margin:12px 0 0;"><strong>Notes:</strong> {{ $bill->notes }}</p>
            @endif
        </div>

        @if($isDraft)
        {{-- ================= Add from the inventory ================= --}}
        <div class="panel no-print">
            <div class="panel-head"><h2>Add medicine or supplies from the inventory</h2></div>
            <p style="font-size:0.78rem; color:#8a877c; margin:-6px 0 6px;">These are taken from stock when you finalize the invoice. Items a vet already took for this patient are added automatically.</p>
            <form method="POST" action="{{ route('frontdesk.bill.items.store', $bill) }}">
                @csrf
                <input type="hidden" name="mode" value="inventory">
                <div style="display:grid; grid-template-columns:2fr 0.7fr 1fr auto; gap:10px; align-items:end;">
                    <div>
                        <label class="bl-label" style="margin-top:0;">Item</label>
                        <select name="inventory_id" id="invSelect" class="bl-input" required>
                            <option value="">— Choose an item —</option>
                            @foreach($inventory as $i)
                                <option value="{{ $i->id }}" data-price="{{ $i->unit_price }}" data-qty="{{ $i->quantity }}" data-unit="{{ $i->unit }}" {{ $i->quantity < 1 ? 'disabled' : '' }}>
                                    {{ $i->item_name }} ({{ $i->quantity }} {{ $i->unit }}){{ $i->quantity < 1 ? ' – out of stock' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="bl-label" style="margin-top:0;">Qty</label>
                        <input type="number" name="quantity" id="invQty" min="1" value="1" class="bl-input" required>
                    </div>
                    <div>
                        <label class="bl-label" style="margin-top:0;">Unit price (₱)</label>
                        <input type="number" name="unit_price" id="invPrice" step="0.01" min="0" class="bl-input" placeholder="from inventory">
                    </div>
                    <button class="confirm-btn" style="width:auto; padding:8px 18px; margin:0;">Add</button>
                </div>
                <div id="invHint" style="font-size:0.74rem; color:#8a877c; margin-top:4px;"></div>
            </form>
        </div>

        {{-- ================= Other charges ================= --}}
        <div class="panel no-print">
            <div class="panel-head"><h2>Add another charge</h2></div>
            <p style="font-size:0.78rem; color:#8a877c; margin:-6px 0 6px;">For surgery, lab work, a service or anything else that isn't in the list above.</p>
            <form method="POST" action="{{ route('frontdesk.bill.items.store', $bill) }}">
                @csrf
                <input type="hidden" name="mode" value="manual">
                <div style="display:grid; grid-template-columns:1fr 2fr 0.7fr 1fr auto; gap:10px; align-items:end;">
                    <div>
                        <label class="bl-label" style="margin-top:0;">Type</label>
                        <select name="item_type" class="bl-input" required>
                            @foreach(\App\Models\BillingItem::TYPES as $key => $label)
                                @continue($key === 'confinement')
                                <option value="{{ $key }}" {{ $key === 'procedure' ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="bl-label" style="margin-top:0;">Description</label>
                        <input type="text" name="description" maxlength="200" class="bl-input" placeholder="e.g. Spay surgery, blood test" required>
                    </div>
                    <div>
                        <label class="bl-label" style="margin-top:0;">Qty</label>
                        <input type="number" name="quantity" min="1" value="1" class="bl-input" required>
                    </div>
                    <div>
                        <label class="bl-label" style="margin-top:0;">Unit price (₱)</label>
                        <input type="number" name="unit_price" step="0.01" min="0" class="bl-input" required>
                    </div>
                    <button class="confirm-btn" style="width:auto; padding:8px 18px; margin:0;">Add</button>
                </div>
            </form>
        </div>

        {{-- ================= Confinement ================= --}}
        <div class="panel no-print">
            <div class="panel-head"><h2>Confinement (days stayed in the clinic)</h2></div>
            <form method="POST" action="{{ route('frontdesk.bill.confinement', $bill) }}">
                @csrf
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr auto; gap:10px; align-items:end;">
                    <div>
                        <label class="bl-label" style="margin-top:0;">Admitted on</label>
                        <input type="date" name="admitted_on" id="admDate" class="bl-input" value="{{ $bill->admitted_on?->format('Y-m-d') }}" required>
                    </div>
                    <div>
                        <label class="bl-label" style="margin-top:0;">Discharged on</label>
                        <input type="date" name="discharged_on" id="disDate" class="bl-input" value="{{ $bill->discharged_on?->format('Y-m-d') }}" required>
                    </div>
                    <div>
                        <label class="bl-label" style="margin-top:0;">Cost per day (₱)</label>
                        <input type="number" name="rate" id="stayRate" step="0.01" min="0" class="bl-input" value="{{ $confinementLine ? $confinementLine->unit_price : $confinementRate }}" required>
                    </div>
                    <button class="confirm-btn" style="width:auto; padding:8px 18px; margin:0;">{{ $confinementLine ? 'Update' : 'Add' }}</button>
                </div>
                <div id="stayPreview" style="font-size:0.84rem; font-weight:700; color:var(--leaf-dark); margin-top:8px;"></div>
            </form>
            @if($confinementLine)
                <form method="POST" action="{{ route('frontdesk.bill.confinement', $bill) }}" style="margin-top:6px;">
                    @csrf
                    <input type="hidden" name="clear" value="1">
                    <button class="pill-btn" style="border:none; cursor:pointer; color:var(--danger);">Remove confinement from the invoice</button>
                </form>
            @endif
        </div>
        @endif
    </div>

    <div>
        {{-- ================= Totals ================= --}}
        <div class="panel">
            <div class="panel-head"><h2>Totals</h2></div>
            <div class="tot-row"><span>Subtotal</span><strong>{{ $money($bill->subtotal) }}</strong></div>
            <div class="tot-row"><span>Discount</span><strong>− {{ $money($bill->discount) }}</strong></div>
            <div class="tot-row" style="border-top:1px solid var(--line); font-size:1.02rem;"><span><strong>Total</strong></span><strong>{{ $money($bill->total_amount) }}</strong></div>
            @if($bill->prepaid_amount > 0)
                <div class="tot-row" style="color:#2a5d8a;"><span>Already paid online</span><strong>− {{ $money($bill->prepaid_amount) }}</strong></div>
            @endif
            <div class="tot-row" style="border-top:2px solid var(--leaf); font-size:1.15rem; color:var(--leaf-dark);">
                <span><strong>{{ $isPaid ? 'Paid' : 'Balance due' }}</strong></span>
                <strong>{{ $money($isPaid ? max(0, $bill->total_amount - $bill->prepaid_amount) : $bill->balance_due) }}</strong>
            </div>
            @if($bill->prepaid_amount > $bill->total_amount)
                <div style="background:#FFF8E5; border-radius:8px; padding:8px 10px; font-size:0.78rem; color:#8A6D3B; margin-top:8px;">
                    The pet owner paid {{ $money($bill->prepaid_amount - $bill->total_amount) }} more than this invoice. Please return or credit the difference at the desk.
                </div>
            @endif
        </div>

        @if($isDraft)
        {{-- ================= Discount, notes, finalize ================= --}}
        <div class="panel no-print">
            <div class="panel-head"><h2>Discount &amp; notes</h2></div>
            <form method="POST" action="{{ route('frontdesk.bill.details', $bill) }}">
                @csrf
                <label class="bl-label" style="margin-top:0;">Discount (₱)</label>
                <input type="number" name="discount" step="0.01" min="0" class="bl-input" value="{{ $bill->discount }}">
                <label class="bl-label">Notes (shown on the invoice)</label>
                <textarea name="notes" rows="3" maxlength="1000" class="bl-input" placeholder="e.g. Senior citizen discount, payment arrangement...">{{ $bill->notes }}</textarea>
                <button class="pill-btn" style="margin-top:10px; border:none; cursor:pointer;">Save</button>
            </form>
        </div>

        <div class="panel no-print" style="border-color:var(--leaf);">
            <div class="panel-head"><h2>Finalize</h2></div>
            <p style="font-size:0.82rem; color:#6b675e; margin:0 0 10px;">Check every line first. Finalizing locks the amounts, takes the added supplies from the inventory, and shows the invoice to the pet owner.</p>
            <form method="POST" action="{{ route('frontdesk.bill.finalize', $bill) }}" onsubmit="return confirm('Finalize this invoice? The amounts will be locked.');">
                @csrf
                <button class="confirm-btn"> Finalize invoice</button>
            </form>
            <form method="POST" action="{{ route('frontdesk.bill.delete', $bill) }}" onsubmit="return confirm('Delete this draft invoice?');" style="margin-top:8px;">
                @csrf
                <button class="pill-btn" style="border:none; cursor:pointer; color:var(--danger);">Delete draft</button>
            </form>
        </div>
        @endif

        @if($isUnpaid)
        {{-- ================= Take payment ================= --}}
        <div class="panel no-print" style="border-color:var(--leaf);">
            <div class="panel-head"><h2>Take payment</h2></div>

            @if($onlinePayment && $onlinePayment->status === 'submitted')
                <div style="background:#EAF1F8; border-radius:8px; padding:10px 12px; font-size:0.82rem; color:#2a5d8a; margin-bottom:10px;">
                    The pet owner sent a GCash payment (reference <strong>{{ $onlinePayment->reference_no }}</strong>) for this invoice. Check it in your GCash account and verify it below, or under Payments.
                </div>
            @endif

            <form method="POST" action="{{ route('frontdesk.bill.pay', $bill) }}" id="payForm">
                @csrf
                <div style="display:flex; gap:18px; font-size:0.9rem; margin-bottom:8px;">
                    <label style="display:flex; align-items:center; gap:6px;"><input type="radio" name="method" value="cash" checked> Cash</label>
                    <label style="display:flex; align-items:center; gap:6px;"><input type="radio" name="method" value="gcash" {{ $onlinePayment && $onlinePayment->status === 'submitted' ? 'checked' : '' }}> GCash</label>
                </div>

                <div id="cashBox">
                    <label class="bl-label" style="margin-top:0;">Cash received (₱)</label>
                    <input type="number" name="cash_received" id="cashReceived" step="0.01" min="0" class="bl-input" placeholder="{{ number_format($bill->balance_due, 2, '.', '') }}">
                    <div id="changeNote" style="font-size:0.86rem; font-weight:700; margin-top:4px;"></div>
                </div>

                <div id="gcashBox" style="display:none;">
                    <label class="bl-label" style="margin-top:0;">GCash reference number</label>
                    <input type="text" name="reference_no" id="gcashRef" inputmode="numeric" class="bl-input" value="{{ $onlinePayment?->reference_no }}" placeholder="e.g. 1234 567 890123">
                    <div style="font-size:0.74rem; color:#8a877c; margin-top:3px;">Check the reference and amount in the clinic's GCash account first.</div>
                </div>

                <button class="confirm-btn" style="margin-top:12px;">Record payment of {{ $money($bill->balance_due) }}</button>
            </form>

            <form method="POST" action="{{ route('frontdesk.bill.reopen', $bill) }}" style="margin-top:8px;" onsubmit="return confirm('Open this invoice for editing again?');">
                @csrf
                <button class="pill-btn" style="border:none; cursor:pointer;">Edit invoice again</button>
            </form>
        </div>
        @endif

        @if($isPaid)
        <div class="panel" style="border-color:var(--leaf); background:#F6FAEF;">
            <div class="panel-head"><h2>Paid</h2></div>
            <div style="font-size:0.88rem; line-height:1.7;">
                <div><strong>Receipt:</strong> {{ $bill->receipt_no }}</div>
                <div><strong>Paid on:</strong> {{ $bill->paid_at ? $bill->paid_at->format('M d, Y g:i A') : '—' }}</div>
                <div><strong>Method:</strong> {{ $bill->payment_method_label ?: '—' }}</div>
                @if($bill->reference_no)<div><strong>Reference:</strong> {{ $bill->reference_no }}</div>@endif
                @if($bill->receiver)<div><strong>Received by:</strong> {{ $bill->receiver->full_name }}</div>@endif
            </div>
            @if(\Illuminate\Support\Facades\Route::has('frontdesk.receipts.show'))
                <a href="{{ route('frontdesk.receipts.show', $bill) }}" class="confirm-btn no-print" style="margin-top:12px; display:block; text-align:center; text-decoration:none;">View digital receipt</a>
            @endif
        </div>
        @endif
    </div>
</div>

<script>
const money = n => '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

// ---- Add from the inventory: fill the price and show the stock ----
const invSelect = document.getElementById('invSelect');
if (invSelect) {
    const invQty = document.getElementById('invQty');
    const invPrice = document.getElementById('invPrice');
    const invHint = document.getElementById('invHint');

    invSelect.addEventListener('change', () => {
        const opt = invSelect.selectedOptions[0];
        if (!opt || !opt.value) { invHint.textContent = ''; invPrice.value = ''; return; }
        invPrice.value = parseFloat(opt.dataset.price) > 0 ? opt.dataset.price : '';
        invQty.max = opt.dataset.qty;
        invHint.textContent = opt.dataset.qty + ' ' + opt.dataset.unit + ' in stock'
            + (parseFloat(opt.dataset.price) > 0 ? '' : '. No selling price is set for this item, so type the price.');
    });
}

// ---- Confinement preview: days x rate ----
const admDate = document.getElementById('admDate');
if (admDate) {
    const disDate = document.getElementById('disDate');
    const stayRate = document.getElementById('stayRate');
    const preview = document.getElementById('stayPreview');

    function updateStay() {
        if (!admDate.value || !disDate.value) { preview.textContent = ''; return; }
        const days = Math.max(1, Math.round((new Date(disDate.value) - new Date(admDate.value)) / 86400000));
        const rate = parseFloat(stayRate.value) || 0;
        preview.textContent = days + (days === 1 ? ' day' : ' days') + ' × ' + money(rate) + ' = ' + money(days * rate);
    }
    [admDate, disDate, stayRate].forEach(el => el.addEventListener('input', updateStay));
    updateStay();
}

// ---- Payment form: cash change, or the GCash reference ----
const payForm = document.getElementById('payForm');
if (payForm) {
    const due = {{ $bill->balance_due }};
    const cashBox = document.getElementById('cashBox');
    const gcashBox = document.getElementById('gcashBox');
    const cashReceived = document.getElementById('cashReceived');
    const changeNote = document.getElementById('changeNote');

    function refreshPay() {
        const gcash = payForm.querySelector('input[name="method"]:checked').value === 'gcash';
        cashBox.style.display = gcash ? 'none' : '';
        gcashBox.style.display = gcash ? '' : 'none';
        document.getElementById('gcashRef').required = gcash;
    }
    payForm.querySelectorAll('input[name="method"]').forEach(r => r.addEventListener('change', refreshPay));

    cashReceived.addEventListener('input', () => {
        const received = parseFloat(cashReceived.value);
        if (isNaN(received)) { changeNote.textContent = ''; return; }
        if (received < due) {
            changeNote.style.color = '#b04a3a';
            changeNote.textContent = 'Short by ' + money(due - received);
        } else {
            changeNote.style.color = '#4a7a1e';
            changeNote.textContent = 'Change: ' + money(received - due);
        }
    });
    refreshPay();
}
</script>
@endsection