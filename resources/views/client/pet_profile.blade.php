@extends('layouts.client-portal')
@section('content')

@php
    $card = 'background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 14px;';
    $statusColors = [
        'pending' => '#b7791f', 'confirmed' => '#2a5d8a', 'in_progress' => '#2a5d8a',
        'completed' => '#4a7a1e', 'cancelled' => '#b04a3a',
    ];
    $urgencyColors = ['High' => '#b04a3a', 'Medium' => '#b7791f', 'Low' => '#4a7a1e'];
@endphp

<div class="portal-greeting">
    <h1>{{ $pet->pet_name }}'s Profile</h1>
    <p>Check-ups, findings, prescriptions and vaccinations for {{ $pet->pet_name }} in one place.</p>
</div>

<div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px;">
    <a href="{{ route('client.my_pets') }}" class="pill-btn">← Back to My Pet Records</a>
    <a href="{{ route('client.book', ['pet' => $pet->id]) }}" class="pill-btn">Book an appointment</a>
    <a href="{{ route('client.pre_consult') }}" class="pill-btn">AI symptom chat</a>
        <a href="{{ route('client.payments', ['pet' => $pet->id]) }}" class="pill-btn">Payments &amp; Receipts</a>
</div>

{{-- Summary --}}
<div class="panel">
    <div style="display:flex; gap:18px; align-items:flex-start; flex-wrap:wrap;">
        <div style="flex-shrink:0;">
            @if($pet->photo_url)
                <img src="{{ $pet->photo_url }}" alt="{{ $pet->pet_name }}" style="width:110px; height:110px; border-radius:14px; object-fit:cover; border:1px solid var(--line);">
            @else
                <div style="width:110px; height:110px; border-radius:14px; background:#F3ECE1; display:flex; align-items:center; justify-content:center; font-size:2.4rem;"></div>
            @endif
        </div>

        <div style="flex:1; min-width:240px;">
            <h2 style="margin:0 0 8px; font-family:'Fredoka',sans-serif; color:var(--leaf-dark);">{{ $pet->pet_name }}</h2>
            <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:6px 18px; font-size:0.88rem;">
                <div><strong>Species:</strong> {{ $pet->species ?: '—' }}</div>
                <div><strong>Breed:</strong> {{ $pet->breed ?: '—' }}</div>
                <div><strong>Sex:</strong> {{ $pet->sex ?: '—' }}</div>
                <div><strong>Age:</strong> {{ $pet->age ?: '—' }}</div>
                <div><strong>Birthdate:</strong> {{ $pet->birthdate ? \Carbon\Carbon::parse($pet->birthdate)->format('M d, Y') : '—' }}</div>
                <div><strong>Weight:</strong> {{ $pet->weight ? $pet->weight . ' kg' : '—' }}</div>
                <div><strong>Size:</strong> {{ $pet->size_label ?: '—' }}</div>
                <div><strong>Color:</strong> {{ $pet->color ?: '—' }}</div>
                <div>
                    <strong>RFID tag:</strong>
                    @if($pet->hasQr())
                        Linked · <a href="{{ route('pet.public', $pet->qr_uuid) }}" target="_blank">public page</a>
                    @else
                        Not linked yet
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if($pet->past_diseases)
    <div style="background:var(--leaf-pale); border-radius:8px; padding:10px 12px; font-size:0.85rem; margin-top:14px;">
        <strong>Past diseases / notes you shared:</strong> {{ $pet->past_diseases }}
    </div>
    @endif
</div>

{{-- Highlights --}}
<div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px; margin-bottom:16px;">
    <div style="{{ $card }}">
        <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">LAST VISIT</div>
        <div style="font-size:1.05rem; font-weight:700; margin-top:4px;">{{ $lastVisit ? \Carbon\Carbon::parse($lastVisit)->format('M d, Y') : '—' }}</div>
    </div>
    <div style="{{ $card }}">
        <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">NEXT APPOINTMENT</div>
        <div style="font-size:1.05rem; font-weight:700; margin-top:4px;">
            {{ $nextAppointment ? \Carbon\Carbon::parse($nextAppointment->appointment_date)->format('M d, Y') : 'None booked' }}
        </div>
        @if($nextAppointment)
            <div style="font-size:0.78rem; color:#6b675e;">{{ $nextAppointment->service_type }}</div>
        @endif
    </div>
    <div style="{{ $card }}">
        <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">VACCINES NEEDING ATTENTION</div>
        <div style="font-size:1.05rem; font-weight:700; margin-top:4px; color:{{ $vaccinesDue ? '#b04a3a' : 'inherit' }};">{{ $vaccinesDue }}</div>
    </div>
    <div style="{{ $card }}">
        <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">CHECK-UPS ON RECORD</div>
        <div style="font-size:1.05rem; font-weight:700; margin-top:4px;">{{ $totalCheckups }}</div>
    </div>
