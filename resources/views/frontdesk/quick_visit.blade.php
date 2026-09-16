@extends('layouts.app')
@section('content')
<h1>Quick Visit (Walk-In)</h1>
<p style="color:var(--muted);">For visitors without a Furrhouse account. This creates a lightweight record so their history is saved for next time.</p>

<div class="card" style="max-width:600px;">
    <form method="POST" action="{{ route('frontdesk.quick_visit.store') }}">
        @csrf
        <h3>Owner</h3>
        <label>Full Name</label>
        <input type="text" name="guest_owner_name" required>

        <label>Contact Number</label>
        <input type="text" name="guest_owner_contact">

        <h3 style="margin-top:20px;">Pet</h3>
        <label>Pet Name</label>
        <input type="text" name="pet_name" required>

        <label>Species</label>
        <select name="species" required>
            <option value="Dog">Dog</option>
            <option value="Cat">Cat</option>
            <option value="Rabbit">Rabbit</option>
            <option value="Guinea Pig">Guinea Pig</option>
            <option value="Hamster">Hamster</option>
            <option value="Bird">Bird</option>
            <option value="Other">Other</option>
        </select>

        <h3 style="margin-top:20px;">Visit</h3>
        <label>Service Type</label>
        <input type="text" name="service_type" placeholder="e.g. Checkup, Vaccination" required>

        <label>Service Fee</label>
        <input type="number" step="0.01" name="service_fee" min="0" required>

        <label>Medicine Fee (if any)</label>
        <input type="number" step="0.01" name="medicine_fee" min="0" value="0">

        <label>Notes</label>
        <textarea name="notes" rows="2"></textarea>

        <div class="alert alert-success" style="margin-top:16px;">
            This visitor won't have website login access, but their pet's record will be saved and searchable in Admin → Records if they return.
        </div>

        <button class="btn" style="margin-top:10px;">Record Visit</button>
    </form>
</div>
@endsection
