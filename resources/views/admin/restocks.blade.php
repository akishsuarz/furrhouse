@extends('layouts.admin-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $query = fn (array $extra = []) => array_filter(array_merge([
        'section' => $section === 'all' ? null : $section, 'month' => $selectedMonth, 'search' => $search !== '' ? $search : null,
    ], $extra), fn ($v) => $v !== null && $v !== '');
@endphp

<style>
    .sec-chip { padding:8px 16px; border-radius:999px; border:1.5px solid var(--line); text-decoration:none; font-size:0.84rem; font-weight:600; color:#4a463d; background:#fff; }
    .sec-chip.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Restock History</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Everything the clinic bought to refill the inventory. Click a section to see only that kind of item.</p>
    </div>
    <div class="admin-topbar-icons" style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="{{ route('admin.restocks.create') }}" class="confirm-btn" style="width:auto; padding:8px 18px; margin:0; display:inline-block; text-decoration:none;">Record restock receipt</a>
        <a href="{{ route('admin.inventory') }}" class="pill-btn" style="text-decoration:none;">← Back to Inventory</a>
    </div>
</div>

<div class="stat-row" style="grid-template-columns:repeat(2, 1fr);">
    <div class="stat-card"><div class="num">{{ $receiptCount }}</div><div class="label">Receipts</div></div>
    <div class="stat-card"><div class="num">{{ $money($totalSpent) }}</div><div class="label">Total spent</div></div>
</div>

<div style="display:flex; gap:8px; flex-wrap:wrap; margin:6px 0 12px;">
    @foreach($sections as $key => $label)
        <a href="{{ route('admin.restocks', $query(['section' => $key === 'all' ? null : $key])) }}" class="sec-chip {{ $section === $key ? 'active' : '' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>

<div class="panel" style="padding:12px 16px;">
    <form method="GET" action="{{ route('admin.restocks') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        @if($section !== 'all')<input type="hidden" name="section" value="{{ $section }}">@endif
        <input type="search" name="search" value="{{ $search }}" autocomplete="off" placeholder="Supplier, receipt number, or an item name"
               style="flex:1; min-width:240px; padding:9px 16px; border:1.5px solid var(--line); border-radius:999px; font-size:0.88rem;">
        <select name="month" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid var(--line); border-radius:999px; font-size:0.84rem;">
            <option value="">All time</option>
            @foreach($monthOptions as $value => $label)
                <option value="{{ $value }}" {{ $selectedMonth === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <button class="confirm-btn" style="width:auto; padding:9px 22px; margin:0;">Search</button>
        @if($selectedMonth || $search !== '')
            <a href="{{ route('admin.restocks', array_filter(['section' => $section === 'all' ? null : $section])) }}" class="pill-btn" style="text-decoration:none;">Clear</a>
        @endif
    </form>
</div>

<div class="panel">
    <table class="admin-table">
        <tr><th>Date</th><th>Supplier</th><th>Receipt no.</th><th>Items</th><th>Total cost</th><th>Recorded by</th><th></th></tr>
        @forelse($receipts as $r)
        <tr>
            <td style="white-space:nowrap; font-size:0.84rem;">{{ $r->purchased_on->format('M d, Y') }}</td>
            <td><strong>{{ $r->supplier }}</strong>@if($r->payment_method_label)<div style="font-size:0.72rem; color:#8a877c;">{{ $r->payment_method_label }}</div>@endif</td>
            <td style="font-size:0.82rem;">{{ $r->receipt_no ?: '—' }}@if($r->attachment_path)<div style="font-size:0.7rem; color:#2a5d8a;">attached</div>@endif</td>
            <td style="font-size:0.8rem;">
                @foreach($r->items->take(3) as $i)
                    <div>• {{ $i->item_name }} × {{ $i->quantity }}</div>
                @endforeach
                @if($r->items->count() > 3)<div style="color:#8a877c;">+ {{ $r->items->count() - 3 }} more</div>@endif
            </td>
            <td style="font-weight:700;">{{ $money($r->total_cost) }}</td>
            <td style="font-size:0.8rem;">{{ $r->recorder->full_name ?? '—' }}</td>
            <td><a href="{{ route('admin.restocks.show', ['receipt' => $r] + $query()) }}" class="pill-btn" style="text-decoration:none;">Open</a></td>
        </tr>
        @empty
        <tr><td colspan="7" style="color:#8a877c;">No restock receipts here yet.</td></tr>
        @endforelse
    </table>

    @if($receipts->hasPages())
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; font-size:0.82rem;">
        <span style="color:#6b675e;">Page {{ $receipts->currentPage() }} of {{ $receipts->lastPage() }}</span>
        <div style="display:flex; gap:8px;">
            @if($receipts->previousPageUrl())<a href="{{ $receipts->previousPageUrl() }}" class="pill-btn">← Newer</a>@endif
            @if($receipts->nextPageUrl())<a href="{{ $receipts->nextPageUrl() }}" class="pill-btn">Older →</a>@endif
        </div>
    </div>
    @endif
</div>
@endsection