@extends('layouts.app')
@section('content')
<h1>RFID Patient Check-In</h1>

<div class="grid-2">
    <div class="card">
        <h2>Scan / Enter RFID Tag</h2>
        <form method="POST" action="{{ route('frontdesk.checkin.lookup') }}">
            @csrf
            <label>RFID Serial Number</label>
            <input type="text" name="rfid_serial" placeholder="e.g. A1B2C3D4" autofocus required>
            <button class="btn" style="margin-top:14px;">Search</button>
        </form>
    </div>

    @if(isset($pet))
    <div class="card">
        <h2>{{ $pet->pet_name }} <span class="badge badge-confirmed">Tag Verified</span></h2>
        <p><strong>Species/Breed:</strong> {{ $pet->species }} / {{ $pet->breed }}</p>
        <p><strong>Owner:</strong> {{ $pet->owner->full_name }}</p>
        <p><strong>Contact:</strong> {{ $pet->owner->contact_number }}</p>

        @if($appointment)
            <div class="alert alert-success">
                Checked in for {{ $appointment->service_type }} at {{ $appointment->appointment_time }}.
            </div>
        @else
            <div class="alert alert-error">No appointment scheduled today for this pet.</div>
        @endif
    </div>
    @endif
</div>
@endsection
