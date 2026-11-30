@extends('layouts.app')
@section('content')

<p style="margin:0 0 12px;">
    <a href="{{ route('client.pet.show', $record->pet_id) }}" class="btn" style="text-decoration:none; display:inline-block;">← Back to {{ $record->pet->pet_name }}'s profile</a>
</p>

<h1>Verify to View Prescription</h1>
<p style="color:var(--muted); font-size:0.9rem;">
    For your security, a one-time code is required to view sensitive medical documents. In production this is emailed to you; here it's shown directly since this demo has no email server connected.
</p>

<div class="card" style="max-width:400px;">
    <div class="alert alert-success">Demo OTP: <strong>{{ $otp }}</strong></div>

    <form method="POST" action="{{ route('client.prescription.verify', $record) }}">
        @csrf
        <label>Enter the 6-digit code</label>
        <input type="text" name="otp" maxlength="6" required>
        <button class="btn" style="margin-top:14px;">Verify & View</button>
    </form>
</div>
@endsection