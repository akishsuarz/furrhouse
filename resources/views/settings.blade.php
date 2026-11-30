@extends($layout)
@section('content')

@php
    $roleLabels = ['client' => 'Pet owner', 'frontdesk' => 'Front desk', 'vet' => 'Veterinarian', 'groomer' => 'Groomer', 'admin' => 'Administrator'];
@endphp

<div style="margin-bottom:16px;">
    <h1 style="font-family:'Fredoka',sans-serif; font-size:1.5rem; margin:0; color:var(--leaf-dark);">⚙ Settings</h1>
    <p style="margin:2px 0 0; color:#6b675e; font-size:0.9rem;">Your account and password.</p>
</div>

<div class="panel" style="max-width:640px;">
    <div class="panel-head"><h2>Your account</h2></div>
    <div style="font-size:0.92rem; line-height:1.9;">
        <div><strong>Name:</strong> {{ $user->full_name }}</div>
        <div><strong>Email:</strong> {{ $user->email }}</div>
        <div><strong>Role:</strong> {{ $roleLabels[$user->role] ?? ucfirst($user->role) }}</div>
    </div>
</div>

<div class="panel" style="max-width:640px;">
    <div class="panel-head"><h2> Change password</h2></div>

    @if(!$codeSent)
        <p style="font-size:0.9rem; color:#4a463d; margin:0 0 12px;">
            To keep your account safe, we first send a 6-digit code to your email
            <strong>{{ $maskedEmail }}</strong>. Then you enter the code and your new password.
        </p>
        <form method="POST" action="{{ route('settings.code') }}">
            @csrf
            <button type="submit" class="confirm-btn" style="width:auto; padding:11px 28px;" {{ $canResend ? '' : 'disabled' }}>
                 Send me a verification code
            </button>
            @unless($canResend)<span style="font-size:0.8rem; color:#8a877c; margin-left:10px;">You can ask again in a minute.</span>@endunless
        </form>
    @else
        <div style="background:#EAF4DE; border-radius:10px; padding:10px 14px; font-size:0.86rem; color:#4A7A1E; margin-bottom:14px;">
            We sent a 6-digit code to <strong>{{ $maskedEmail }}</strong>. It is valid for 10 minutes.
        </div>

        <form method="POST" action="{{ route('settings.password') }}">
            @csrf

            <label style="font-size:0.85rem; font-weight:600; display:block; margin:0 0 4px;">Verification code <span style="color:#c0392b;">*</span></label>
            <input type="text" name="code" inputmode="numeric" maxlength="6" autocomplete="one-time-code" required placeholder="6-digit code"
                   style="width:100%; max-width:240px; padding:10px 12px; border:1.5px solid var(--line); border-radius:8px; font-size:1.1rem; letter-spacing:4px; margin-bottom:14px;">

            <label style="font-size:0.85rem; font-weight:600; display:block; margin:0 0 4px;">New password <span style="color:#c0392b;">*</span></label>
            <input type="password" name="password" minlength="8" required autocomplete="new-password"
                   style="width:100%; max-width:340px; padding:10px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:4px;">
            <div style="font-size:0.74rem; color:#8a877c; margin-bottom:14px;">At least 8 characters.</div>

            <label style="font-size:0.85rem; font-weight:600; display:block; margin:0 0 4px;">Confirm new password <span style="color:#c0392b;">*</span></label>
            <input type="password" name="password_confirmation" minlength="8" required autocomplete="new-password"
                   style="width:100%; max-width:340px; padding:10px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:16px;">

            <button type="submit" class="confirm-btn" style="width:auto; padding:11px 28px;">Change password</button>
        </form>

        <form method="POST" action="{{ route('settings.code') }}" style="margin-top:14px;">
            @csrf
            <button type="submit" class="pill-btn" style="border:none; cursor:pointer;" {{ $canResend ? '' : 'disabled' }}>Send a new code</button>
            @unless($canResend)<span style="font-size:0.78rem; color:#8a877c; margin-left:8px;">You can ask again in a minute.</span>@endunless
        </form>
    @endif
</div>
@endsection