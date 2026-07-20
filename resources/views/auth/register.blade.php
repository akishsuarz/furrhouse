@extends('layouts.app')
@section('content')
<div class="card" style="max-width:600px; margin:0 auto;">
    <h2>Client & Pet Registration</h2>
    <p style="color:var(--muted); font-size:0.9rem;">
        This digital form replaces the clinic's paper-based registration process.
    </p>

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <h3>Owner Details</h3>
        <label>Full Name *</label>
        <input type="text" name="full_name" value="{{ old('full_name') }}" required>

        <label>Email *</label>
        <input type="email" name="email" value="{{ old('email') }}" required>

        <label>Password *</label>
        <input type="password" name="password" required minlength="6">

        <label>Contact Number</label>
        <input type="text" name="contact_number" value="{{ old('contact_number') }}">

        <label>Address</label>
        <input type="text" name="address" value="{{ old('address') }}">

        <h3 style="margin-top:24px;">Pet Details</h3>
        <label>Pet Name *</label>
        <input type="text" name="pet_name" value="{{ old('pet_name') }}" required>

        <label>Species</label>
        <input type="text" name="species" placeholder="e.g. Dog, Cat" value="{{ old('species') }}">

        <label>Breed</label>
        <input type="text" name="breed" value="{{ old('breed') }}">

        <label>Sex</label>
        <select name="sex">
            <option value="Male">Male</option>
            <option value="Female">Female</option>
        </select>

        <label>Birthdate</label>
        <input type="date" name="birthdate" value="{{ old('birthdate') }}">

        <button class="btn" style="margin-top:20px; width:100%;">Register</button>
    </form>

    <p style="margin-top:14px; font-size:0.9rem;">
        Already have an account? <a href="{{ route('login') }}">Log in</a>
    </p>
</div>
@endsection
