@extends('layouts.admin-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $statusColors = ['pending' => '#b7791f', 'confirmed' => '#2a5d8a', 'checked_in' => '#6A4C9C', 'completed' => '#4a7a1e', 'cancelled' => '#b04a3a'];
    $billColors = ['unpaid' => '#b7791f', 'paid' => '#4a7a1e'];
@endphp

<style>
    .rec { border-bottom:1px solid var(--line); padding:12px 0; font-size:0.86rem; }
    .rec:last-child { border-bottom:none; }
    .rec .lbl { font-size:0.7rem; color:#8a877c; font-weight:700; text-transform:uppercase; margin-top:6px; }
</style>

<div style="margin-bottom:12px;">
    <a href="{{ route('admin.records', ['search' => request('search')]) }}" style="color:var(--leaf-dark); text-decoration:none;">← Back to Records</a>
</div>

{{-- Header --}}
<div class="panel">
    <div style="display:flex; gap:18px; align-items:flex-start; flex-wrap:wrap;">
        @if($pet->photo_url)
            <img src="{{ $pet->photo_url }}" alt="{{ $pet->pet_name }}" style="width:96px; height:96px; border-radius:14px; object-fit:cover; border:1px solid var(--line);">
        @else
            <div style="width:96px; height:96px; border-radius:14px; background:#F3ECE1; display:flex; align-items:center; justify-content:center; font-size:2.2rem;">🐾</div>
        @endif

        <div style="flex:1; min-width:260px;">
            <h2 style="margin:0 0 6px; font-family:'Fredoka',sans-serif; color:var(--leaf-dark);">
                {{ $pet->pet_name }}
                @if($pet->is_guest)<span style="background:#F3ECE1; color:#8A6D3B; border-radius:999px; padding:1px 9px; font-size:0.68rem; font-weight:700; margin-left:6px; vertical-align:middle;">Walk-in</span>@endif
            </h2>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(160px,1fr)); gap:5px 18px; font-size:0.86rem;">
                <div><strong>Species:</strong> {{ $pet->species ?: '—' }}</div>
                <div><strong>Breed:</strong> {{ $pet->breed ?: '—' }}</div>
                <div><strong>Sex:</strong> {{ $pet->sex ?: '—' }}</div>
                <div><strong>Age:</strong> {{ $pet->age ?: '—' }}</div>
                <div><strong>Weight:</strong> {{ $pet->weight ? $pet->weight . ' kg' : '—' }}</div>
                <div><strong>Size:</strong> {{ $pet->size_label ?: '—' }}</div>
                <div><strong>RFID tag:</strong> {{ $pet->rfid_serial ? 'Linked' : 'Not linked' }}</div>
                <div><strong>Owner:</strong> {{ $pet->owner_formal_name }}</div>
                <div><strong>Contact:</strong> {{ $pet->owner_contact ?: '—' }}{{ $pet->owner?->email ? ' · ' . $pet->owner->email : '' }}</div>
            </div>
            @if($pet->past_diseases)
                <div style="background:var(--leaf-pale); border-radius:8px; padding:8px 12px; font-size:0.83rem; margin-top:10px;">
                    <strong>Past diseases / notes:</strong> {{ $pet->past_diseases }}
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Surgeries and procedures --}}
<div class="panel">
    <div class="panel-head"><h2>Surgeries &amp; procedures</h2></div>
    @forelse($procedures as $i)
        @php $b = $i->billing; @endphp
        <div class="rec">
            <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                <strong>{{ $i->description }}</strong>
                <span style="background:{{ $billColors[$b->payment_status] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:2px 12px; font-size:0.7rem; font-weight:700;">{{ $b->payment_status === 'paid' ? 'Paid' : 'Billed' }}</span>
            </div>
            <div style="color:#6b675e;">
                {{ $i->performed_on->format('M d, Y') }}{{ $b->appointment?->vet ? ' · Dr. ' . $b->appointment->vet->full_name : '' }}
                · {{ $money($i->amount) }} · Invoice {{ $b->bill_no }}{{ $b->receipt_no ? ' · Receipt ' . $b->receipt_no : '' }}
            </div>
        </div>
    @empty
        <p style="color:#8a877c; font-size:0.88rem; margin:0;">No surgeries or procedures on record.</p>
    @endforelse
</div>

