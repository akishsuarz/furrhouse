<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Furrhouse Veterinary Clinic</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/client-portal.css') }}">
</head>
<body>
<div class="portal">
    <aside class="portal-sidebar">
        <div class="portal-logo">
            <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse">
        </div>

        <nav class="portal-nav">
            <a href="{{ route('client.dashboard') }}" class="{{ request()->routeIs('client.dashboard') ? 'active' : '' }}">
                <span class="ic">▦</span> Dashboard
            </a>
            <a href="{{ route('client.my_pets') }}" class="{{ request()->routeIs('client.my_pets') ? 'active' : '' }}">
                <span class="ic">🐾</span> My Pets
            </a>
            <a href="{{ route('client.book') }}" class="{{ request()->routeIs('client.book*') ? 'active' : '' }}">
                <span class="ic">📋</span> Appointments
            </a>
            <a href="{{ route('client.pre_consult') }}" class="{{ request()->routeIs('client.pre_consult*') ? 'active' : '' }}">
                <span class="ic">💬</span> AI Assistant
            </a>
            <a href="#"><span class="ic">📄</span> Health Records</a>
            <a href="{{ route('client.qr_code') }}" class="{{ request()->routeIs('client.qr_code') ? 'active' : '' }}"><span class="ic">▤</span> QR Code</a>
            <a href="#"><span class="ic">💳</span> Billing</a>
            <a href="#"><span class="ic">🔔</span> Notifications</a>
            <a href="#"><span class="ic">⚙</span> Settings</a>
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="portal-user">
            @csrf
            <div class="portal-user-avatar">👤</div>
            <div>
                <div class="portal-user-name">{{ auth()->user()->full_name }}</div>
                <button type="submit" class="portal-user-role">Client · Log out</button>
            </div>
        </form>
    </aside>

    <main class="portal-main">
        @if(session('success'))
            <div class="portal-alert-success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="portal-alert-error">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>
