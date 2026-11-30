@extends('layouts.client-portal')
@section('content')

@if($attempt < 8)
    <meta http-equiv="refresh" content="3;url={{ $checkUrl }}">
@endif

<div class="portal-greeting">
    <h1>Checking your payment…</h1>
    <p>We are asking Maya whether the payment went through.</p>
</div>

<div class="panel" style="max-width:520px; text-align:center;">
    @if($attempt < 8)
        <div style="font-size:2.4rem;"></div>
        <p style="font-size:0.95rem; color:#4a463d; margin:8px 0 4px;">Please wait a few seconds. This page refreshes by itself.</p>
        <p style="font-size:0.8rem; color:#8a877c; margin:0;">Check {{ $attempt }} of 8</p>
    @else
        <div style="font-size:2.4rem;"></div>
        <p style="font-size:0.95rem; color:#4a463d; margin:8px 0;">Maya has not reported a result yet. If you completed the payment, check again in a moment.</p>
        <a href="{{ route('client.online.return', ['payment' => $payment]) }}" class="confirm-btn" style="display:inline-block; text-decoration:none; width:auto; padding:10px 26px;">Check again</a>
    @endif

    <div style="margin-top:16px;">
        <a href="{{ $backUrl }}" class="pill-btn" style="text-decoration:none;">← Back</a>
    </div>
</div>
@endsection