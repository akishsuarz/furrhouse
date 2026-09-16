@extends('layouts.client-portal')
@section('content')

<div class="portal-greeting">
    <h1>Welcome back, {{ explode(' ', auth()->user()->full_name)[0] }}!</h1>
    <p>Overview — Today, {{ now()->format('F j, Y') }}</p>
</div>

<div class="stat-row">
    <div class="stat-card">
        <div class="num">{{ $pets->count() }}</div>
        <div class="label">Registered Pets</div>
    </div>
    <div class="stat-card">
        <div class="num">{{ $upcoming->count() }}</div>
        <div class="label">Appointments</div>
    </div>
    <div class="stat-card alert">
        <div class="num">—<span class="tag">TRACKING SOON</span></div>
        <div class="label">Vaccine Due</div>
    </div>
    <div class="stat-card {{ $unpaidTotal > 0 ? 'alert' : '' }}">
        <div class="num">₱{{ number_format($unpaidTotal, 2) }}<span class="tag">{{ $unpaidTotal > 0 ? 'PENDING' : 'PAID' }}</span></div>
        <div class="label">Unpaid Bill</div>
    </div>
</div>

<div class="portal-grid">
    <div>
        <div class="panel">
            <div class="panel-head">
                <h2>🐾 My Pets</h2>
                <a href="{{ route('client.my_pets') }}" class="pill-btn">+ Add pet</a>
            </div>

            @forelse($pets as $pet)
            <a href="{{ route('client.my_pets') }}" class="pet-card">
                <div class="pet-avatar">🐕</div>
                <div>
                    <div class="pet-name">{{ strtoupper($pet->pet_name) }}</div>
                    <div class="pet-meta">{{ $pet->breed ?: $pet->species }} · {{ $pet->sex }}</div>
                    @if($pet->next_appointment)
                        <div class="pet-next">Next Check Up: {{ \Carbon\Carbon::parse($pet->next_appointment->appointment_date)->format('M d, Y') }}</div>
                    @endif
                </div>
                <div class="chev">›</div>
            </a>
            @empty
                <p style="color:#6b675e; font-size:0.88rem;">No pets registered yet.</p>
            @endforelse
        </div>

        <div class="panel">
            <div class="panel-head">
                <h2>📅 Upcoming Appointment</h2>
                <a href="{{ route('client.book') }}">View all ›</a>
            </div>

            @if($nextAppointment)
            @php $d = \Carbon\Carbon::parse($nextAppointment->appointment_date); @endphp
            <div class="appt-row">
                <div class="appt-date-badge">
                    <div class="mon">{{ strtoupper($d->format('M')) }}</div>
                    <div class="day">{{ $d->format('d') }}</div>
                    <div class="yr">{{ $d->format('Y') }}</div>
                </div>
                <div class="appt-info">
                    <div class="title">{{ $nextAppointment->service_type }} - {{ $nextAppointment->pet->pet_name }}</div>
                    <div class="sub">🕒 {{ \Carbon\Carbon::parse($nextAppointment->appointment_time)->format('g:i A') }}
                        @if($nextAppointment->vet) · 👤 Dr. {{ explode(' ', $nextAppointment->vet->full_name)[1] ?? $nextAppointment->vet->full_name }} @endif
                    </div>
                </div>
            </div>
            @else
                <p style="color:#6b675e; font-size:0.88rem;">No upcoming appointments.</p>
            @endif
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2>Quick Action</h2></div>

            <a href="{{ route('client.book') }}" class="quick-action primary">
                <span class="ic">📅</span>
                <span>BOOK APPOINTMENT<span class="sub">Schedule a clinic visit</span></span>
            </a>
            <a href="{{ route('client.pre_consult') }}" class="quick-action outline">
                <span class="ic">💬</span>
                <span>AI PRE-CONSULTATION<span class="sub">Check pet symptoms</span></span>
            </a>
            <a href="{{ route('client.my_pets') }}" class="quick-action outline">
                <span class="ic">▤</span>
                <span>LOST PET QR<span class="sub">View or download</span></span>
            </a>
            @if($unpaidTotal > 0)
            <a href="#" class="quick-action warn">
                <span class="ic">💳</span>
                <span>PAY PENDING BILL<span class="sub">₱{{ number_format($unpaidTotal, 2) }} due</span></span>
            </a>
            @endif
        </div>
    </div>
</div>
@endsection
