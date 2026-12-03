<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Furrhouse Veterinary Clinic')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/client-portal.css') }}?v={{ @filemtime(public_path('css/client-portal.css')) }}">
</head>
<body>
@php
    $unreadNotifications = auth()->user()->unreadNotifications()->count();

    // Finalized bills the pet owner still has to pay.
    $billsToPay = \App\Models\Billing::visibleToOwner()
        ->where('client_id', auth()->id())
        ->where('payment_status', 'unpaid')
        ->count();

    // Unread vaccination reminders pop up on the dashboard (right after logging in).
    $vxAlerts = request()->routeIs('client.dashboard')
        ? auth()->user()->unreadNotifications()->latest()->limit(20)->get()
            ->filter(fn ($n) => in_array($n->data['type'] ?? '', ['vaccination_declined', 'vaccination_reminder'], true))
            ->take(5)->values()
        : collect();
@endphp
<div class="portal">
    <aside class="portal-sidebar">
        <div class="portal-logo">
            <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse">
        </div>

        <nav class="portal-nav">
            <a href="{{ route('client.dashboard') }}" class="{{ request()->routeIs('client.dashboard') ? 'active' : '' }}">
                <span class="ic"></span> Dashboard
            </a>
            <a href="{{ route('client.my_pets') }}" class="{{ request()->routeIs('client.my_pets') || request()->routeIs('client.pet.show') ? 'active' : '' }}">
                <span class="ic"></span> My Pet Records
            </a>
            <a href="{{ route('client.book') }}" class="{{ request()->routeIs('client.book*') || request()->routeIs('client.payment*') ? 'active' : '' }}">
                <span class="ic"></span> Appointments
            </a>

            <a href="{{ route('client.appointments') }}" class="{{ request()->routeIs('client.appointments') || request()->routeIs('client.reschedule*') ? 'active' : '' }}">
                <span class="ic"></span> My Appointments
            </a>

            <a href="{{ route('client.pre_consult') }}" class="{{ request()->routeIs('client.pre_consult*') ? 'active' : '' }}">
                <span class="ic"></span> AI Assistant
            </a>
            <a href="{{ route('client.qr_code') }}" class="{{ request()->routeIs('client.qr_code') ? 'active' : '' }}"><span class="ic"></span> QR Code</a>
            <a href="{{ route('client.payments') }}" class="{{ request()->routeIs('client.payments') || request()->routeIs('client.bills.*') || request()->routeIs('client.receipts.*') ? 'active' : '' }}">
                <span class="ic"></span> Payments &amp; Receipts
                @if($billsToPay > 0)
                    <span style="background:#c0392b; color:#fff; border-radius:999px; padding:1px 8px; font-size:0.68rem; font-weight:700; margin-left:6px;">{{ $billsToPay }}</span>
                @endif
            </a>
            <a href="{{ route('client.notifications') }}" class="{{ request()->routeIs('client.notifications') ? 'active' : '' }}">
                <span class="ic"></span> Notifications
                @if($unreadNotifications > 0)
                    <span style="background:#c0392b; color:#fff; border-radius:999px; padding:1px 8px; font-size:0.68rem; font-weight:700; margin-left:6px;">{{ $unreadNotifications }}</span>
                @endif
            </a>
            <a href="{{ route('settings') }}" class="{{ request()->routeIs('settings*') ? 'active' : '' }}"><span class="ic"></span> Settings</a>
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="portal-user">
            @csrf
            <div class="portal-user-avatar"></div>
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

{{-- Vaccination reminder pop-up --}}
@if($vxAlerts->isNotEmpty())
<div id="vxPopup" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.45); align-items:center; justify-content:center; z-index:100; padding:16px;">
    <div style="background:#fff; border-radius:16px; padding:24px; width:100%; max-width:430px; max-height:90vh; overflow:auto; box-shadow:0 12px 40px rgba(0,0,0,0.25);">
        <div style="font-size:2rem; text-align:center;"></div>
        <h2 style="text-align:center; margin:4px 0 4px; font-family:'Fredoka',sans-serif; color:var(--leaf-dark);">Vaccination reminder</h2>
        <p style="text-align:center; font-size:0.82rem; color:#8a877c; margin:0 0 14px;">Vaccines keep your pet safe from serious illness.</p>

        @foreach($vxAlerts as $n)
            <div style="background:#FFFCF3; border:1px solid #E6D3A8; border-radius:10px; padding:10px 12px; margin-bottom:8px; font-size:0.86rem;">
                <strong>{{ $n->data['title'] ?? 'Vaccination reminder' }}</strong>
                <div style="color:#4a463d; margin-top:2px;">{{ $n->data['message'] ?? '' }}</div>
                @if(!empty($n->data['url']))
                    <a href="{{ url($n->data['url']) }}" class="pill-btn" style="margin-top:6px; display:inline-block; text-decoration:none;">Book vaccination</a>
                @endif
            </div>
        @endforeach

        <div style="display:flex; gap:8px; margin-top:14px;">
            <button type="button" id="vxLater" class="pill-btn" style="flex:1; cursor:pointer;">Remind me later</button>
            <button type="button" id="vxDismiss" class="confirm-btn" style="flex:1; margin:0;">Got it, dismiss</button>
        </div>
    </div>
</div>

<script>
(function () {
    const popup = document.getElementById('vxPopup');
    if (!popup) return;
    popup.style.display = 'flex';

    // "Remind me later": it shows again the next time the dashboard opens.
    document.getElementById('vxLater').addEventListener('click', () => { popup.style.display = 'none'; });

    // "Got it": mark the vaccination reminders as read.
    document.getElementById('vxDismiss').addEventListener('click', () => {
        fetch(@json(route('client.notifications.vaccination.dismiss')), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' },
        }).finally(() => { popup.style.display = 'none'; });
    });
})();
</script>
@endif
@include('partials.portal-extras')
</body>
</html>