</div>

<div class="portal-grid">
    {{-- Check-ups and findings --}}
    <div class="panel">
        <div class="panel-head"><h2>Check-ups &amp; Findings</h2></div>

        @forelse($pet->medicalRecords as $r)
        <div style="border-bottom:1px solid var(--line); padding:10px 0; font-size:0.85rem;">
            <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                <strong>{{ \Carbon\Carbon::parse($r->record_date)->format('M d, Y') }}</strong>
                @if($r->vet)<span style="color:#6b675e;">Dr. {{ $r->vet->full_name }}</span>@endif
            </div>

            @if($r->weight_kg || $r->temperature_c)
                <div style="color:#6b675e; margin-top:2px;">
                    {{ $r->weight_kg ? 'Weight ' . $r->weight_kg . ' kg' : '' }}{{ $r->weight_kg && $r->temperature_c ? ' · ' : '' }}{{ $r->temperature_c ? 'Temperature ' . $r->temperature_c . ' °C' : '' }}
                </div>
            @endif
            @if($r->reason)
                <div style="margin-top:4px;"><strong>Reason for the visit:</strong> {{ $r->reason }}</div>
            @endif
            @if($r->findings)
                <div style="white-space:pre-wrap;"><strong>Examination findings:</strong> {{ $r->findings }}</div>
            @endif
            <div style="margin-top:4px;"><strong>Findings / diagnosis:</strong> {{ $r->diagnosis ?: 'None noted' }}</div>
            <div><strong>Treatment:</strong> {{ $r->treatment ?: '—' }}</div>
            @if($r->vaccination)
                <div><strong>Vaccination given:</strong> {{ $r->vaccination }}</div>
            @endif
            @if($r->follow_up_date)
                <div style="color:#b7791f; font-weight:700; margin-top:4px;">Follow-up visit: {{ $r->follow_up_date->format('M d, Y') }}</div>
            @endif
            @if($r->prescription)
                <div style="margin-top:6px;">
                    <a href="{{ route('client.prescription.otp', $r) }}" class="pill-btn">View Prescription</a>
                </div>
            @endif
        </div>
        @empty
        <p style="font-size:0.85rem; color:#6b675e;">No check-ups on record yet. After your first visit, the vet's findings will appear here.</p>
        @endforelse
    </div>

    {{-- Vaccinations --}}
    <div class="panel">
        <div class="panel-head"><h2>Vaccinations</h2></div>

        @forelse($pet->vaccinations as $v)
            @php [$stateKey, $label, $color] = $v->state(in_array($v->id, $latestVaccineIds)); @endphp
            <div style="border-bottom:1px solid var(--line); padding:8px 0; font-size:0.85rem;">
                <div style="display:flex; justify-content:space-between; gap:8px;">
                    <strong>{{ $v->vaccine_name }}</strong>
                    <span style="padding:2px 10px; border-radius:999px; font-size:0.72rem; font-weight:700; color:#fff; background:{{ $color }}; white-space:nowrap;">{{ $label }}</span>
                </div>

                @if($v->status === 'declined')
                    <div style="color:#8A6D3B;">
                        Declined on {{ $v->date_given->format('M d, Y') }}. It is still due.
                        @if($stateKey === 'declined')
                            <a href="{{ route('client.book', ['pet' => $pet->id]) }}">Book it</a> when you're ready.
                        @endif
                    </div>
                @else
                    <div style="color:#6b675e;">
                        Given {{ $v->date_given->format('M d, Y') }}{{ $v->time_label ? ' at ' . $v->time_label : '' }}
                        {{ $v->due_date ? ' · next due ' . $v->due_date->format('M d, Y') : '' }}
                    </div>
                    @if($v->is_external)
                        <div style="color:#2a5d8a; font-size:0.8rem;">Given at {{ $v->place }}</div>
                    @endif
                @endif
            </div>
        @empty
        <p style="font-size:0.85rem; color:#6b675e;">No vaccinations recorded yet.</p>
        @endforelse
    </div>
