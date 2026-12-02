@extends('layouts.admin-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">RFID Check-In</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Scan history and RFID tag coverage across all registered pets</p>
    </div>
</div>

<div class="stat-row">
    <div class="stat-card"><div class="num">{{ $totalPets }}</div><div class="label">Registered Pets</div></div>
    <div class="stat-card" style="border-color:var(--leaf);"><div class="num" style="color:var(--leaf-dark);">{{ $linkedCount }}</div><div class="label">RFID Linked</div></div>
    <div class="stat-card {{ $unlinkedPets->count() > 0 ? 'alert' : '' }}"><div class="num">{{ $unlinkedPets->count() }}</div><div class="label">Not Yet Linked</div></div>
    <div class="stat-card"><div class="num">{{ $todayCheckIns }}</div><div class="label">Check-Ins Today</div></div>
</div>

<div class="portal-grid">
    <div class="panel">
        <div class="panel-head"><h2>Recent Check-Ins</h2></div>
        <table class="admin-table">
            <tr><th>Scanned At</th><th>Pet</th><th>Owner</th><th>Appointment</th></tr>
            @forelse($recentCheckIns as $c)
            <tr>
                <td style="font-size:0.82rem;">{{ $c->checked_in_at->format('M d, g:i A') }}</td>
                <td><strong>{{ $c->pet->pet_name }}</strong></td>
                <td>{{ $c->pet->owner->full_name ?? '—' }}</td>
                <td>
                    @if($c->appointment)
                        <span class="status-pill done">{{ $c->appointment->service_type }}</span>
                    @else
                        <span class="status-pill low">No appointment matched</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="4" style="color:#8a877c;">No RFID scans recorded yet.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="panel" style="background:#F3ECE1; border-color:#C9A96A;">
        <div class="panel-head"><h2 style="color:#8A6D3B;">Pets Without RFID Tag</h2></div>
        <p style="font-size:0.8rem; color:#8A6D3B; margin-top:-8px; margin-bottom:12px;">
            These pets don't have a QR code yet either — link a tag via Front Desk → Link RFID/QR.
        </p>
        @forelse($unlinkedPets as $p)
        <div style="display:flex; justify-content:space-between; background:white; border-radius:8px; padding:10px 12px; margin-bottom:8px; font-size:0.85rem;">
            <div>
                <strong>{{ $p->pet_name }}</strong>
                <div style="font-size:0.76rem; color:#6b675e;">{{ $p->owner->full_name ?? 'No owner' }}</div>
            </div>
            <span style="color:#8a877c; font-size:0.8rem;">{{ $p->species }}</span>
        </div>
        @empty
        <p style="font-size:0.85rem; color:#6b675e;">Every registered pet has an RFID tag linked.</p>
        @endforelse
        @include('partials.pager', ['paginator' => $unlinkedPets])
    </div>
</div>
@endsection
