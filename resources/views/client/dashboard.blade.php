@extends('layouts.app')
@section('content')
<h1>Welcome, {{ auth()->user()->full_name }}</h1>

<div class="grid-2">
    <div class="card">
        <h2>Upcoming Appointments</h2>
        <table>
            <tr><th>Pet</th><th>Service</th><th>Date</th><th>Time</th><th>Status</th></tr>
            @forelse($upcoming as $a)
            <tr>
                <td>{{ $a->pet->pet_name }}</td>
                <td>{{ $a->service_type }}</td>
                <td>{{ $a->appointment_date }}</td>
                <td>{{ $a->appointment_time }}</td>
                <td><span class="badge badge-{{ $a->status }}">{{ $a->status }}</span></td>
            </tr>
            @empty
            <tr><td colspan="5">No upcoming appointments.</td></tr>
            @endforelse
        </table>
        <a href="{{ route('client.book') }}" class="btn" style="margin-top:14px;">Book New Appointment</a>
    </div>

    <div class="card">
        <h2>My Pets</h2>
        @forelse($pets as $p)
            <p><strong>{{ $p->pet_name }}</strong> — {{ $p->species }}, {{ $p->breed }}</p>
        @empty
            <p>No pets registered yet.</p>
        @endforelse
        <a href="{{ route('client.my_pets') }}" class="btn btn-secondary" style="margin-top:10px;">View Pet Profiles</a>
    </div>
</div>
@endsection
