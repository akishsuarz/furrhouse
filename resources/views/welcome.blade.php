@extends('layouts.auth')
@section('content')
<div class="landing-page">
    <nav class="landing-nav">
        <div class="landing-nav-brand">
            <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse">
            Furrhouse Veterinary Clinic
        </div>
        <div class="landing-nav-links">
            <a href="{{ route('login') }}" class="nav-login">Log in</a>
            <a href="{{ route('register') }}" class="nav-register">Register</a>
        </div>
    </nav>

    <div class="landing-hero">
        <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="" class="landing-hero-logo">
        <h1>Everything your pet needs, <span class="accent">in one place.</span></h1>
        <p class="lede">"Premium care, proven excellence"</p>
        <div class="landing-hero-actions">
            <a href="{{ route('register') }}" class="btn-hero-primary">Register your pet</a>
            <a href="{{ route('login') }}" class="btn-hero-secondary">Log in</a>
        </div>
    </div>

    <div class="landing-strip">
        <div class="landing-strip-item">
            <div class="emoji">📅</div>
            <h3>Book appointments</h3>
            <p>Schedule visits online, anytime.</p>
        </div>
        <div class="landing-strip-item">
            <div class="emoji">🩺</div>
            <h3>Track records</h3>
            <p>See your pet's history and prescriptions.</p>
        </div>
        <div class="landing-strip-item">
            <div class="emoji">🐾</div>
            <h3>QR pet tag</h3>
            <p>Help a lost pet find its way home.</p>
        </div>
    </div>
</div>
@endsection
