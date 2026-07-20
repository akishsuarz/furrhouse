@extends('layouts.app')
@section('content')
<h1>Prescription</h1>

<div class="card" style="max-width:500px;">
    <p><strong>Date:</strong> {{ $record->record_date }}</p>
    <p><strong>Diagnosis:</strong> {{ $record->diagnosis }}</p>
    <p><strong>Prescription:</strong></p>
    <p style="white-space:pre-wrap;">{{ $record->prescription }}</p>
    <p style="font-size:0.8rem; color:var(--muted); margin-top:20px;">This view was logged for security auditing purposes.</p>
</div>
@endsection
