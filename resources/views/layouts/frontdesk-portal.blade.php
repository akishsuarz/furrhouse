<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Furrhouse Veterinary Clinic — Front Desk')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/client-portal.css') }}?v={{ @filemtime(public_path('css/client-portal.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/admin-portal.css') }}?v={{ @filemtime(public_path('css/admin-portal.css')) }}">
</head>
<body>
@php
    $paymentsToVerify = \App\Models\Payment::where('status', 'submitted')->count();

    $pendingReschedules = \App\Models\RescheduleRequest::where('status', 'pending')->count();

    // Upcoming appointments that still need a vet or a groomer.
    $needsDoctorCount = \App\Models\Appointment::whereDate('appointment_date', '>=', today())
        ->whereNotIn('status', ['completed', 'cancelled', 'no_show'])
        ->where(function ($q) {
            $q->where(fn ($x) => $x->where('needs_vet', true)->whereNull('vet_id'))
              ->orWhere(fn ($x) => $x->where('needs_groomer', true)->whereNull('groomer_id'));
        })
        ->count();
@endphp
<div class="portal">
    <aside class="portal-sidebar">
        <div class="portal-logo">
            <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse">
        </div>

        <nav class="portal-nav">
            <a href="{{ route('frontdesk.dashboard') }}" class="{{ request()->routeIs('frontdesk.dashboard') ? 'active' : '' }}"><span class="ic"></span> Dashboard</a>
            <a href="{{ route('frontdesk.schedule') }}" class="{{ request()->routeIs('frontdesk.schedule*') ? 'active' : '' }}">
                <span class="ic"></span> Schedule
                @if($needsDoctorCount > 0)
                    <span style="background:#c0392b; color:#fff; border-radius:999px; padding:1px 8px; font-size:0.68rem; font-weight:700; margin-left:6px;">{{ $needsDoctorCount }}</span>
                @endif
            </a>

<a href="{{ route('frontdesk.reschedules') }}" class="{{ request()->routeIs('frontdesk.reschedules*') ? 'active' : '' }}">
                <span class="ic"></span> Reschedules
                @if($pendingReschedules > 0)
                    <span style="background:#c0392b; color:#fff; border-radius:999px; padding:1px 8px; font-size:0.68rem; font-weight:700; margin-left:6px;">{{ $pendingReschedules }}</span>
                @endif
            </a>

            <a href="{{ route('frontdesk.quick_visit') }}" class="{{ request()->routeIs('frontdesk.quick_visit') || request()->routeIs('frontdesk.create_account*') ? 'active' : '' }}"><span class="ic"></span> Registration</a>
            <a href="{{ route('frontdesk.find') }}" class="{{ request()->routeIs('frontdesk.find*') ? 'active' : '' }}"><span class="ic"></span> Find Pet / Owner</a>
            <a href="{{ route('frontdesk.book') }}" class="{{ request()->routeIs('frontdesk.book*') ? 'active' : '' }}"><span class="ic"></span> Book Appointment</a>
            <a href="{{ route('frontdesk.checkin') }}" class="{{ request()->routeIs('frontdesk.checkin') ? 'active' : '' }}"><span class="ic"></span> RFID Check-In</a>
            <a href="{{ route('frontdesk.billing') }}" class="{{ request()->routeIs('frontdesk.billing') || request()->routeIs('frontdesk.bill.*') ? 'active' : '' }}"><span class="ic"></span> Billing</a>
                        <a href="{{ route('frontdesk.receipts') }}" class="{{ request()->routeIs('frontdesk.receipts*') ? 'active' : '' }}"><span class="ic"></span> Receipts</a>
            <a href="{{ route('frontdesk.payments') }}" class="{{ request()->routeIs('frontdesk.payments*') ? 'active' : '' }}">
                <span class="ic"></span> Payments
                @if($paymentsToVerify > 0)
                    <span style="background:#c0392b; color:#fff; border-radius:999px; padding:1px 8px; font-size:0.68rem; font-weight:700; margin-left:6px;">{{ $paymentsToVerify }}</span>
                @endif
            </a>
            <a href="{{ route('settings') }}" class="{{ request()->routeIs('settings*') ? 'active' : '' }}"><span class="ic"></span> Settings</a>
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="portal-user">
            @csrf
            <div class="portal-user-avatar"></div>
            <div>
                <div class="portal-user-name">{{ auth()->user()->full_name }}</div>
                <button type="submit" class="portal-user-role">Front Desk · Log out</button>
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