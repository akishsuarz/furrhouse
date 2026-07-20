@extends('layouts.app')
@section('content')
<h1>Front Desk Dashboard</h1>

<div class="card">
    <h2>Today's Appointments</h2>
    <table>
        <tr><th>Time</th><th>Pet</th><th>Owner</th><th>Vet</th><th>Service</th><th>Status</th></tr>
        @forelse($today_list as $a)
        <tr>
            <td>{{ $a->appointment_time }}</td>
            <td>{{ $a->pet->pet_name }}</td>
            <td>{{ $a->client->full_name }}</td>
            <td>{{ $a->vet->full_name ?? 'Unassigned' }}</td>
            <td>{{ $a->service_type }}</td>
            <td><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
        </tr>
        @empty
        <tr><td colspan="6">No appointments today.</td></tr>
        @endforelse
    </table>
</div>
@endsection
