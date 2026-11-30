@extends('layouts.staff-portal')
@section('content')

@php
    $statusColors = ['ok' => '#4F6E55', 'low' => '#B8860B', 'critical' => '#B4432E', 'out_of_stock' => '#8F3222'];
@endphp

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);"> Inventory</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Take medicine and supplies you used. Every take is recorded in the activity history.</p>
    </div>
</div>

<div class="panel">
    <form method="GET" action="{{ route('vet.inventory') }}" style="display:flex; gap:10px; flex-wrap:wrap;">
        <input type="search" name="q" value="{{ $search }}" autocomplete="off" placeholder="Search items by name or category (medicine, vaccine, supply)"
               style="flex:1; min-width:240px; padding:10px 16px; border:1.5px solid var(--line); border-radius:999px; font-size:0.9rem;">
        <button class="confirm-btn" style="width:auto; padding:10px 24px;">Search</button>
        @if($search)
            <a href="{{ route('vet.inventory') }}" class="pill-btn" style="display:flex; align-items:center; text-decoration:none;">Clear</a>
        @endif
        <button type="button" class="pill-btn" style="border:none; cursor:pointer;" onclick="document.getElementById('myHistory').scrollIntoView({behavior:'smooth'})"> My activity history</button>
    </form>
</div>

<div class="panel">
    <div class="panel-head"><h2>Stock</h2></div>
    <table class="admin-table">
        <tr><th>Item</th><th>Category</th><th>In stock</th><th>Status</th><th>Expiry</th><th>Take stock</th></tr>
        @forelse($items as $it)
        <tr>
            <td><strong>{{ $it->item_name }}</strong></td>
            <td style="color:#8a877c;">{{ $it->category ?: '—' }}</td>
            <td style="font-weight:700;">{{ $it->quantity }} {{ $it->unit }}</td>
            <td>
                <span style="background:{{ $statusColors[$it->status] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:2px 10px; font-size:0.72rem; font-weight:700;">{{ $it->status_label }}</span>
            </td>
            <td style="font-size:0.82rem; {{ $it->expiry_date && $it->expiry_date->isPast() ? 'color:var(--danger); font-weight:700;' : '' }}">
                {{ $it->expiry_date ? $it->expiry_date->format('M d, Y') : '—' }}{{ $it->expiry_date && $it->expiry_date->isPast() ? ' (expired)' : '' }}
            </td>
            <td>
                @if($it->quantity > 0)
                <form method="POST" action="{{ route('vet.inventory.take', $it) }}" style="display:flex; gap:6px; align-items:center;">
                    @csrf
                    <input type="number" name="quantity" min="1" max="{{ $it->quantity }}" placeholder="Qty" required style="width:70px; padding:7px 8px; border:1.5px solid var(--line); border-radius:8px;">
                    <input type="text" name="note" maxlength="255" placeholder="Patient / reason (optional)" style="width:190px; padding:7px 10px; border:1.5px solid var(--line); border-radius:8px;">
                    <button class="confirm-btn" style="width:auto; padding:7px 16px; margin:0;">Take</button>
                </form>
                @else
                    <span style="color:#8a877c;">Out of stock</span>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="6" style="color:#8a877c;">No items found.</td></tr>
        @endforelse
    </table>
</div>

<div class="panel" id="myHistory">
    <div class="panel-head"><h2> My activity history</h2></div>
    <p style="color:#8a877c; font-size:0.85rem; margin:-6px 0 10px;">Your latest stock takes (the clinic admin can see everyone's).</p>
    <table class="admin-table">
        <tr><th>Date &amp; time</th><th>Item</th><th>Quantity</th><th>Reason / patient</th></tr>
        @forelse($myLogs as $log)
        <tr>
            <td style="font-size:0.82rem; white-space:nowrap;">{{ $log->taken_at->format('M d, Y g:i A') }}</td>
            <td>{{ $log->inventory->item_name ?? 'Deleted item' }}</td>
            <td style="font-weight:700;">− {{ $log->quantity_taken }} {{ $log->inventory->unit ?? '' }}</td>
            <td>{{ $log->note ?: '—' }}</td>
        </tr>
        @empty
        <tr><td colspan="4" style="color:#8a877c;">You haven't taken any stock yet.</td></tr>
        @endforelse
    </table>
</div>
@endsection