{{-- Bills and receipts --}}
<div class="panel">
    <div class="panel-head"><h2>Invoices &amp; receipts</h2></div>
    <table class="admin-table">
        <tr><th>Invoice</th><th>Date</th><th>Items</th><th>Total</th><th>Status</th><th>Receipt</th></tr>
        @forelse($billings as $b)
        <tr>
            <td><strong>{{ $b->bill_no }}</strong>@if($b->has_surgery)<span style="background:#EDE4F6; color:#6A4C9C; border-radius:999px; padding:1px 8px; font-size:0.64rem; font-weight:700; margin-left:4px;">Surgery</span>@endif</td>
            <td style="font-size:0.82rem;">{{ ($b->finalized_at ?? $b->created_at)->format('M d, Y') }}</td>
            <td style="font-size:0.8rem;">
                @foreach($b->billingItems->take(3) as $item)
                    <div>• {{ $item->description }}</div>
                @endforeach
                @if($b->billingItems->count() > 3)<div style="color:#8a877c;">+ {{ $b->billingItems->count() - 3 }} more</div>@endif
            </td>
            <td style="font-weight:700;">{{ $money($b->total_amount) }}</td>
            <td><span style="background:{{ $billColors[$b->payment_status] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:1px 10px; font-size:0.68rem; font-weight:700;">{{ $b->status_label }}</span></td>
            <td style="font-size:0.8rem;">{{ $b->receipt_no ?: '—' }}</td>
        </tr>
        @empty
        <tr><td colspan="6" style="color:#8a877c;">No invoices yet.</td></tr>
        @endforelse
    </table>
</div>

<div class="portal-grid" style="grid-template-columns:1fr 1fr; align-items:start;">
    {{-- Consultations --}}
    <div class="panel">
        <div class="panel-head"><h2>Consultations</h2></div>
        @forelse($pet->medicalRecords as $r)
        <div class="rec">
            <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                <strong>{{ \Carbon\Carbon::parse($r->record_date)->format('M d, Y') }}</strong>
                <span style="color:#6b675e;">{{ $r->vet ? 'Dr. ' . $r->vet->full_name : '' }}</span>
            </div>
            @if($r->reason)<div class="lbl">Reason</div><div>{{ $r->reason }}</div>@endif
            @if($r->findings)<div class="lbl">Findings</div><div style="white-space:pre-wrap;">{{ $r->findings }}</div>@endif
            <div class="lbl">Diagnosis</div><div>{{ $r->diagnosis ?: '—' }}</div>
            <div class="lbl">Treatment</div><div>{{ $r->treatment ?: '—' }}</div>
            @if($r->procedure_performed)<div class="lbl">Surgery / procedure</div><div style="font-weight:700; color:#6A4C9C;">{{ $r->procedure_performed }}</div>@endif
            @if($r->prescription)<div class="lbl">Medicines</div><div style="white-space:pre-wrap;">{{ $r->prescription }}</div>@endif
            @if($r->follow_up_date)<div style="color:#b7791f; font-weight:700; margin-top:4px;">Follow-up: {{ $r->follow_up_date->format('M d, Y') }}</div>@endif
        </div>
        @empty
            <p style="color:#8a877c; font-size:0.88rem; margin:0;">No consultations yet.</p>
        @endforelse
    </div>

    <div>
        {{-- Vaccinations --}}
        <div class="panel">
            <div class="panel-head"><h2>Vaccinations</h2></div>
            @forelse($pet->vaccinations as $v)
                @php [$k, $label, $color] = $v->state(in_array($v->id, $latestVaccineIds)); @endphp
                <div class="rec">
                    <div style="display:flex; justify-content:space-between; gap:8px;">
                        <strong>{{ $v->vaccine_name }}</strong>
                        <span style="background:{{ $color }}; color:#fff; border-radius:999px; padding:1px 10px; font-size:0.68rem; font-weight:700;">{{ $label }}</span>
                    </div>
                    <div style="color:#6b675e;">
                        {{ $v->status === 'declined' ? 'Declined ' : 'Given ' }}{{ $v->date_given->format('M d, Y') }}{{ $v->time_label ? ' at ' . $v->time_label : '' }}
                        {{ $v->due_date ? ' · next due ' . $v->due_date->format('M d, Y') : '' }}
                        @if($v->is_external) · at {{ $v->place }}@endif
                    </div>
                </div>
            @empty
                <p style="color:#8a877c; font-size:0.88rem; margin:0;">No vaccinations recorded.</p>
            @endforelse
        </div>

        {{-- Appointments --}}
        <div class="panel">
            <div class="panel-head"><h2>Appointments</h2></div>
            @forelse($pet->appointments as $a)
                <div class="rec">
                    <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                        <strong>{{ \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') }}</strong>
                        <span style="background:{{ $a->is_emergency ? '#c0392b' : ($statusColors[$a->status] ?? '#6b675e') }}; color:#fff; border-radius:999px; padding:1px 10px; font-size:0.68rem; font-weight:700;">{{ $a->is_emergency ? 'Emergency · ' : '' }}{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span>
                    </div>
                    <div>{{ $a->service_type }}</div>
                    @if($a->vet)<div style="color:#6b675e; font-size:0.8rem;">Dr. {{ $a->vet->full_name }}</div>@endif
                </div>
            @empty
                <p style="color:#8a877c; font-size:0.88rem; margin:0;">No appointments.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection