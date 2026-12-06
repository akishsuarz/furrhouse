@extends('layouts.frontdesk-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Front Desk Dashboard</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">{{ now()->format('l, F j, Y') }}</p>
    </div>
</div>

<div class="stat-row">
    <div class="stat-card"><div class="num">{{ $todayCount }}</div><div class="label">Appointments Today</div></div>
    <div class="stat-card" style="border-color:var(--leaf);"><div class="num" style="color:var(--leaf-dark);">{{ $checkedInCount }}</div><div class="label">Checked In Today</div></div>
    <div class="stat-card" style="border-color:#E8B923;"><div class="num" style="color:#B8860B;">{{ $waitingCount }}</div><div class="label">Waiting</div></div>
    <div class="stat-card {{ $unpaidCount > 0 ? 'alert' : '' }}"><div class="num">{{ $unpaidCount }}</div><div class="label">Unpaid Invoices</div></div>
</div>

<div class="panel">
    <div class="panel-head"><h2>Today's Appointments</h2></div>
    <table class="admin-table">
        <tr><th>Time</th><th>Pet</th><th>Owner</th><th>Service</th><th>Status</th></tr>
        @forelse($todayAppointments as $a)
        <tr>
            <td>{{ \Carbon\Carbon::parse($a->appointment_time)->format('g:i A') }}</td>
            <td>{{ $a->pet->pet_name ?? '—' }}</td>
            <td>{{ $a->pet->owner_name ?? '—' }}</td>
            <td>{{ $a->service_type }}</td>
            <td><span class="status-pill {{ str_replace('_','-',$a->status) }}">{{ ucfirst(str_replace('_',' ',$a->status)) }}</span></td>
        </tr>
        @empty
        <tr><td colspan="5" style="color:#8a877c;">No appointments today.</td></tr>
        @endforelse
    </table>
</div>

<div class="portal-grid">
    <div>
        <a href="{{ route('frontdesk.checkin') }}" class="quick-action primary">
            <span class="ic"></span>
            <span>RFID CHECK-IN<span class="sub">Scan a patient's tag</span></span>
        </a>
    </div>
    <div>
        <a href="{{ route('frontdesk.quick_visit') }}" class="quick-action outline">
            <span class="ic"></span>
            <span>NEW REGISTRATION<span class="sub">Walk-in or new client</span></span>
        </a>
    </div>
</div>
@endsection
