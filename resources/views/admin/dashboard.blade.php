@extends('layouts.app')
@section('content')
<h1>Administrator Dashboard</h1>

<div class="grid-3">
    <div class="stat-box"><div class="num">{{ $total_clients }}</div>Registered Clients</div>
    <div class="stat-box"><div class="num">{{ $total_pets }}</div>Registered Pets</div>
    <div class="stat-box"><div class="num">{{ $today_appts }}</div>Appointments Today</div>
</div>

@if($low_stock > 0)
<div class="alert alert-error" style="margin-top:20px;">
    ⚠ {{ $low_stock }} inventory item(s) at or below reorder level.
    <a href="{{ route('admin.inventory') }}">View Inventory</a>
</div>
@endif

<div class="card" style="margin-top:20px;">
    <h2>Recent Appointments</h2>
    <table>
        <tr><th>Pet</th><th>Client</th><th>Service</th><th>Date</th><th>Time</th><th>Status</th></tr>
        @forelse($recent_appts as $a)
        <tr>
            <td>{{ $a->pet->pet_name }}</td>
            <td>{{ $a->client->full_name }}</td>
            <td>{{ $a->service_type }}</td>
            <td>{{ $a->appointment_date }}</td>
            <td>{{ $a->appointment_time }}</td>
            <td><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
        </tr>
        @empty
        <tr><td colspan="6">No appointments yet.</td></tr>
        @endforelse
    </table>
</div>
@endsection
