@extends('layouts.admin-portal')
@section('content')

@php
    $roleLabels = ['vet' => 'Veterinarian', 'admin' => 'Administrator', 'frontdesk' => 'Front Desk', 'groomer' => 'Groomer'];
    $roleColors = ['vet' => '#2A5D8A', 'admin' => '#4A7A1E', 'frontdesk' => '#8A6D3B', 'groomer' => '#6A4C9C'];
@endphp

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Inventory Activity History</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Every time a vet or the admin takes stock, it is listed here.</p>
    </div>
    <div class="admin-topbar-icons">
        <a href="{{ route('admin.inventory') }}" class="pill-btn" style="text-decoration:none;">← Back to Inventory</a>
    </div>
</div>

<div class="stat-row" style="grid-template-columns:repeat(2, 1fr);">
    <div class="stat-card"><div class="num">{{ $totalTakes }}</div><div class="label">Stock takes (current filter)</div></div>
    <div class="stat-card"><div class="num">{{ $totalUnits }}</div><div class="label">Units taken (current filter)</div></div>
</div>

<div class="panel">
    <form method="GET" action="{{ route('admin.inventory.history') }}" id="historyFilters" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:14px;">
        <select name="item" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid var(--line); border-radius:999px; font-size:0.82rem;">
            <option value="">All items</option>
            @foreach($items as $it)
                <option value="{{ $it->id }}" {{ (string) $selectedItem === (string) $it->id ? 'selected' : '' }}>{{ $it->item_name }}</option>
            @endforeach
        </select>

        <select name="role" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid var(--line); border-radius:999px; font-size:0.82rem;">
            <option value="">Everyone</option>
            <option value="vet" {{ $selectedRole === 'vet' ? 'selected' : '' }}>Veterinarians</option>
            <option value="admin" {{ $selectedRole === 'admin' ? 'selected' : '' }}>Administrator</option>
        </select>

        <select name="month" onchange="this.form.submit()" style="padding:8px 12px; border:1px solid var(--line); border-radius:999px; font-size:0.82rem;">
            <option value="">All time</option>
            @foreach($monthOptions as $value => $label)
                <option value="{{ $value }}" {{ $selectedMonth === $value ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>

        @if($selectedItem || $selectedRole || $selectedMonth)
            <a href="{{ route('admin.inventory.history') }}" class="pill-btn" style="display:flex; align-items:center;">Clear filters</a>
        @endif
    </form>

    <table class="admin-table">
        <tr><th>Date &amp; time</th><th>Item</th><th>Quantity</th><th>Taken by</th><th>Reason / patient</th></tr>
        @forelse($logs as $log)
        <tr>
            <td style="font-size:0.82rem; white-space:nowrap;">{{ $log->taken_at->format('M d, Y g:i A') }}</td>
            <td><strong>{{ $log->inventory->item_name ?? 'Deleted item' }}</strong><div style="font-size:0.74rem; color:#8a877c;">{{ $log->inventory->category ?? '' }}</div></td>
            <td style="font-weight:700;">− {{ $log->quantity_taken }} {{ $log->inventory->unit ?? '' }}</td>
            <td>
                @if($log->takenBy)
                    {{ $log->takenBy->full_name }}
                    <div>
                        <span style="background:{{ $roleColors[$log->takenBy->role] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:1px 9px; font-size:0.68rem; font-weight:700;">{{ $roleLabels[$log->takenBy->role] ?? ucfirst($log->takenBy->role) }}</span>
                    </div>
                @else
                    <span style="color:#8a877c;">Unknown (account removed)</span>
                @endif
            </td>
            <td style="font-size:0.82rem; color:#4a463d;">{{ $log->note ?: '—' }}</td>
        </tr>
        @empty
        <tr><td colspan="5" style="color:#8a877c;">No stock has been taken yet for this filter.</td></tr>
        @endforelse
    </table>

    @if($logs->hasPages())
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; font-size:0.82rem;">
        <span style="color:#6b675e;">Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</span>
        <div style="display:flex; gap:8px;">
            @if($logs->previousPageUrl())<a href="{{ $logs->previousPageUrl() }}" class="pill-btn">← Newer</a>@endif
            @if($logs->nextPageUrl())<a href="{{ $logs->nextPageUrl() }}" class="pill-btn">Older →</a>@endif
        </div>
    </div>
    @endif
</div>
@endsection