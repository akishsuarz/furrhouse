@extends('layouts.app')
@section('content')
<div class="login-wrapper">
    <div class="card">
        <h2>Log In</h2>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}" required>

            <label>Password</label>
            <input type="password" name="password" required>

            <button class="btn" style="margin-top:18px; width:100%;">Log In</button>
        </form>
        <p style="margin-top:14px; font-size:0.9rem;">
            No account yet? <a href="{{ route('register') }}">Register as a client</a>
        </p>
    </div>
</div>
@endsection
