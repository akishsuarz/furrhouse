@extends('layouts.admin-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Billing</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Read-only view of all client and walk-in receipts</p>
    </div>
</div>

<div class="stat-row">
    <div class="stat-card" style="border-color:var(--leaf);"><div class="num" style="color:var(--leaf-dark);">₱{{ number_format($totalRevenue, 2) }}</div><div class="label">Total Revenue Collected</div></div>
    <div class="stat-card alert"><div class="num">₱{{ number_format($unpaidTotal, 2) }}</div><div class="label">Unpaid / Pending</div></div>
    <div class="stat-card"><div class="num">₱{{ number_format($totalMedicineFees, 2) }}</div><div class="label">Total Medicine Fees Billed</div></div>
</div>

<div class="panel">
    <div class="panel-head"><h2>All Receipts</h2></div>
    <table class="admin-table">
        <tr><th>Receipt</th><th>Pet</th><th>Owner</th><th>Service Fee</th><th>Medicine Fee</th><th>Total</th><th>Status</th><th>Date</th></tr>
        @forelse($bills as $b)
        <tr>
            <td>#{{ 1000 + $b->id }}</td>
            <td>{{ $b->appointment->pet->pet_name ?? '—' }}</td>
            <td>
                {{ $b->appointment->pet->owner_name ?? '—' }}
                @if($b->appointment && $b->appointment->pet && $b->appointment->pet->is_guest)
                    <span class="status-pill low" style="margin-left:4px;">Guest</span>
                @endif
            </td>
            <td>₱{{ number_format($b->service_fee, 2) }}</td>
            <td>₱{{ number_format($b->medicine_fee, 2) }}</td>
            <td style="font-weight:700;">₱{{ number_format($b->total_amount, 2) }}</td>
            <td><span class="status-pill {{ $b->payment_status }}">{{ ucfirst($b->payment_status) }}</span></td>
            <td style="font-size:0.8rem; color:#6b675e;">{{ $b->created_at->format('M d, Y') }}</td>
        </tr>
        @empty
        <tr><td colspan="8" style="color:#8a877c;">No billing records yet.</td></tr>
        @endforelse
    </table>
</div>
@endsection
