<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Furrhouse Veterinary Clinic — Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/client-portal.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-portal.css') }}">
</head>
<body>
<div class="portal">
    <aside class="portal-sidebar">
        <div class="portal-logo">
            <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse">
        </div>

        <nav class="portal-nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}"><span class="ic">▦</span> Dashboard</a>
            <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'active' : '' }}"><span class="ic">👥</span> User Management</a>
            <a href="{{ route('admin.schedule') }}" class="{{ request()->routeIs('admin.schedule') ? 'active' : '' }}"><span class="ic">📋</span> Schedule</a>
            <a href="{{ route('admin.rfid_checkin') }}" class="{{ request()->routeIs('admin.rfid_checkin') ? 'active' : '' }}"><span class="ic">▤</span> RFID Check-In</a>
            <a href="{{ route('admin.records') }}" class="{{ request()->routeIs('admin.records') ? 'active' : '' }}"><span class="ic">📁</span> Records</a>
            <a href="{{ route('admin.billing') }}" class="{{ request()->routeIs('admin.billing') ? 'active' : '' }}"><span class="ic">💳</span> Billing</a>
            <a href="{{ route('admin.inventory') }}" class="{{ request()->routeIs('admin.inventory') ? 'active' : '' }}"><span class="ic">📦</span> Inventory</a>
            <a href="{{ route('admin.analytics') }}" class="{{ request()->routeIs('admin.analytics') ? 'active' : '' }}"><span class="ic">📈</span> Analytics</a>
            <a href="#"><span class="ic">⚙</span> Settings</a>
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="portal-user">
            @csrf
            <div class="portal-user-avatar">👤</div>
            <div>
                <div class="portal-user-name">{{ auth()->user()->full_name }}</div>
                <button type="submit" class="portal-user-role">Administrator · Log out</button>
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
