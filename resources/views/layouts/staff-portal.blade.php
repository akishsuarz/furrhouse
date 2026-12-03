<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Furrhouse Veterinary Clinic — ' . (auth()->user()->role === 'vet' ? 'Veterinarian' : 'Groomer'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/client-portal.css') }}?v={{ @filemtime(public_path('css/client-portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-portal.css') }}?v={{ @filemtime(public_path('css/admin-portal.css')) }}">
</head>
<body>
@php
    $role = auth()->user()->role;

    // Vets see how many emergency visits are still waiting for a vet.
    $erWaiting = $role === 'vet'
        ? \App\Models\Appointment::where('is_emergency', true)
            ->whereNull('vet_id')
            ->whereNotIn('status', ['completed', 'cancelled', 'no_show'])
            ->count()
        : 0;
@endphp
<div class="portal">
    <aside class="portal-sidebar">
        <div class="portal-logo">
            <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse">
        </div>

        <nav class="portal-nav">
            @if($role === 'vet')
                <a href="{{ route('vet.dashboard') }}" class="{{ request()->routeIs('vet.dashboard') ? 'active' : '' }}"><span class="ic"></span> Dashboard</a>
                <a href="{{ route('vet.schedule') }}" class="{{ request()->routeIs('vet.schedule*') ? 'active' : '' }}">
                    <span class="ic"></span> My Schedule
                    @if($erWaiting > 0)
                        <span style="background:#c0392b; color:#fff; border-radius:999px; padding:1px 8px; font-size:0.68rem; font-weight:700; margin-left:6px;" title="Emergency visits waiting for a vet"> {{ $erWaiting }}</span>
                    @endif
                </a>
                <a href="{{ route('vet.ehr') }}" class="{{ request()->routeIs('vet.ehr*') || request()->routeIs('vet.patient*') || request()->routeIs('vet.consultation*') ? 'active' : '' }}"><span class="ic"></span> Patient Records</a>
                <a href="{{ route('vet.inventory') }}" class="{{ request()->routeIs('vet.inventory*') ? 'active' : '' }}"><span class="ic"></span> Inventory</a>
            @else
                <a href="{{ route('groomer.dashboard') }}" class="{{ request()->routeIs('groomer.dashboard') ? 'active' : '' }}"><span class="ic"></span> Dashboard</a>
                <a href="{{ route('groomer.schedule') }}" class="{{ request()->routeIs('groomer.schedule*') ? 'active' : '' }}"><span class="ic"></span> My Schedule</a>
            @endif
            <a href="{{ route('settings') }}" class="{{ request()->routeIs('settings*') ? 'active' : '' }}"><span class="ic"></span> Settings</a>
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="portal-user">
            @csrf
            <div class="portal-user-avatar"></div>
            <div>
                <div class="portal-user-name">{{ $role === 'vet' ? 'Dr. ' : '' }}{{ auth()->user()->full_name }}</div>
                <button type="submit" class="portal-user-role">{{ $role === 'vet' ? 'Veterinarian' : 'Groomer' }} · Log out</button>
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
@include('partials.portal-extras')
</body>
</html>