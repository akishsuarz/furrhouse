@extends('layouts.app')
@section('content')
<h1>Create Website Account</h1>
<p style="color:var(--muted);">For {{ $pet->guest_owner_name }} (owner of {{ $pet->pet_name }})</p>

<div class="card" style="max-width:480px;">
    <form method="POST" action="{{ route('frontdesk.create_account.store', $pet) }}">
        @csrf
        <label>Full Name</label>
        <input type="text" name="full_name" value="{{ $pet->guest_owner_name }}" required>

        <label>Email Address</label>
        <input type="email" name="email" required>

        <label>Contact Number</label>
        <input type="text" name="contact_number" value="{{ $pet->guest_owner_contact }}">

        <div class="alert alert-success" style="margin-top:16px;">
            A temporary password will be generated and shown here after creating the account — relay it to the client so they can log in and change it.
        </div>

        <button class="btn" style="margin-top:10px;">Create Account</button>
    </form>
</div>
@endsection
