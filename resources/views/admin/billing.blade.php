@extends('layouts.admin-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $typeTags = ['procedure' => ['Surgery', '#6A4C9C'], 'medicine' => ['Medicines', '#4a7a1e'], 'service' => ['Check-up / service', '#2a5d8a'], 'supply' => ['Supplies', '#8A6D3B'], 'confinement' => ['Confinement', '#b7791f'], 'other' => ['Other', '#6b675e']];
    $typeLabels = ['service' => 'Check-ups & services', 'medicine' => 'Medicines', 'procedure' => 'Surgery', 'supply' => 'Supplies', 'confinement' => 'Confinement', 'other' => 'Other'];
    $statusColors = ['draft' => '#b7791f', 'unpaid' => '#2a5d8a', 'paid' => '#4a7a1e'];
    $query = fn (array $extra = []) => array_filter(array_merge([
        'section' => $section === 'all' ? null : $section, 'status' => $status, 'month' => $selectedMonth, 'search' => $search !== '' ? $search : null,
    ], $extra), fn ($v) => $v !== null && $v !== '');
@endphp

<style>
    .sec-chip { padding:8px 16px; border-radius:999px; border:1.5px solid var(--line); text-decoration:none; font-size:0.84rem; font-weight:600; color:#4a463d; background:#fff; }
    .sec-chip.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .tagp { color:#fff; border-radius:999px; padding:1px 9px; font-size:0.64rem; font-weight:700; margin-right:3px; white-space:nowrap; display:inline-block; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Billing History</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Every bill and receipt. Click a section to see only that kind of charge.</p>
    </div>
    <div class="admin-topbar-icons">
        @if(\Illuminate\Support\Facades\Route::has('admin.restocks'))
            <a href="{{ route('admin.restocks') }}" class="pill-btn" style="text-decoration:none;">Restock receipts</a>
        @endif
    </div>
</div>

<div class="stat-row">
    <div class="stat-card"><div class="num">{{ $stats['count'] }}</div><div class="label">Bills</div></div>
    <div class="stat-card"><div class="num">{{ $money($stats['billed']) }}</div><div class="label">Billed</div></div>
    <div class="stat-card" style="border-color:var(--leaf);"><div class="num" style="color:var(--leaf-dark);">{{ $money($stats['collected']) }}</div><div class="label">Collected</div></div>
    <div class="stat-card {{ $stats['outstanding'] > 0 ? 'alert' : '' }}"><div class="num">{{ $money($stats['outstanding']) }}</div><div class="label">Outstanding</div></div>
</div>

{{-- Revenue by kind of charge --}}
<div class="panel">
    <div class="panel-head"><h2>Revenue by category</h2><span style="font-size:0.8rem; color:#8a877c;">Paid bills{{ $selectedMonth ? ' · ' . $monthOptions[$selectedMonth] : ' · all time' }}, before discounts</span></div>
    <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:10px;">
        @foreach(['service', 'medicine', 'procedure', 'supply', 'confinement', 'other'] as $t)
            <div style="border:1px solid var(--line); border-radius:10px; padding:10px 12px;">
                <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">{{ strtoupper($typeLabels[$t]) }}</div>
                <div style="font-size:1.05rem; font-weight:700; margin-top:3px;">{{ $money($byType[$t] ?? 0) }}</div>
            </div>
        @endforeach
    </div>
</div>

{{-- Sections --}}
<div style="display:flex; gap:8px; flex-wrap:wrap; margin:6px 0 12px;">
    @foreach($sections as $key => [$label, $types])
        <a href="{{ route('admin.billing', $query(['section' => $key === 'all' ? null : $key])) }}" class="sec-chip {{ $section === $key ? 'active' : '' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>

<div class="panel" style="padding:12px 16px;">
    <form method="GET" action="{{ route('admin.billing') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        @if($section !== 'all')<input type="hidden" name="section" value="{{ $section }}">@endif
        <input type="search" name="search" value="{{ $search }}" autocomplete="off" placeholder="Bill or receipt number, or the first letters of a pet or owner name"
               style="flex:1; min-width:240px; padding:9px 16px; border:1.5px solid var(--line); border-radius:999px; font-size:0.88rem;">
        <select name="status" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid var(--line); border-radius:999px; font-size:0.84rem;">
            <option value="">All (paid and awaiting)</option>
            <option value="paid" {{ $status === 'paid' ? 'selected' : '' }}>Paid</option>
            <option value="unpaid" {{ $status === 'unpaid' ? 'selected' : '' }}>Awaiting payment</option>
            <option value="draft" {{ $status === 'draft' ? 'selected' : '' }}>Being prepared (drafts)</option>
        </select>
        <select name="month" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid var(--line); border-radius:999px; font-size:0.84rem;">
            <option value="">All time</option>
            @foreach($monthOptions as $value => $label)
                <option value="{{ $value }}" {{ $selectedMonth === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <button class="confirm-btn" style="width:auto; padding:9px 22px; margin:0;">Search</button>
        @if($status || $selectedMonth || $search !== '')
            <a href="{{ route('admin.billing', array_filter(['section' => $section === 'all' ? null : $section])) }}" class="pill-btn" style="text-decoration:none;">Clear</a>
        @endif
    </form>
</div>

<div class="panel">
    <table class="admin-table">
        <tr><th>Bill</th><th>Pet &amp; owner</th><th>Charges</th><th>Total</th><th>Status</th><th>Date</th><th></th></tr>
        @forelse($bills as $b)
        @php $types = $b->billingItems->pluck('item_type')->unique(); @endphp
        <tr>
            <td>
                <strong>{{ $b->bill_no ?: '#' . $b->id }}</strong>
                @if($b->receipt_no)<div style="font-size:0.72rem; color:#8a877c;">{{ $b->receipt_no }}</div>@endif
            </td>
            <td>
                <strong>{{ $b->pet->pet_name ?? '—' }}</strong>
                <div style="font-size:0.76rem; color:#8a877c;">{{ $b->client->formal_name ?? ($b->pet->owner_formal_name ?? '—') }}</div>
            </td>
            <td>
                @foreach($types as $t)
                    @if(isset($typeTags[$t]))<span class="tagp" style="background:{{ $typeTags[$t][1] }};">{{ $typeTags[$t][0] }}</span>@endif
                @endforeach
                <div style="font-size:0.72rem; color:#8a877c;">{{ $b->billingItems->count() }} {{ $b->billingItems->count() === 1 ? 'item' : 'items' }}</div>
            </td>
            <td style="font-weight:700;">{{ $money($b->total_amount) }}</td>
            <td>
                <span style="background:{{ $statusColors[$b->payment_status] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:1px 10px; font-size:0.68rem; font-weight:700;">{{ $b->status_label }}</span>
                @if($b->payment_method_label)<div style="font-size:0.72rem; color:#8a877c;">{{ $b->payment_method_label }}</div>@endif
            </td>
            <td style="font-size:0.8rem;">{{ ($b->paid_at ?? $b->finalized_at ?? $b->created_at)->format('M d, Y') }}</td>
            <td><a href="{{ route('admin.billing.show', ['bill' => $b] + $query()) }}" class="pill-btn" style="text-decoration:none;">Open</a></td>
        </tr>
        @empty
        <tr><td colspan="7" style="color:#8a877c;">No bills match this view.</td></tr>
        @endforelse
    </table>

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