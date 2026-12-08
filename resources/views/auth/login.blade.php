@extends('layouts.auth')
@section('content')
<div class="auth-screen">
    <div class="auth-brand">
        <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse Veterinary Clinic" class="auth-logo">
        <p class="auth-tagline">"Premium care, proven excellence"</p>
        <p class="auth-subtext">Everything your pet needs, in one place.</p>
    </div>

    <div class="auth-form-side">
        <div class="auth-form-wrap">
            <h1>Sign in to your account</h1>

            @if(session('success'))
                <div class="auth-alert-success">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="auth-alert-error">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login') }}">
                @csrf
                <label for="email">Email</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" required>

                <div class="auth-row-between">
                    <label style="white-space:nowrap; cursor:pointer;"><input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }} style="width:18px; height:18px; padding:0; margin:0; flex:none;"> Remember me</label>
                    <a href="{{ route('password.request') }}">Forgot password?</a>
                </div>

                <button type="submit" class="auth-btn-primary">Log in</button>
            </form>

            <div class="auth-divider">or</div>

            <a href="{{ route('register') }}" class="auth-btn-secondary">
                Register as Pet Owner
            </a>

            <p class="auth-footnote">
                Staff accounts are created by the clinic administrator.
            </p>
            <p class="auth-footnote" style="margin-top:6px;">
                <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Terms of Service</a> ·
                <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">Privacy Policy</a>
            </p>
        </div>
    </div>
</div>
@endsection
