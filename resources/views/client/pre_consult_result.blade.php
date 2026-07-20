@extends('layouts.app')
@section('content')
<h1>Screening Result</h1>

<div class="card" style="max-width:500px;">
    <p><strong>Urgency Level:</strong>
        <span class="badge badge-{{ $consult->urgency_level === 'High' ? 'cancelled' : ($consult->urgency_level === 'Medium' ? 'pending' : 'confirmed') }}">
            {{ $consult->urgency_level }}
        </span>
    </p>
    <p><strong>Suggested Action:</strong> {{ $consult->suggested_action }}</p>

    @if($consult->urgency_level === 'High')
        <div class="alert alert-error">This may be urgent. Please call the clinic directly.</div>
    @endif

    <a href="{{ route('client.book') }}" class="btn" style="margin-top:14px;">Book an Appointment</a>
</div>
@endsection
