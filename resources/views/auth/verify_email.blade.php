@extends('layouts.auth')
@section('content')
<div style="min-height:100vh; display:flex; align-items:center; justify-content:center; background:var(--auth-cream); padding:20px;">
    <div style="max-width:420px; width:100%; background:white; border-radius:16px; padding:36px 32px; box-shadow:0 10px 30px rgba(0,0,0,0.08); text-align:center;">
        <img src="{{ asset('images/furrhouse-logo.jpeg') }}" style="width:56px; margin-bottom:16px;">

        <div style="width:56px; height:56px; border-radius:50%; background:var(--leaf-pale); display:flex; align-items:center; justify-content:center; margin:0 auto 16px; font-size:1.6rem;">✉️</div>

        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.3rem; margin:0 0 8px;">Verify your email to continue</h1>
        <p style="color:#6b675e; font-size:0.9rem; margin-bottom:20px;">
            We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Click it to activate your account — you won't be able to book appointments or view records until it's verified.
        </p>

        @if(session('success'))
            <div class="auth-alert-success">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="auth-btn-primary">Resend verification email</button>
        </form>

        <form method="POST" action="{{ route('logout') }}" style="margin-top:12px;">
            @csrf
            <button type="submit" style="background:none; border:none; color:#8a877c; font-size:0.85rem; cursor:pointer; text-decoration:underline;">Log out</button>
        </form>
    </div>
</div>
@endsection
