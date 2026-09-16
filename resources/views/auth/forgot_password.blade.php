@extends('layouts.auth')
@section('content')
<div class="auth-screen">
    <div class="auth-brand">
        <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse Veterinary Clinic" class="auth-logo">
        <p class="auth-tagline">"Premium care, proven excellence"</p>
    </div>

    <div class="auth-form-side">
        <div class="auth-form-wrap">

            @if(session('sent'))
                {{-- Step 2: check your email --}}
                <div style="text-align:center;">
                    <div style="width:56px; height:56px; border-radius:50%; background:var(--leaf-pale); display:flex; align-items:center; justify-content:center; margin:0 auto 14px; font-size:1.6rem;">✉️</div>
                    <p style="font-size:0.72rem; font-weight:700; color:var(--leaf-dark); letter-spacing:0.5px;">STEP 2 OF 3</p>
                    <h1 style="margin-bottom:6px;">Check your email</h1>
                    <p style="font-size:0.88rem; color:#6b675e; margin-bottom:20px;">
                        We sent a password reset link to<br>
                        <strong>{{ Str::mask(session('email'), '*', 2, strpos(session('email'), '@') - 2) }}</strong>. Click the link in the email to continue.
                    </p>
                </div>

                <div style="background:var(--leaf-pale); border-radius:8px; padding:12px 14px; font-size:0.85rem; margin-bottom:12px;">
                    ⏱ The link expires in 15 minutes.
                </div>

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <input type="hidden" name="email" value="{{ session('email') }}">
                    <button type="submit" class="auth-btn-secondary" style="width:100%;">✉️ Resend Email</button>
                </form>

                <p class="auth-footnote">
                    Didn't receive it? Check your spam folder or contact the clinic admin.
                </p>
            @else
                {{-- Step 1: enter email --}}
                <div style="text-align:center;">
                    <div style="width:44px; height:44px; border-radius:50%; background:var(--leaf); color:white; display:flex; align-items:center; justify-content:center; margin:0 auto 12px; font-weight:700;">1</div>
                    <p style="font-size:0.72rem; font-weight:700; color:var(--leaf-dark); letter-spacing:0.5px;">STEP 1 OF 3</p>
                    <h1 style="margin-bottom:6px;">Forgot your password?</h1>
                    <p style="font-size:0.88rem; color:#6b675e; margin-bottom:20px;">
                        Enter the email address associated with your Furrhouse account. We'll send you a reset link.
                    </p>
                </div>

                @if($errors->any())
                    <div class="auth-alert-error">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required autofocus placeholder="jadedelosreyes@gmail.com">
                    <button type="submit" class="auth-btn-primary">Send the reset link</button>
                </form>

                <p class="auth-footnote">
                    Remembered? <a href="{{ route('login') }}">Back to Login</a>
                </p>
            @endif
        </div>
    </div>
</div>
@endsection
