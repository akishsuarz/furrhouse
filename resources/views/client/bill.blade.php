@extends('layouts.client-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $isPaid = $bill->payment_status === 'paid';
    $hasQr = file_exists(public_path('images/gcash-qr.png'));
    $typeColors = ['service' => '#2a5d8a', 'procedure' => '#6A4C9C', 'medicine' => '#4a7a1e', 'supply' => '#8A6D3B', 'confinement' => '#b7791f', 'other' => '#6b675e'];
    $payStatus = $payment->status ?? null;
@endphp

<div style="margin-bottom:12px;">
    <a href="{{ route('client.payments') }}" class="pill-btn" style="text-decoration:none;">← Back to Payments &amp; Receipts</a>
</div>

<div class="portal-greeting">
    <h1>Invoice {{ $bill->bill_no }}</h1>
    <p>{{ $bill->pet->pet_name ?? '' }}{{ $bill->appointment ? ' · visit on ' . \Carbon\Carbon::parse($bill->appointment->appointment_date)->format('M d, Y') : '' }}</p>
</div>

<div class="portal-grid" style="grid-template-columns:1.5fr 1fr; align-items:start;">
    <div class="panel">
        <div class="panel-head"><h2>What this invoice includes</h2></div>

        <table class="admin-table">
            <tr><th>Item</th><th style="width:60px;">Qty</th><th style="width:100px;">Price</th><th style="width:100px;">Amount</th></tr>
            @foreach($bill->billingItems as $item)
            <tr>
                <td>
                    {{ $item->description }}
                    <div><span style="background:{{ $typeColors[$item->item_type] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:1px 9px; font-size:0.64rem; font-weight:700;">{{ $item->type_label }}</span></div>
                </td>
                <td>{{ $item->quantity }}</td>
                <td>{{ $money($item->unit_price) }}</td>
                <td style="font-weight:700;">{{ $money($item->amount) }}</td>
            </tr>
            @endforeach
        </table>

        @if($bill->admitted_on && $bill->discharged_on)
            <p style="font-size:0.82rem; color:#6b675e; margin:10px 0 0;">Stayed in the clinic from {{ $bill->admitted_on->format('M d, Y') }} to {{ $bill->discharged_on->format('M d, Y') }}.</p>
        @endif
        @if($bill->notes)
            <p style="background:#FAF8F2; border-radius:8px; padding:8px 12px; font-size:0.84rem; margin:10px 0 0;"><strong>Note from the clinic:</strong> {{ $bill->notes }}</p>
        @endif

        <div style="border-top:1px solid var(--line); margin-top:14px; padding-top:8px; font-size:0.92rem;">
            <div style="display:flex; justify-content:space-between; padding:3px 0;"><span>Subtotal</span><strong>{{ $money($bill->subtotal) }}</strong></div>
            @if($bill->discount > 0)<div style="display:flex; justify-content:space-between; padding:3px 0;"><span>Discount</span><strong>− {{ $money($bill->discount) }}</strong></div>@endif
            <div style="display:flex; justify-content:space-between; padding:3px 0; font-size:1.02rem;"><span><strong>Total</strong></span><strong>{{ $money($bill->total_amount) }}</strong></div>
            @if($bill->prepaid_amount > 0)<div style="display:flex; justify-content:space-between; padding:3px 0; color:#2a5d8a;"><span>Already paid online when booking</span><strong>− {{ $money($bill->prepaid_amount) }}</strong></div>@endif
            <div style="display:flex; justify-content:space-between; padding:6px 0 0; margin-top:4px; border-top:2px solid var(--leaf); font-size:1.1rem; color:var(--leaf-dark);">
                <span><strong>{{ $isPaid ? 'Paid' : 'To pay' }}</strong></span>
                <strong>{{ $money($isPaid ? max(0, $bill->total_amount - $bill->prepaid_amount) : $bill->balance_due) }}</strong>
            </div>
        </div>
    </div>

    <div>
        @if($isPaid)
            <div class="panel" style="border-color:var(--leaf); background:#F6FAEF;">
                <div class="panel-head"><h2>Paid</h2></div>
                <div style="font-size:0.88rem; line-height:1.7;">
                    <div><strong>Receipt:</strong> {{ $bill->receipt_no }}</div>
                    <div><strong>Paid on:</strong> {{ $bill->paid_at ? $bill->paid_at->format('M d, Y g:i A') : '—' }}</div>
                    <div><strong>Method:</strong> {{ $bill->payment_method_label ?: '—' }}</div>
                    @if($bill->reference_no)<div><strong>Reference:</strong> {{ $bill->reference_no }}</div>@endif
                </div>
                <a href="{{ route('client.receipts.show', $bill) }}" class="confirm-btn" style="margin-top:12px; display:block; text-align:center; text-decoration:none;">View digital receipt</a>
                <a href="{{ route('client.receipts.pdf', $bill) }}" class="pill-btn" style="margin-top:8px; display:block; text-align:center; text-decoration:none;">Download PDF</a>
            </div>

        @elseif($payStatus === 'submitted')
            <div class="panel">
                <div class="panel-head"><h2>Waiting for verification</h2></div>
                <div style="background:#EAF1F8; border-radius:10px; padding:12px 14px; font-size:0.88rem; color:#2a5d8a;">
                    We received your GCash reference number <strong>{{ $payment->reference_no }}</strong>. The front desk is checking your payment. We'll send your receipt right after.
                </div>
            </div>

        @else
            <div class="panel">
                <div class="panel-head"><h2>Pay online</h2></div>

                @if($payStatus === 'rejected')
                    <div style="background:#FBEAE7; color:#8E2F22; border:1px solid #E8B9B1; border-radius:10px; padding:12px 14px; font-size:0.85rem; margin-bottom:12px;">
                        <strong>The last payment did not go through.</strong><br>{{ $payment->rejection_reason }}<br>Please try again.
                    </div>
                @endif

                @include('client._online_pay', [
                    'startUrl' => route('client.online.bill', $bill),
                    'amount' => $bill->balance_due,
                    'manualAction' => route('client.bills.pay', $bill),
                    'hasQr' => $hasQr,
                ])

                <p style="font-size:0.78rem; color:#8a877c; margin:12px 0 0;">You can also pay with cash or online payment at the clinic front desk. Your receipt is sent to you either way.</p>
            </div>
        @endif
    </div>
</div>
@endsection