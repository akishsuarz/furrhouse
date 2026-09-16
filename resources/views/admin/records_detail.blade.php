@extends('layouts.admin-portal')
@section('content')

<p style="color:#8a877c; font-size:0.82rem; margin-bottom:10px;">
    <a href="{{ route('admin.records') }}" style="color:var(--leaf-dark); text-decoration:none;">← Back to Records</a>
</p>

<div class="panel">
    <div class="panel-head">
        <h2 style="display:flex; align-items:center; gap:10px;">
            @if($pet->photo_url)
                <img src="{{ $pet->photo_url }}" style="width:44px; height:44px; border-radius:50%; object-fit:cover;">
            @else
                <div class="avatar-circle" style="background:var(--leaf); width:44px; height:44px;">🐾</div>
            @endif
            {{ $pet->pet_name }}
        </h2>
        <div>
            @if($pet->is_guest)
                <span class="status-pill low">Not registered on website</span>
            @endif
            <span class="role-pill {{ $pet->rfid_serial ? '' : 'inactive' }}">{{ $pet->rfid_serial ? 'RFID Linked' : 'No RFID' }}</span>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:8px 18px; font-size:0.85rem;">
        <div><strong>Owner:</strong> {{ $pet->owner_name }}</div>
        <div><strong>Contact:</strong> {{ $pet->owner_contact ?? '—' }}</div>
        <div><strong>Species:</strong> {{ $pet->species }}</div>
        <div><strong>Breed:</strong> {{ $pet->breed ?: '—' }}</div>
        <div><strong>Sex:</strong> {{ $pet->sex ?: '—' }}</div>
        <div><strong>Weight:</strong> {{ $pet->weight ? $pet->weight.' kg' : '—' }}</div>
        <div><strong>Color:</strong> {{ $pet->color ?: '—' }}</div>
        <div><strong>Birthdate:</strong> {{ $pet->birthdate ? \Carbon\Carbon::parse($pet->birthdate)->format('M d, Y') : '—' }}</div>
        @if($pet->past_diseases)
        <div style="grid-column:1/5;"><strong>Past diseases / notes:</strong> {{ $pet->past_diseases }}</div>
        @endif
        @if($pet->is_guest)
        <div style="grid-column:1/5; background:#F3ECE1; padding:8px 12px; border-radius:8px; color:#8A6D3B;">
            ℹ️ This client isn't registered on the website. This record was created during a front-desk walk-in visit and will be found automatically if they return.
        </div>
        @endif
    </div>
</div>

<div class="portal-grid">
    <div>
        <div class="panel">
            <div class="panel-head"><h2>🩺 Medical Records</h2></div>
            @forelse($pet->medicalRecords as $r)
            <div style="border-bottom:1px solid var(--line); padding:10px 0; font-size:0.85rem;">
                <strong>{{ \Carbon\Carbon::parse($r->record_date)->format('M d, Y') }}</strong> — Dr. {{ $r->vet->full_name ?? 'Unknown' }}
                <div><strong>Diagnosis:</strong> {{ $r->diagnosis ?: '—' }}</div>
                <div><strong>Treatment:</strong> {{ $r->treatment ?: '—' }}</div>
                @if($r->prescription)<div><strong>Prescription:</strong> {{ $r->prescription }}</div>@endif
                @if($r->vaccination)<div><strong>Vaccination:</strong> {{ $r->vaccination }}</div>@endif
            </div>
            @empty
            <p style="font-size:0.85rem; color:#8a877c;">No medical records yet.</p>
            @endforelse

            @if($pet->vaccinations->isNotEmpty())
            <h3 style="font-size:0.88rem; color:var(--leaf-dark); margin:16px 0 8px;">💉 Vaccinations</h3>
            @foreach($pet->vaccinations as $v)
            <div style="font-size:0.85rem; padding:4px 0;">{{ $v->vaccine_name }} — given {{ $v->date_given->format('M d, Y') }}{{ $v->due_date ? ', next due '.$v->due_date->format('M d, Y') : '' }}</div>
            @endforeach
            @endif
        </div>

        <div class="panel">
            <div class="panel-head"><h2>📅 Appointment History</h2></div>
            @forelse($pet->appointments as $a)
            <div style="border-bottom:1px solid var(--line); padding:10px 0; font-size:0.85rem;">
                <strong>{{ \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') }}</strong> — {{ $a->service_type }}
                <span class="status-pill {{ str_replace('_','-',$a->status) }}" style="margin-left:6px;">{{ ucfirst(str_replace('_',' ',$a->status)) }}</span>
                @if($a->vet)<div style="color:#6b675e;">Dr. {{ $a->vet->full_name }}</div>@endif
                @if($a->notes)<div style="color:#6b675e;">Note: {{ $a->notes }}</div>@endif
            </div>
            @empty
            <p style="font-size:0.85rem; color:#8a877c;">No appointments on record.</p>
            @endforelse
        </div>
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2>🧾 Billing History</h2></div>
            @forelse($billings as $b)
            <div style="border-bottom:1px solid var(--line); padding:10px 0; font-size:0.85rem;">
                <div style="display:flex; justify-content:space-between;">
                    <strong>#{{ 1000 + $b->id }}</strong>
                    <span class="status-pill {{ $b->payment_status }}">{{ ucfirst($b->payment_status) }}</span>
                </div>
                <div style="color:#6b675e; font-size:0.8rem;">{{ $b->created_at->format('M d, Y') }}</div>
                <div>Service: ₱{{ number_format($b->service_fee, 2) }}</div>
                @if($b->medicine_fee > 0)<div>Medicine: ₱{{ number_format($b->medicine_fee, 2) }}</div>@endif
                @if($b->other_fee > 0)<div>Other: ₱{{ number_format($b->other_fee, 2) }}</div>@endif
                <div style="font-weight:700; margin-top:2px;">Total: ₱{{ number_format($b->total_amount, 2) }}</div>
            </div>
            @empty
            <p style="font-size:0.85rem; color:#8a877c;">No billing history yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
