@extends('layouts.admin-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $isPaid = $bill->payment_status === 'paid';
    $typeColors = ['service' => '#2a5d8a', 'procedure' => '#6A4C9C', 'medicine' => '#4a7a1e', 'supply' => '#8A6D3B', 'confinement' => '#b7791f', 'other' => '#6b675e'];
    $statusColors = ['draft' => '#b7791f', 'unpaid' => '#2a5d8a', 'paid' => '#4a7a1e'];
    $backQuery = array_filter(request()->only(['section', 'status', 'month', 'search']), fn ($v) => $v !== null && $v !== '');
@endphp

<style>
    @media print { .portal-sidebar, .no-print { display:none !important; } .portal-main { margin:0 !important; padding:0 !important; } }
    .tot-row { display:flex; justify-content:space-between; padding:5px 0; font-size:0.9rem; }
</style>

<div class="no-print" style="margin-bottom:12px;">
    <a href="{{ route('admin.billing', $backQuery) }}" class="pill-btn" style="text-decoration:none;">← Back to Billing History</a>
</div>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">
            Invoice {{ $bill->bill_no ?: '#' . $bill->id }}
            <span style="background:{{ $statusColors[$bill->payment_status] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:2px 12px; font-size:0.72rem; font-weight:700; vertical-align:middle;">{{ $bill->status_label }}</span>
        </h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">
            @if($bill->pet)<a href="{{ route('admin.records.show', $bill->pet) }}" style="color:var(--leaf-dark);"><strong>{{ $bill->pet->pet_name }}</strong></a>@else — @endif
            · Owner: {{ $bill->client->formal_name ?? ($bill->pet->owner_formal_name ?? '—') }}
            @if($bill->appointment)
                · Visit {{ \Carbon\Carbon::parse($bill->appointment->appointment_date)->format('M d, Y') }}{{ $bill->appointment->vet ? ' · Dr. ' . $bill->appointment->vet->full_name : '' }}
            @else
                · Walk-in (no appointment)
            @endif
        </p>
    </div>
    <div class="admin-topbar-icons no-print">
        <button type="button" class="pill-btn" style="cursor:pointer;" onclick="window.print()">🖨 Print</button>
    </div>
</div>

<div class="portal-grid" style="grid-template-columns:1.6fr 1fr; align-items:start;">
    <div class="panel">
        <div class="panel-head"><h2>Items</h2></div>
        <table class="admin-table">
            <tr><th>Type</th><th>Description</th><th style="width:60px;">Qty</th><th style="width:100px;">Unit price</th><th style="width:100px;">Amount</th></tr>
            @foreach($bill->billingItems as $item)
            <tr>
                <td><span style="background:{{ $typeColors[$item->item_type] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:2px 10px; font-size:0.66rem; font-weight:700; white-space:nowrap;">{{ $item->type_label }}</span></td>
                <td>{{ $item->description }}</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ $money($item->unit_price) }}</td>
                <td style="font-weight:700;">{{ $money($item->amount) }}</td>
            </tr>
            @endforeach
        </table>

        @if($bill->admitted_on && $bill->discharged_on)
            <p style="font-size:0.82rem; color:#6b675e; margin:10px 0 0;">Confinement from {{ $bill->admitted_on->format('M d, Y') }} to {{ $bill->discharged_on->format('M d, Y') }}.</p>
        @endif
        @if($bill->notes)
            <p style="background:#FAF8F2; border-radius:8px; padding:8px 12px; font-size:0.84rem; margin:10px 0 0;"><strong>Notes:</strong> {{ $bill->notes }}</p>
        @endif

        <div style="border-top:1px solid var(--line); margin-top:14px; padding-top:8px;">
            <div class="tot-row"><span>Subtotal</span><strong>{{ $money($bill->subtotal) }}</strong></div>
            @if($bill->discount > 0)<div class="tot-row"><span>Discount</span><strong>− {{ $money($bill->discount) }}</strong></div>@endif
            <div class="tot-row" style="font-size:1.02rem;"><span><strong>Total</strong></span><strong>{{ $money($bill->total_amount) }}</strong></div>
            @if($bill->prepaid_amount > 0)<div class="tot-row" style="color:#2a5d8a;"><span>Paid online when booking</span><strong>− {{ $money($bill->prepaid_amount) }}</strong></div>@endif
            <div class="tot-row" style="border-top:2px solid var(--leaf); font-size:1.1rem; color:var(--leaf-dark);">
                <span><strong>{{ $isPaid ? 'Paid' : 'Balance due' }}</strong></span>
                <strong>{{ $money($isPaid ? max(0, $bill->total_amount - $bill->prepaid_amount) : $bill->balance_due) }}</strong>
            </div>
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2>Handling</h2></div>
            <div style="font-size:0.86rem; line-height:1.8;">
                <div><strong>Created:</strong> {{ $bill->created_at->format('M d, Y g:i A') }}</div>
                <div><strong>Finalized:</strong> {{ $bill->finalized_at ? $bill->finalized_at->format('M d, Y g:i A') : '—' }}{{ $bill->finalizer ? ' by ' . $bill->finalizer->full_name : '' }}</div>
                @if($isPaid)
                    <div><strong>Paid:</strong> {{ $bill->paid_at ? $bill->paid_at->format('M d, Y g:i A') : '—' }}</div>
                    <div><strong>Method:</strong> {{ $bill->payment_method_label ?: '—' }}</div>
                    @if($bill->reference_no)<div><strong>Reference:</strong> {{ $bill->reference_no }}</div>@endif
                    <div><strong>Received by:</strong> {{ $bill->receiver->full_name ?? '—' }}</div>
                    <div><strong>Receipt:</strong> {{ $bill->receipt_no }}</div>
                @endif
            </div>
        </div>
    </div>
</div>

@if($isPaid && $bill->receipt_no)
<div class="panel" style="max-width:720px; background:#fff;">
    <div class="panel-head"><h2>Digital receipt</h2></div>
    @include('receipts._body', ['bill' => $bill])
</div>
@endif
@endsection