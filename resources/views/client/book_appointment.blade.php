@extends('layouts.app')
@section('content')
<h1>Book an Appointment</h1>

<div class="card" style="max-width:500px;">
    <form method="POST" action="{{ route('client.book.store') }}">
        @csrf
        <label>Pet</label>
        <select name="pet_id" required>
            <option value="">-- Select Pet --</option>
            @foreach($pets as $p)
                <option value="{{ $p->id }}">{{ $p->pet_name }}</option>
            @endforeach
        </select>

        <label>Service Type</label>
        <select name="service_type" required>
            <option value="Checkup">Checkup</option>
            <option value="Vaccination">Vaccination</option>
            <option value="Grooming">Grooming</option>
            <option value="Surgery">Surgery</option>
            <option value="Deworming">Deworming</option>
        </select>

        <label>Date</label>
        <input type="date" name="appointment_date" min="{{ date('Y-m-d') }}" required>

        <label>Time</label>
        <input type="time" name="appointment_time" required>

        <label>Notes</label>
        <textarea name="notes" rows="3"></textarea>

        <button class="btn" style="margin-top:16px; width:100%;">Request Appointment</button>
    </form>
</div>
@endsection
