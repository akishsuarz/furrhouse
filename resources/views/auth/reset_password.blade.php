@extends('layouts.auth')
@section('content')
<div class="auth-screen">
    <div class="auth-brand">
        <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse Veterinary Clinic" class="auth-logo">
        <p class="auth-tagline">"Premium care, proven excellence"</p>
    </div>

    <div class="auth-form-side">
        <div class="auth-form-wrap">
            <div style="text-align:center;">
                <div style="width:44px; height:44px; border-radius:50%; background:var(--leaf); color:white; display:flex; align-items:center; justify-content:center; margin:0 auto 12px; font-weight:700;">3</div>
                <p style="font-size:0.72rem; font-weight:700; color:var(--leaf-dark); letter-spacing:0.5px;">STEP 3 OF 3</p>
                <h1 style="margin-bottom:6px;">Reset your password</h1>
                <p style="font-size:0.88rem; color:#6b675e; margin-bottom:20px;">
                    Create a strong new password for your account. Must be at least 8 characters.
                </p>
            </div>

            @if($errors->any())
                <div class="auth-alert-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('password.update') }}" id="resetForm">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">

                <label for="password">New password</label>
                <input type="password" id="password" name="password" required minlength="8">

                <label for="password_confirmation">Confirm password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8">

                <div style="display:flex; gap:5px; margin-top:12px;">
                    <div class="strength-bar" id="bar1"></div>
                    <div class="strength-bar" id="bar2"></div>
                    <div class="strength-bar" id="bar3"></div>
                </div>
                <p id="strengthLabel" style="font-size:0.8rem; color:#8a877c; margin-top:6px;">&nbsp;</p>

                <button type="submit" class="auth-btn-primary">Reset Password</button>
            </form>

            <p class="auth-footnote">You'll be redirected to login after a successful reset.</p>
        </div>
    </div>
</div>

<style>
.strength-bar { flex:1; height:5px; border-radius:3px; background:var(--auth-line); }
.strength-bar.on-weak { background:#C0432E; }
.strength-bar.on-medium { background:#E8B923; }
.strength-bar.on-strong { background:var(--leaf); }
</style>

<script>
const pwInput = document.getElementById('password');
const bars = [document.getElementById('bar1'), document.getElementById('bar2'), document.getElementById('bar3')];
const label = document.getElementById('strengthLabel');

pwInput.addEventListener('input', () => {
    const val = pwInput.value;
    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val) && /[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val) && /[^A-Za-z0-9]/.test(val)) score++;

    bars.forEach(b => b.className = 'strength-bar');
    const level = ['on-weak', 'on-medium', 'on-strong'][Math.max(score - 1, 0)];
    const labels = ['Weak password', 'Medium password', 'Strong password'];

    if (val.length === 0) {
        label.textContent = '\u00A0';
        return;
    }
    for (let i = 0; i < score; i++) bars[i].classList.add(level);
    label.textContent = labels[Math.max(score - 1, 0)];
    label.style.color = score >= 3 ? '#4A7A1E' : (score === 2 ? '#B8860B' : '#A23A2C');
});
</script>
@endsection
