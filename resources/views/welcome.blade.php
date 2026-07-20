@extends('layouts.app')
@section('content')
<div class="card" style="text-align:center;">
    <h1>Welcome to Furrhouse Veterinary Clinic</h1>
    <p>A centralized system for records, appointments, billing, and inventory.</p>
    <a href="{{ route('login') }}" class="btn">Log In</a>
    <a href="{{ route('register') }}" class="btn btn-secondary" style="margin-left:10px;">Register</a>
</div>
@endsection
