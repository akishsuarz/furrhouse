@extends('layouts.frontdesk-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $a = $payment->appointment;
    $owner = $payment->client->full_name ?? '—';
@endphp

<style>
    @media print { .portal-sidebar, .no-print { display:none !important; } .portal-main { margin:0 !important; padding:0 !important; } }
</style>

<div class="no-print" style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
    <a href="{{ route('frontdesk.payments', ['tab' => 'paid']) }}" class="pill-btn" style="text-decoration:none;">← Back to Online Payments</a>
    <button type="button" class="pill-btn" style="cursor:pointer;" onclick="window.print()">Print</button>
</div>

<div class="panel" style="max-width:720px; background:#fff;">
    <table width="100%" cellspacing="0" cellpadding="0" style="font-family:'DejaVu Sans', Arial, sans-serif; font-size:12px; color:#232323;">
        <tr>
            <td align="center" style="padding-bottom:10px; border-bottom:3px solid #6FA828;">
                <div style="font-size:19px; font-weight:bold; color:#4A7A1E;">FURRHOUSE VETERINARY CLINIC</div>
                <div style="font-size:11px; color:#6b675e; margin-top:2px;">Online Payment Receipt (paid when booking)</div>
            </td>
        </tr>
        <tr>
            <td style="padding-top:12px;">
                <table width="100%" cellspacing="0" cellpadding="3" style="font-size:12px;">
                    <tr>
                        <td width="50%"><strong>Receipt no.:</strong> {{ $payment->receipt_no }}</td>
                        <td width="50%" align="right"><strong>Date paid:</strong> {{ $payment->paid_at ? $payment->paid_at->format('M d, Y g:i A') : '—' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Payment:</strong> {{ $payment->method_label }}</td>
                        <td align="right"><strong>Reference:</strong> {{ $payment->reference_no ?: ($payment->request_ref ?: '—') }}</td>
                    </tr>
                    <tr>
                        <td><strong>Patient:</strong> {{ $a->pet->pet_name ?? '—' }}{{ $a?->pet?->species ? ' (' . $a->pet->species . ')' : '' }}</td>
                        <td align="right"><strong>Owner:</strong> {{ $owner }}</td>
                    </tr>
                    @if($a)
                    <tr>
                        <td colspan="2"><strong>Appointment:</strong> {{ \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') }} at {{ \Carbon\Carbon::parse($a->appointment_time)->format('g:i A') }}</td>
                    </tr>
                    @endif
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding-top:12px;">
                <table width="100%" cellspacing="0" cellpadding="6" style="border-collapse:collapse; font-size:12px;">
                    <tr style="background:#EAF4DE;">
                        <th align="left" style="border:1px solid #D9D6C8;">Service booked</th>
                        <th align="right" style="border:1px solid #D9D6C8;" width="95">Price</th>
                    </tr>
                    @foreach(($a->services ?? []) as $s)
                    <tr>
                        <td style="border:1px solid #D9D6C8;">{{ $s->service_name }}</td>
                        <td align="right" style="border:1px solid #D9D6C8;">{{ $money($s->price) }}</td>
                    </tr>
                    @endforeach
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding-top:10px;">
                <table width="100%" cellspacing="0" cellpadding="3" style="font-size:12px;">
                    <tr>
                        <td align="right" style="border-top:2px solid #6FA828; font-size:14px; color:#4A7A1E;"><strong>Amount paid</strong></td>
                        <td align="right" width="110" style="border-top:2px solid #6FA828; font-size:14px; color:#4A7A1E;"><strong>{{ $money($payment->amount) }}</strong></td>
                    </tr>
                </table>
            </td>
        </tr>
        <tr>
            <td style="padding-top:14px; font-size:11px; color:#6b675e;">
                This amount was paid online when booking and will be deducted from the final bill after the visit.
                @if($payment->verifier) Verified by {{ $payment->verifier->full_name }}. @endif
            </td>
        </tr>
    </table>
</div>
@endsection