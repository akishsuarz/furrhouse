@extends('layouts.frontdesk-portal')
@section('content')

@php $money = fn ($n) => '₱' . number_format($n, 2); @endphp

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Receipts</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Every digital receipt, newest first: paid invoices and payments made online when booking.</p>
    </div>
</div>

<div class="stat-row" style="grid-template-columns:repeat(2, 1fr);">
    <div class="stat-card"><div class="num">{{ $receiptCount }}</div><div class="label">Receipts{{ $selectedMonth ? ' this month' : '' }}</div></div>
    <div class="stat-card"><div class="num">{{ $money($receiptTotal) }}</div><div class="label">Collected</div></div>
</div>

<div class="panel">
    <form method="GET" action="{{ route('frontdesk.receipts') }}" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:14px;">
        <input type="search" name="search" value="{{ $search }}" autocomplete="off" placeholder="Receipt number, or the first letters of a pet or owner name"
               style="flex:1; min-width:240px; padding:10px 16px; border:1.5px solid var(--line); border-radius:999px; font-size:0.9rem;">
        <select name="month" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid var(--line); border-radius:999px; font-size:0.84rem;">
            <option value="">All time</option>
            @foreach($monthOptions as $value => $label)
                <option value="{{ $value }}" {{ $selectedMonth === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <button class="confirm-btn" style="width:auto; padding:10px 24px;">Search</button>
        @if($search !== '' || $selectedMonth)
            <a href="{{ route('frontdesk.receipts') }}" class="pill-btn" style="display:flex; align-items:center; text-decoration:none;">Clear</a>
        @endif
    </form>

    <table class="admin-table">
        <tr><th>Receipt</th><th>Pet &amp; owner</th><th>Paid</th><th>Method</th><th>Amount</th><th>Received by</th><th></th></tr>
        @forelse($receipts as $b)
        @if($b instanceof \App\Models\Payment)
        <tr>
            <td><strong>{{ $b->receipt_no }}</strong><div style="font-size:0.72rem; color:#8a877c;">Paid when booking</div></td>
            <td>
                <strong>{{ $b->appointment->pet->pet_name ?? '—' }}</strong>
                <div style="font-size:0.76rem; color:#8a877c;">{{ $b->client->formal_name ?? ($b->appointment->pet->owner_formal_name ?? '—') }}</div>
            </td>
            <td style="font-size:0.82rem;">{{ $b->paid_at ? $b->paid_at->format('M d, Y g:i A') : '—' }}</td>
            <td style="font-size:0.82rem;">{{ $b->method_label }}</td>
            <td style="font-weight:700;">{{ $money($b->amount) }}</td>
            <td style="font-size:0.8rem;">{{ $b->verifier->full_name ?? 'Online' }}</td>
            <td><a href="{{ route('frontdesk.payments.receipt', $b) }}" class="pill-btn" style="text-decoration:none;">Open</a></td>
        </tr>
        @continue
        @endif
        <tr>
            <td><strong>{{ $b->receipt_no }}</strong><div style="font-size:0.72rem; color:#8a877c;">{{ $b->bill_no }}</div></td>
            <td>
                <strong>{{ $b->pet->pet_name ?? '—' }}</strong>
                @if($b->has_surgery)<span style="background:#EDE4F6; color:#6A4C9C; border-radius:999px; padding:1px 9px; font-size:0.66rem; font-weight:700; margin-left:4px;">Surgery</span>@endif
                <div style="font-size:0.76rem; color:#8a877c;">{{ $b->client->formal_name ?? ($b->pet->owner_formal_name ?? '—') }}</div>
            </td>
            <td style="font-size:0.82rem;">{{ $b->paid_at ? $b->paid_at->format('M d, Y g:i A') : '—' }}</td>
            <td style="font-size:0.82rem;">{{ $b->payment_method_label ?: '—' }}</td>
            <td style="font-weight:700;">{{ $money(max(0, $b->total_amount - $b->prepaid_amount)) }}</td>
            <td style="font-size:0.8rem;">{{ $b->receiver->full_name ?? '—' }}</td>
            <td><a href="{{ route('frontdesk.receipts.show', $b) }}" class="pill-btn" style="text-decoration:none;">Open</a></td>
        </tr>
        @empty
        <tr><td colspan="7" style="color:#8a877c;">No receipts found.</td></tr>
        @endforelse
    </table>

    @include('partials.pager', ['paginator' => $receipts, 'prev' => 'Newer', 'next' => 'Older'])
</div>
@endsection