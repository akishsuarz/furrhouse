@extends('layouts.client-portal')
@section('content')

@php
    $payment = $appointment->payment;
    $status = $payment->status ?? 'pending';
    $amount = $payment ? $payment->amount : $appointment->total_amount;
    $hasQr = file_exists(public_path('images/gcash-qr.png'));
    $statusColors = ['pending' => '#b7791f', 'submitted' => '#2a5d8a', 'paid' => '#4a7a1e', 'rejected' => '#b04a3a'];

    // Where the back button goes: the page the client came from.
    if (request('from') === 'notifications') {
        $backUrl = route('client.notifications');
        $backLabel = 'Back to Notifications';
    } else {
        $backUrl = route('client.dashboard');
        $backLabel = 'Back to Dashboard';
    }
@endphp

<div style="margin-bottom:12px;">
    <a href="{{ $backUrl }}" class="pill-btn" style="text-decoration:none;">← {{ $backLabel }}</a>
</div>

@if($appointment->is_emergency)
<div style="background:#FBEAE7; border:1px solid #E8B9B1; color:#8E2F22; border-radius:10px; padding:12px 16px; margin-bottom:14px; font-size:0.9rem;">
    <strong>Emergency (ER) visit.</strong> Please arrive within 2 hours{{ $appointment->arrive_by ? ' — by ' . $appointment->arrive_by->format('g:i A') : '' }}. Treatment is billed separately at the clinic.
</div>
@endif

@php $rsBlock = app(\App\Services\RescheduleService::class)->clientBlockReason($appointment); @endphp
@if($rsBlock === null)
    <div style="margin-bottom:14px;">
        <a href="{{ route('client.reschedule', $appointment) }}" class="pill-btn" style="text-decoration:none;">Need another date? Reschedule</a>
    </div>
@endif

<div class="portal-greeting">
    <h1>Payment</h1>
    <p>
        {{ $appointment->pet->pet_name }} ·
        {{ \Carbon\Carbon::parse($appointment->appointment_date)->format('M d, Y') }} at
        {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('g:i A') }}
    </p>
</div>

<div class="portal-grid">
    <div class="panel">
        <div class="panel-head"><h2>Order Summary</h2></div>

        @foreach($appointment->services as $s)
            <div class="summary-row"><span>{{ $s->service_name }}</span><strong>₱{{ number_format($s->price, 2) }}</strong></div>
        @endforeach

        <div class="summary-row"><span>Total time</span><strong>{{ $appointment->total_duration }} min</strong></div>
        <div class="summary-row"><span>Payment method</span><strong>{{ in_array($status, ['paid', 'submitted']) && $payment ? $payment->method_label : 'Online payment' }}</strong></div>
        <div class="summary-row">
            <span>Payment status</span>
            <strong style="color:{{ $statusColors[$status] ?? '#6b675e' }};">{{ $payment ? $payment->status_label : 'Awaiting payment' }}</strong>
        </div>
        <div class="summary-row">
            <span>Appointment</span>
            <strong>{{ $appointment->status === 'confirmed' ? 'Booked' : ucfirst(str_replace('_', ' ', $appointment->status)) }}</strong>
        </div>
        @if($payment && $payment->reference_no)
            <div class="summary-row"><span>Reference</span><strong>{{ $payment->reference_no }}</strong></div>
        @endif
        <div class="summary-total"><span>Total to pay</span><span>₱{{ number_format($amount, 2) }}</span></div>
    </div>

    <div class="panel">
        @if($status === 'paid')
            <div class="panel-head"><h2>Payment received</h2></div>
            <div style="background:var(--leaf-pale); border-radius:10px; padding:14px 16px; font-size:0.9rem; color:var(--leaf-dark);">
                Your payment was confirmed and the transaction was successful. <strong>Your appointment is now booked.</strong>
                We'll see you and {{ $appointment->pet->pet_name }} on
                {{ \Carbon\Carbon::parse($appointment->appointment_date)->format('M d, Y') }}.
            </div>

        @elseif($status === 'submitted')
            <div class="panel-head"><h2>Waiting for verification</h2></div>
            <div style="background:#EAF1F8; border-radius:10px; padding:14px 16px; font-size:0.9rem; color:#2a5d8a;">
                We received your GCash reference number. The front desk is checking your payment, and we'll notify you
                (in the Notifications page and by email) as soon as it is verified.
            </div>
            @if($payment->proof_url)
                <p style="font-size:0.8rem; color:#6b675e; margin-top:12px;">Screenshot attached ✓</p>
            @endif

        @else
            <div class="panel-head"><h2>Pay online</h2></div>

            @if($status === 'rejected')
                <div style="background:#FBEAE7; color:#8E2F22; border:1px solid #E8B9B1; border-radius:10px; padding:12px 14px; font-size:0.85rem; margin-bottom:12px;">
                    <strong>The last payment did not go through.</strong><br>
                    {{ $payment->rejection_reason }}<br>
                    Please try again.
                </div>
            @endif

            @include('client._online_pay', [
                'startUrl' => route('client.online.booking', $appointment),
                'amount' => $amount,
                'manualAction' => route('client.payment.submit', $appointment),
                'hasQr' => $hasQr,
            ])
        @endif
    </div>
</div>
@endsection