</div>

{{-- Surgeries & procedures (from this pet's bills) --}}
@if($procedures->isNotEmpty())
<div class="panel">
    <div class="panel-head"><h2>Surgeries &amp; Procedures</h2></div>

    @foreach($procedures as $i)
        @php $b = $i->billing; $vetName = $b->appointment?->vet?->full_name; @endphp
        <div style="border-bottom:1px solid var(--line); padding:10px 0; font-size:0.85rem;">
            <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                <strong>{{ $i->description }}</strong>
                <span style="padding:2px 10px; border-radius:999px; font-size:0.72rem; font-weight:700; color:#fff; background:{{ $b->payment_status === 'paid' ? '#4a7a1e' : '#b7791f' }};">
                    {{ $b->payment_status === 'paid' ? 'Paid' : 'To pay' }}
                </span>
            </div>
            <div style="color:#6b675e;">
                {{ $i->performed_on->format('M d, Y') }}{{ $vetName ? ' · Dr. ' . $vetName : '' }} · ₱{{ number_format($i->amount, 2) }}
            </div>
            <div style="margin-top:4px;">
                @if($b->payment_status === 'paid' && $b->receipt_no)
                    <a href="{{ route('client.receipts.show', $b) }}" class="pill-btn">Receipt {{ $b->receipt_no }}</a>
                @else
                    <a href="{{ route('client.bills.show', $b) }}" class="pill-btn">View &amp; pay</a>
                @endif
            </div>
        </div>
    @endforeach
</div>
@endif

{{-- Appointment history --}}
<div class="panel">
    <div class="panel-head"><h2>Appointment History</h2></div>

    @forelse($pet->appointments as $a)
    <div style="border-bottom:1px solid var(--line); padding:10px 0; font-size:0.85rem;">
        <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
            <strong>
                {{ \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') }}
                at {{ \Carbon\Carbon::parse($a->appointment_time)->format('g:i A') }}
            </strong>
            <span style="padding:2px 10px; border-radius:999px; font-size:0.72rem; font-weight:700; color:#fff; background:{{ $statusColors[$a->status] ?? '#6b675e' }};">
                {{ ucfirst(str_replace('_', ' ', $a->status)) }}
            </span>
        </div>

        @if($a->services->isNotEmpty())
            @foreach($a->services as $s)
                <div style="color:#4a463d;">• {{ $s->service_name }} <span style="color:#8a877c;">— ₱{{ number_format($s->price, 2) }}</span></div>
            @endforeach
            <div style="margin-top:4px;">
                <strong>Total:</strong> ₱{{ number_format($a->total_amount, 2) }}
                @if($a->payment)
                    · {{ $a->payment->method_label }} ({{ $a->payment->status }})
                @endif
            </div>
        @else
            <div style="color:#4a463d;">{{ $a->service_type }}</div>
        @endif

        @if($a->notes)
            <div style="color:#6b675e;">Your note: {{ $a->notes }}</div>
        @endif
    </div>
    @empty
    <p style="font-size:0.85rem; color:#6b675e;">No appointments yet. <a href="{{ route('client.book') }}">Book one</a>.</p>
    @endforelse
</div>

{{-- AI chat checks --}}
@if($preConsultations->isNotEmpty())
<div class="panel">
    <div class="panel-head"><h2>Your AI Symptom Checks</h2></div>
    <p style="font-size:0.78rem; color:#8a877c; margin:-6px 0 8px;">These are screening results from the AI chat, not a diagnosis. Your vet can see them too.</p>

    @foreach($preConsultations as $pc)
    <div style="border-bottom:1px solid var(--line); padding:10px 0; font-size:0.85rem;">
        <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
            <strong>{{ $pc->created_at->format('M d, Y') }}</strong>
            <span style="padding:2px 10px; border-radius:999px; font-size:0.72rem; font-weight:700; color:#fff; background:{{ $urgencyColors[$pc->urgency_level] ?? '#6b675e' }};">
                {{ $pc->urgency_level }} urgency
            </span>
        </div>
        <div><strong>You reported:</strong> {{ $pc->symptoms }}</div>
        <div><strong>Suggestion:</strong> {{ str_replace(' [AI-assisted]', '', $pc->suggested_action) }}</div>
    </div>
    @endforeach
</div>
@endif
@endsection