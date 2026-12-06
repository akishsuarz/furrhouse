@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $paidNow = max(0, $bill->total_amount - $bill->prepaid_amount);
    $ownerName = $bill->client->full_name ?? ($bill->pet->owner_name ?? '—');
@endphp

<table width="100%" cellspacing="0" cellpadding="0" style="font-family:'DejaVu Sans', Arial, sans-serif; font-size:12px; color:#232323;">
    <tr>
        <td align="center" style="padding-bottom:10px; border-bottom:3px solid #6FA828;">
            <div style="font-size:19px; font-weight:bold; color:#4A7A1E;">FURRHOUSE VETERINARY CLINIC</div>
            <div style="font-size:11px; color:#6b675e; margin-top:2px;">Digital Receipt</div>
        </td>
    </tr>

    <tr>
        <td style="padding-top:12px;">
            <table width="100%" cellspacing="0" cellpadding="3" style="font-size:12px;">
                <tr>
                    <td width="50%"><strong>Receipt no.:</strong> {{ $bill->receipt_no }}</td>
                    <td width="50%" align="right"><strong>Date paid:</strong> {{ $bill->paid_at ? $bill->paid_at->format('M d, Y g:i A') : '—' }}</td>
                </tr>
                <tr>
                    <td><strong>Invoice no.:</strong> {{ $bill->bill_no }}</td>
                    <td align="right"><strong>Payment:</strong> {{ $bill->payment_method_label ?: '—' }}@if($bill->reference_no) · Ref. {{ $bill->reference_no }}@endif</td>
                </tr>
                <tr>
                    <td><strong>Patient:</strong> {{ $bill->pet->pet_name ?? '—' }}{{ $bill->pet?->species ? ' (' . $bill->pet->species . ')' : '' }}</td>
                    <td align="right"><strong>Owner:</strong> {{ $ownerName }}</td>
                </tr>
                @if($bill->appointment)
                <tr>
                    <td colspan="2"><strong>Visit:</strong> {{ \Carbon\Carbon::parse($bill->appointment->appointment_date)->format('M d, Y') }}{{ $bill->appointment->vet ? ' · Dr. ' . $bill->appointment->vet->full_name : '' }}</td>
                </tr>
                @endif
                @if($bill->admitted_on && $bill->discharged_on)
                <tr>
                    <td colspan="2"><strong>Confinement:</strong> {{ $bill->admitted_on->format('M d, Y') }} to {{ $bill->discharged_on->format('M d, Y') }}</td>
                </tr>
                @endif
            </table>
        </td>
    </tr>

    <tr>
        <td style="padding-top:12px;">
            <table width="100%" cellspacing="0" cellpadding="6" style="border-collapse:collapse; font-size:12px;">
                <tr style="background:#EAF4DE;">
                    <th align="left" style="border:1px solid #D9D6C8;">Description</th>
                    <th align="center" style="border:1px solid #D9D6C8;" width="50">Qty</th>
                    <th align="right" style="border:1px solid #D9D6C8;" width="90">Unit price</th>
                    <th align="right" style="border:1px solid #D9D6C8;" width="95">Amount</th>
                </tr>
                @foreach($bill->billingItems as $item)
                <tr>
                    <td style="border:1px solid #D9D6C8;">
                        {{ $item->description }}
                        <div style="font-size:10px; color:#8a877c;">{{ $item->type_label }}</div>
                    </td>
                    <td align="center" style="border:1px solid #D9D6C8;">{{ $item->quantity }}</td>
                    <td align="right" style="border:1px solid #D9D6C8;">{{ $money($item->unit_price) }}</td>
                    <td align="right" style="border:1px solid #D9D6C8;">{{ $money($item->amount) }}</td>
                </tr>
                @endforeach
            </table>
        </td>
    </tr>

    <tr>
        <td style="padding-top:10px;">
            <table width="100%" cellspacing="0" cellpadding="3" style="font-size:12px;">
                <tr><td align="right">Subtotal</td><td align="right" width="110">{{ $money($bill->subtotal) }}</td></tr>
                @if($bill->discount > 0)
                <tr><td align="right">Discount</td><td align="right">− {{ $money($bill->discount) }}</td></tr>
                @endif
                <tr><td align="right"><strong>Total</strong></td><td align="right"><strong>{{ $money($bill->total_amount) }}</strong></td></tr>
                @if($bill->prepaid_amount > 0)
                <tr><td align="right">Already paid online when booking</td><td align="right">− {{ $money($bill->prepaid_amount) }}</td></tr>
                @endif
                <tr>
                    <td align="right" style="border-top:2px solid #6FA828; font-size:14px; color:#4A7A1E;"><strong>Amount paid</strong></td>
                    <td align="right" style="border-top:2px solid #6FA828; font-size:14px; color:#4A7A1E;"><strong>{{ $money($paidNow) }}</strong></td>
                </tr>
            </table>
        </td>
    </tr>

    @if($bill->notes)
    <tr><td style="padding-top:10px; font-size:11px; color:#4a463d;"><strong>Notes:</strong> {{ $bill->notes }}</td></tr>
    @endif

    <tr>
        <td align="center" style="padding-top:18px; font-size:10px; color:#8a877c;">
            @if($bill->receiver)Received by {{ $bill->receiver->full_name }}. @endif
            This is a computer-generated receipt. Thank you for taking care of your pet with us!
        </td>
    </tr>
</table>