@extends('layouts.app')
@section('content')
<h1>My Pets</h1>

@forelse($pets as $pet)
<div class="card">
    <h2>{{ $pet->pet_name }}</h2>
    <p><strong>Species/Breed:</strong> {{ $pet->species }} / {{ $pet->breed }}</p>
    <p><strong>Sex:</strong> {{ $pet->sex }}</p>
    <p><strong>Public QR Profile:</strong>
        <a href="{{ route('pet.public', $pet->qr_uuid) }}" target="_blank">{{ route('pet.public', $pet->qr_uuid) }}</a>
    </p>

    <h3>Medical Records</h3>
    @forelse($pet->medicalRecords as $r)
        <div style="border-bottom:1px solid var(--border); padding:8px 0;">
            <strong>{{ $r->record_date }}</strong> — {{ $r->diagnosis ?: 'No diagnosis noted' }}
            @if($r->prescription)
                <a href="{{ route('client.prescription.otp', $r) }}" class="btn" style="padding:4px 10px; margin-left:10px;">View Prescription (OTP required)</a>
            @endif
        </div>
    @empty
        <p>No medical records yet.</p>
    @endforelse
</div>
@empty
<p>No pets registered yet.</p>
@endforelse
@endsection
