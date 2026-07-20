@extends('layouts.app')
@section('content')
<h1>Veterinarian Dashboard</h1>
<p style="color:var(--muted);">Welcome, Dr. {{ auth()->user()->full_name }}. Here are today's appointments.</p>

<div class="card">
    <h2>Today's Schedule</h2>
    <table>
        <tr><th>Time</th><th>Pet</th><th>Owner</th><th>Service</th><th>Status</th><th></th></tr>
        @forelse($today_list as $a)
        <tr>
            <td>{{ $a->appointment_time }}</td>
            <td>{{ $a->pet->pet_name }}</td>
            <td>{{ $a->client->full_name }}</td>
            <td>{{ $a->service_type }}</td>
            <td><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
            <td><a href="{{ route('vet.ehr', ['pet_id' => $a->pet_id, 'appointment_id' => $a->id]) }}" class="btn" style="padding:5px 10px;">Open Record</a></td>
        </tr>
        @empty
        <tr><td colspan="6">No appointments scheduled for today.</td></tr>
        @endforelse
    </table>
</div>
@endsection
