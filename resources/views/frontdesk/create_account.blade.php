@extends('layouts.frontdesk-portal')
@section('content')

@php
    // Where the back button goes: the front desk page we came from, otherwise Registration.
    $from = (string) request('back');
    $cameFromPage = str_starts_with($from, '/frontdesk/');
    $backUrl = $cameFromPage ? url($from) : route('frontdesk.quick_visit');
    $backLabel = $cameFromPage ? 'Back' : 'Back to Registration';
@endphp

<style>
    .req { color:#c0392b; font-weight:700; }
</style>

<div style="margin-bottom:12px;">
    <a href="{{ $backUrl }}" class="pill-btn" style="text-decoration:none;">← {{ $backLabel }}</a>
</div>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Create Website Account</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">For {{ $pet->guest_owner_full_name }} (owner of {{ $pet->pet_name }})</p>
    </div>
</div>

<div class="panel" style="max-width:480px;">
    <p style="font-size:0.75rem; color:#8a877c; margin:0 0 4px;"><span class="req">*</span> Required field</p>

    <form method="POST" action="{{ route('frontdesk.create_account.store', $pet) }}">
        @csrf
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0 12px;">
            <div>
                <label style="font-size:0.85rem; font-weight:600; display:block; margin:10px 0 4px;">Last Name <span class="req">*</span></label>
                <input type="text" name="last_name" value="{{ old('last_name', $pet->guest_owner_last_name) }}" maxlength="50" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px;">
            </div>
            <div>
                <label style="font-size:0.85rem; font-weight:600; display:block; margin:10px 0 4px;">First Name <span class="req">*</span></label>
                <input type="text" name="first_name" value="{{ old('first_name', $pet->guest_owner_first_name) }}" maxlength="50" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px;">
            </div>
            <div>
                <label style="font-size:0.85rem; font-weight:600; display:block; margin:10px 0 4px;">Middle Name</label>
                <input type="text" name="middle_name" value="{{ old('middle_name', $pet->guest_owner_middle_name) }}" maxlength="50" placeholder="Optional" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px;">
            </div>
        </div>

        <label style="font-size:0.85rem; font-weight:600; display:block; margin:10px 0 4px;">Email Address <span class="req">*</span></label>
        <input type="email" name="email" value="{{ old('email') }}" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px;">

        <label style="font-size:0.85rem; font-weight:600; display:block; margin:10px 0 4px;">Contact Number</label>
        <input type="text" name="contact_number" value="{{ old('contact_number', $pet->guest_owner_contact) }}" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px;">

        <div class="portal-alert-success" style="margin-top:16px;">
            A temporary password will be generated and shown here after creating the account — relay it to the client so they can log in and change it.
        </div>

        <button class="confirm-btn">Create Account</button>
    </form>
</div>
@endsection