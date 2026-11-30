@extends('layouts.client-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $typeTags = ['procedure' => ['Surgery', '#6A4C9C'], 'medicine' => ['Medicines', '#4a7a1e'], 'service' => ['Check-up / service', '#2a5d8a'], 'supply' => ['Supplies', '#8A6D3B'], 'confinement' => ['Confinement', '#b7791f']];
    $query = fn (array $extra) => array_filter(array_merge(['section' => $section, 'status' => $status, 'pet' => $petId], $extra), fn ($v) => $v !== null && $v !== '');
@endphp

<style>
    .chip { padding:8px 16px; border-radius:999px; border:1.5px solid var(--line); text-decoration:none; font-size:0.84rem; font-weight:600; color:#4a463d; background:#fff; }
    .chip.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .tagp { color:#fff; border-radius:999px; padding:1px 9px; font-size:0.66rem; font-weight:700; margin-right:4px; white-space:nowrap; display:inline-block; }
</style>

<div class="portal-greeting">
    <h1>Payments &amp; Receipts</h1>
    <p>All your bills and receipts in one place: check-ups, medicines, surgery and more.</p>
</div>

<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(190px,1fr)); gap:12px; margin-bottom:16px;">
    <div style="background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 14px;">
        <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">TO PAY</div>
        <div style="font-size:1.2rem; font-weight:700; margin-top:4px; color:{{ $amountToPay > 0 ? '#b04a3a' : 'inherit' }};">{{ $money($amountToPay) }}</div>
    </div>
    <div style="background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 14px;">
        <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">RECEIPTS</div>
        <div style="font-size:1.2rem; font-weight:700; margin-top:4px;">{{ $paidCount }}</div>
    </div>
    <div style="background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 14px;">
        <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">TOTAL PAID</div>
        <div style="font-size:1.2rem; font-weight:700; margin-top:4px;">{{ $money($paidTotal) }}</div>
    </div>
</div>

@if($toPay->isNotEmpty())
<div class="panel" style="border-color:#E6D3A8; background:#FFFCF3;">
    <div class="panel-head"><h2>Bills to pay ({{ $toPay->count() }})</h2></div>
    @foreach($toPay as $b)
        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 0; border-bottom:1px solid #EFE4C8; flex-wrap:wrap;">
            <div>
                <strong>{{ $b->pet->pet_name ?? '—' }}</strong>
                <span style="color:#8a877c; font-size:0.8rem;">· {{ $b->bill_no }} · {{ $b->finalized_at ? $b->finalized_at->format('M d, Y') : '' }}</span>
                <div style="font-size:0.82rem; color:#4a463d;">{{ $b->billingItems->count() }} {{ $b->billingItems->count() === 1 ? 'item' : 'items' }} · <strong>{{ $money($b->balance_due) }}</strong> to pay</div>
            </div>
            <a href="{{ route('client.bills.show', $b) }}" class="confirm-btn" style="width:auto; padding:8px 18px; margin:0; display:inline-block; text-decoration:none;">View &amp; pay</a>
        </div>
    @endforeach
</div>
@endif

{{-- Sections --}}
<div style="display:flex; gap:8px; flex-wrap:wrap; margin:6px 0 12px;">
    @foreach($sections as $key => [$label, $types])
        <a href="{{ route('client.payments', $query(['section' => $key === 'all' ? null : $key])) }}" class="chip {{ $section === $key ? 'active' : '' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>

<div class="panel" style="padding:12px 16px;">
    <form method="GET" action="{{ route('client.payments') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        @if($section !== 'all')<input type="hidden" name="section" value="{{ $section }}">@endif
        <select name="pet" onchange="this.form.submit()" style="padding:8px 12px; border:1.5px solid var(--line); border-radius:999px; font-size:0.84rem;">
            <option value="">All my pets</option>
            @foreach($pets as $p)
                <option value="{{ $p->id }}" {{ (int) $petId === $p->id ? 'selected' : '' }}>{{ $p->pet_name }}</option>
            @endforeach
        </select>
        <select name="status" onchange="this.form.submit()" style="padding:8px 12px; border:1.5px solid var(--line); border-radius:999px; font-size:0.84rem;">
            <option value="">All bills</option>
            <option value="unpaid" {{ $status === 'unpaid' ? 'selected' : '' }}>To pay</option>
            <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Paid (receipts)</option>
        </select>
        @if($petId || $status)
            <a href="{{ route('client.payments', array_filter(['section' => $section === 'all' ? null : $section])) }}" class="pill-btn" style="text-decoration:none;">Clear</a>
        @endif
    </form>
</div>

<div class="panel">
    @forelse($bills as $b)
        @php $types = $b->billingItems->pluck('item_type')->unique(); @endphp
        <div style="display:flex; justify-content:space-between; gap:12px; padding:12px 0; border-bottom:1px solid var(--line); flex-wrap:wrap; align-items:center;">
            <div style="min-width:240px;">
                <strong>{{ $b->pet->pet_name ?? '—' }}</strong>
                <span style="color:#8a877c; font-size:0.8rem;">· {{ $b->bill_no }}</span>
                <div style="margin:3px 0;">
                    @foreach($types as $t)
                        @if(isset($typeTags[$t]))<span class="tagp" style="background:{{ $typeTags[$t][1] }};">{{ $typeTags[$t][0] }}</span>@endif
                    @endforeach
                </div>
                <div style="font-size:0.78rem; color:#8a877c;">
                    {{ $b->payment_status === 'paid' ? 'Paid ' . ($b->paid_at ? $b->paid_at->format('M d, Y') : '') . ' · ' . $b->receipt_no : 'Bill from ' . ($b->finalized_at ? $b->finalized_at->format('M d, Y') : $b->created_at->format('M d, Y')) }}
                </div>
            </div>
            <div style="text-align:right;">
                <div style="font-weight:700;">{{ $money($b->total_amount) }}</div>
                <span style="background:{{ $b->payment_status === 'paid' ? '#4a7a1e' : '#b7791f' }}; color:#fff; border-radius:999px; padding:1px 10px; font-size:0.68rem; font-weight:700;">{{ $b->status_label }}</span>
            </div>
            <div style="display:flex; gap:6px;">
                <a href="{{ route('client.bills.show', $b) }}" class="pill-btn" style="text-decoration:none;">{{ $b->payment_status === 'paid' ? 'Details' : 'View & pay' }}</a>
                @if($b->payment_status === 'paid' && $b->receipt_no)
                    <a href="{{ route('client.receipts.show', $b) }}" class="pill-btn" style="text-decoration:none;">Receipt</a>
                @endif
            </div>
        </div>
    @empty
        <p style="color:#8a877c; font-size:0.9rem; margin:0;">Nothing here yet. Your bills and receipts will appear after your visits.</p>
    @endforelse

    @if($bills->hasPages())
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; font-size:0.82rem;">
        <span style="color:#6b675e;">Page {{ $bills->currentPage() }} of {{ $bills->lastPage() }}</span>
        <div style="display:flex; gap:8px;">
            @if($bills->previousPageUrl())<a href="{{ $bills->previousPageUrl() }}" class="pill-btn">← Newer</a>@endif
            @if($bills->nextPageUrl())<a href="{{ $bills->nextPageUrl() }}" class="pill-btn">Older →</a>@endif
        </div>
    </div>
    @endif
</div>
@endsection