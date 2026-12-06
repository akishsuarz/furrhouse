@extends('layouts.admin-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Admin Dashboard</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Overview — {{ now()->format('l, F j, Y') }}</p>
    </div>
</div>

<div class="stat-row-5">
    <div class="stat-card-small">
        <span class="tag-pill today">TODAY</span>
        <div class="num">{{ $todayApptCount }}</div>
        <div class="label">Appointments</div>
    </div>
    <div class="stat-card-small">
        <span class="tag-pill active">ACTIVE</span>
        <div class="num">{{ $activeCheckIns }}</div>
        <div class="label">RFID Check-Ins</div>
    </div>
    <div class="stat-card-small">
        <span class="tag-pill today">TODAY</span>
        <div class="num">{{ $todayBillingCount }}</div>
        <div class="label">Invoices Issued</div>
    </div>
    <div class="stat-card-small {{ $lowStockCount > 0 ? 'tag-alert' : '' }}">
        <span class="tag-pill alert">ALERT</span>
        <div class="num">{{ $lowStockCount }}</div>
        <div class="label">Low Stock Items</div>
    </div>
    <div class="stat-card-small">
        <span class="tag-pill today">TODAY</span>
        <div class="num">{{ $totalPets }}</div>
        <div class="label">Registered Pets</div>
    </div>
</div>

<div class="portal-grid">
    <div class="panel">
        <div class="panel-head">
            <h2>Today's Appointments</h2>
            <a href="{{ route('admin.appointments') }}">View all →</a>
        </div>
        <table class="admin-table">
            <tr><th>Time</th><th>Pet</th><th>Owner</th><th>Service</th><th>Status</th></tr>
            @forelse($todayAppointments as $a)
            <tr>
                <td>{{ \Carbon\Carbon::parse($a->appointment_time)->format('g:i A') }}</td>
                <td>{{ $a->pet->pet_name }}</td>
                <td>{{ $a->client->full_name }}</td>
                <td>{{ $a->service_type }}</td>
                <td><span class="status-pill {{ str_replace('_','-',$a->status) }}">{{ ucfirst(str_replace('_',' ',$a->status)) }}</span></td>
            </tr>
            @empty
            <tr><td colspan="5" style="color:#8a877c;">No appointments today.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2>Recent Invoices</h2>
            <a href="{{ route('admin.billing') }}">View all →</a>
        </div>
        <table class="admin-table">
            <tr><th>Invoice</th><th>Pet</th><th>Amount</th><th>Status</th></tr>
            @forelse($recentBillings as $b)
            <tr class="row-link" onclick="window.location='{{ route('admin.billing.show', $b) }}'" title="Open this invoice">
                <td><a href="{{ route('admin.billing.show', $b) }}" style="color:var(--leaf-dark); font-weight:700; text-decoration:none;">{{ $b->bill_no ?: '#' . $b->id }}</a></td>
                <td>{{ $b->pet->pet_name ?? ($b->appointment->pet->pet_name ?? '—') }}</td>
                <td>₱{{ number_format($b->total_amount, 0) }}</td>
                <td><span class="status-pill {{ $b->payment_status }}">{{ ucfirst($b->payment_status) }}</span></td>
            </tr>
            @empty
            <tr><td colspan="4" style="color:#8a877c;">No invoices yet.</td></tr>
            @endforelse
        </table>
        <div style="display:flex; justify-content:space-between; margin-top:14px; padding-top:12px; border-top:1px solid var(--line); font-weight:700; color:var(--leaf-dark);">
            <span>Today's Revenue</span>
            <span>₱{{ number_format($todayRevenue, 2) }}</span>
        </div>
    </div>
</div>
@endsection
