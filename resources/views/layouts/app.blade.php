<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Furrhouse Veterinary Clinic Management System</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
<header class="navbar">
    <div class="navbar-brand">Furrhouse VCMS</div>
    <nav>
        @auth
            <span class="welcome-text">Hi, {{ auth()->user()->full_name }} ({{ auth()->user()->role }})</span>

            @if(auth()->user()->role === 'admin')
                <a href="{{ route('admin.dashboard') }}">Dashboard</a>
                <a href="{{ route('admin.inventory') }}">Inventory</a>
                <a href="{{ route('admin.analytics') }}">Analytics</a>
            @elseif(auth()->user()->role === 'vet')
                <a href="{{ route('vet.dashboard') }}">Dashboard</a>
                <a href="{{ route('vet.schedule') }}">My Schedule</a>
                <a href="{{ route('vet.ehr') }}">Medical Records</a>
                <a href="{{ route('vet.inventory') }}">Inventory</a>
            @elseif(auth()->user()->role === 'groomer')
                <a href="{{ route('groomer.schedule') }}">My Schedule</a>
            @elseif(auth()->user()->role === 'frontdesk')
                <a href="{{ route('frontdesk.dashboard') }}">Dashboard</a>
                <a href="{{ route('frontdesk.schedule') }}">Schedule</a>
                <a href="{{ route('frontdesk.checkin') }}">Check-In</a>
                <a href="{{ route('frontdesk.find') }}">Find Pet / Owner</a>
                <a href="{{ route('frontdesk.billing') }}">Billing</a>
            @elseif(auth()->user()->role === 'client')
                <a href="{{ route('client.dashboard') }}">Dashboard</a>
                <a href="{{ route('client.book') }}">Book Appointment</a>
                <a href="{{ route('client.my_pets') }}">My Pet Records</a>
                <a href="{{ route('client.pre_consult') }}">Pre-Consultation</a>
            @endif

            <form method="POST" action="{{ route('logout') }}" style="display:inline;">
                @csrf
                <button type="submit" style="background:none;border:none;color:white;cursor:pointer;margin-left:16px;">Logout</button>
            </form>
        @endauth
    </nav>
</header>
<main class="container">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="alert alert-error">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</main>
<footer class="footer">
    <p>&copy; {{ date('Y') }} Furrhouse Veterinary Clinic Management System</p>
</footer>
@include('partials.portal-extras')
</body>
</html>