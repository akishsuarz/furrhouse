@extends('layouts.app')
@section('content')
<h1>Electronic Health Records</h1>

<div class="card">
    <form method="GET" action="{{ route('vet.ehr') }}" style="display:flex; gap:10px; align-items:flex-end;">
        <div style="flex:1;">
            <label>Search Pet by Name</label>
            <input type="text" name="search" value="{{ request('search') }}">
        </div>
        <button class="btn">Search</button>
    </form>
</div>

@if($pet)
<div class="grid-2">
    <div class="card">
        <h2>{{ $pet->pet_name }}</h2>
        <p><strong>Owner:</strong> {{ $pet->owner->full_name }}</p>
        <p><strong>Species/Breed:</strong> {{ $pet->species }} / {{ $pet->breed }}</p>
        <p><strong>Sex:</strong> {{ $pet->sex }}</p>

        <h3>Add New Record</h3>
        <form method="POST" action="{{ route('vet.ehr.store') }}">
            @csrf
            <input type="hidden" name="pet_id" value="{{ $pet->id }}">
            <input type="hidden" name="appointment_id" value="{{ $appointment_id }}">

            <label>Diagnosis</label>
            <textarea name="diagnosis" rows="2"></textarea>

            <label>Treatment</label>
            <textarea name="treatment" rows="2"></textarea>

            <label>Prescription</label>
            <textarea name="prescription" rows="2"></textarea>

            <label>Vaccination Given</label>
            <input type="text" name="vaccination">

            <label>Record Date</label>
            <input type="date" name="record_date" value="{{ date('Y-m-d') }}" required>

            <button class="btn" style="margin-top:16px;">Save Record</button>
        </form>
    </div>

    <div class="card">
        <h2>Medical History</h2>
        @forelse($records as $r)
            <div style="border-bottom:1px solid var(--border); padding:10px 0;">
                <strong>{{ $r->record_date }}</strong>
                <p><strong>Diagnosis:</strong> {{ $r->diagnosis ?: '—' }}</p>
                <p><strong>Treatment:</strong> {{ $r->treatment ?: '—' }}</p>
                <p><strong>Vaccination:</strong> {{ $r->vaccination ?: '—' }}</p>
            </div>
        @empty
            <p>No records yet for this pet.</p>
        @endforelse
    </div>
</div>
@endif
@endsection
