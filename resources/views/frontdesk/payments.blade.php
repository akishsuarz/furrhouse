@extends('layouts.frontdesk-portal')
@section('content')

@php
    $tabs = [
        'submitted' => 'For verification',
        'pending' => 'Awaiting payment',
        'paid' => 'Paid',
        'rejected' => 'Rejected',
    ];
@endphp

<style>
    .pay-tab { padding:8px 16px; border-radius:999px; border:1.5px solid var(--line); text-decoration:none; font-size:0.84rem; font-weight:600; color:#4a463d; }
    .pay-tab.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .pay-input { padding:7px 10px; border:1.5px solid var(--line); border-radius:8px; font-size:0.82rem; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Payments</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">A booking made at the front desk waits under Awaiting payment until it is paid: take the cash right there, or check the GCash reference. Maya payments are confirmed automatically and appear under Paid. A paid invoice gets its receipt; a payment made when booking has its own payment receipt.</p>
    </div>
</div>

<div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px;">
    @foreach($tabs as $key => $label)
        <a href="{{ route('frontdesk.payments', ['tab' => $key]) }}" class="pay-tab {{ $tab === $key ? 'active' : '' }}">
            {{ $label }} ({{ $counts[$key] ?? 0 }})
        </a>
    @endforeach
</div>

<div class="panel">
    <table class="admin-table">
        <tr>
            <th>For</th>
            <th>Pet owner</th>
            <th>Items &amp; amount</th>
            <th>Method &amp; reference</th>
            <th>{{ $tab === 'paid' ? 'Paid' : ($tab === 'rejected' ? 'Rejected' : 'Submitted') }}</th>
            <th></th>
        </tr>

        @forelse($payments as $p)
        @php
            $isBill = $p->kind === 'bill';
            $a = $p->appointment;
            $b = $p->bill;
            $pet = $isBill ? ($b->pet ?? null) : ($a->pet ?? null);
        @endphp
        <tr>
            <td>
                <strong>{{ $pet->pet_name ?? '—' }}</strong>
                @if($isBill)
                    <div style="font-size:0.76rem; color:#6b675e;">Invoice {{ $b->bill_no ?? '' }}</div>
                @else
                    <div style="font-size:0.76rem; color:#6b675e;">
                        Appointment {{ $a ? \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') . ' · ' . \Carbon\Carbon::parse($a->appointment_time)->format('g:i A') : '' }}
                    </div>
                    @if($a)<div style="font-size:0.72rem; color:#8a877c;">Appointment: {{ ucfirst(str_replace('_', ' ', $a->status)) }}</div>@endif
                @endif
            </td>
            <td style="font-size:0.85rem;">
                {{ $p->client->formal_name ?? ($pet->owner_formal_name ?? '—') }}
                <div style="font-size:0.74rem; color:#8a877c;">{{ $p->client->contact_number ?? ($pet->owner_contact ?? '') }}</div>
            </td>
            <td style="font-size:0.82rem;">
                @if($isBill)
                    @foreach(($b->billingItems ?? collect())->take(4) as $item)
                        <div>• {{ $item->description }} <span style="color:#8a877c;">₱{{ number_format($item->amount, 2) }}</span></div>
                    @endforeach
                    @if(($b->billingItems ?? collect())->count() > 4)<div style="color:#8a877c;">+ {{ $b->billingItems->count() - 4 }} more</div>@endif
                @else
                    @foreach($a->services ?? [] as $s)
                        <div>• {{ $s->service_name }} <span style="color:#8a877c;">₱{{ number_format($s->price, 2) }}</span></div>
                    @endforeach
                @endif
                <div style="margin-top:3px; font-weight:700; color:var(--leaf-dark);">Amount ₱{{ number_format($p->amount, 2) }}</div>
            </td>
            <td style="font-size:0.85rem;">
                <span style="display:inline-block; padding:2px 9px; border-radius:999px; font-size:0.72rem; font-weight:700; margin-bottom:3px; background:{{ $p->is_maya ? '#E3EEFB' : ($p->method === 'cash' ? '#F3EBD3' : '#E4F3E7') }}; color:{{ $p->is_maya ? '#1D4E89' : ($p->method === 'cash' ? '#7A5A00' : '#1F6B3A') }};">{{ $p->method_name }}</span>
                @if($p->reference_no)
                    <div><code>{{ $p->reference_no }}</code></div>
                @elseif($p->is_maya && $p->request_ref)
                    <div><code>{{ $p->request_ref }}</code></div>
                @else
                    <div><span style="color:#8a877c;">{{ $p->is_maya ? 'checkout not finished' : ($p->method === 'cash' ? 'to be paid at the front desk' : 'not submitted') }}</span></div>
                @endif
                @if($p->proof_url)
                    <div><a href="{{ $p->proof_url }}" target="_blank" style="font-size:0.76rem;">View screenshot</a></div>
                @endif
            </td>
            <td style="font-size:0.78rem; color:#6b675e;">
                @if($tab === 'submitted')
                    {{ $p->submitted_at ? $p->submitted_at->format('M d, Y g:i A') : '—' }}
                @elseif($tab === 'pending')
                    Created {{ $p->created_at->diffForHumans() }}
                @else
                    {{ $p->verified_at ? $p->verified_at->format('M d, Y g:i A') : '—' }}
                    @if($p->verifier)<div>by {{ $p->verifier->full_name }}</div>@endif
                    @if($tab === 'rejected' && $p->rejection_reason)
                        <div style="color:#8E2F22;">“{{ $p->rejection_reason }}”</div>
                    @endif
                @endif
            </td>
            <td style="min-width:230px;">
                @if($p->is_maya && in_array($tab, ['submitted', 'pending']))
                    <span style="color:#8a877c; font-size:0.8rem;">Waiting for Maya. It confirms by itself.</span>
                @elseif($p->method === 'cash' && $tab === 'pending')
                    <form method="POST" action="{{ route('frontdesk.payments.cash', $p) }}">
                        @csrf
                        <button type="submit" class="confirm-btn" style="width:auto; padding:7px 16px; margin:0;"
                                onclick="return confirm('Cash received: ₱{{ number_format($p->amount, 2) }}? The payment will be recorded and a receipt issued.');">
                            Received ₱{{ number_format($p->amount, 2) }} in cash
                        </button>
                    </form>
                @elseif(in_array($tab, ['submitted', 'pending']))
                    <form method="POST" action="{{ route('frontdesk.payments.verify', $p) }}" style="display:flex; gap:6px; align-items:center;">
                        @csrf
                        <input type="text" name="reference_no" value="{{ $p->reference_no }}" inputmode="numeric" required class="pay-input" style="width:140px;" placeholder="GCash ref. no.">
                        <button type="submit" class="confirm-btn" style="width:auto; padding:7px 14px; margin:0;"
                                onclick="return confirm('{{ $isBill ? 'Verify this payment? The invoice will be marked paid and the receipt will be issued and sent.' : 'Verify this payment? The appointment will be booked and the pet owner will be notified.' }}');">
                            ✔ {{ $tab === 'pending' ? 'Record payment' : 'Verify' }}
                        </button>
                    </form>

                    @if($tab === 'submitted')
                    <details style="margin-top:6px;">
                        <summary class="pill-btn" style="cursor:pointer; display:inline-block; color:var(--danger);">Reject</summary>
                        <form method="POST" action="{{ route('frontdesk.payments.reject', $p) }}" style="margin-top:6px; display:flex; gap:6px;">
                            @csrf
                            <input type="text" name="reason" maxlength="255" required class="pay-input" style="flex:1;" placeholder="Reason (e.g. amount does not match)">
                            <button type="submit" class="pill-btn" style="border:none; cursor:pointer; color:var(--danger);">Send</button>
                        </form>
                    </details>
                    @endif
                @elseif($tab === 'paid')
                    <a href="{{ route('frontdesk.payments.receipt', $p) }}" class="pill-btn" style="text-decoration:none;">Receipt</a>
                @else
                    <span style="color:#8a877c; font-size:0.8rem;">—</span>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="6" style="color:#8a877c;">Nothing here yet.</td></tr>
        @endforelse
    </table>

    @include('partials.pager', ['paginator' => $payments])
</div>
@endsection