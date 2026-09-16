@extends('layouts.admin-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Records</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Complete history across every registered pet and owner</p>
    </div>
</div>

<div class="panel">
    <form method="GET" action="{{ route('admin.records') }}" style="display:flex; gap:10px;">
        <input type="search" name="search" value="{{ $search }}" placeholder="Search by pet name or owner name..."
               style="flex:1; padding:10px 16px; border:1.5px solid var(--line); border-radius:999px; font-size:0.9rem;">
        <button type="submit" class="confirm-btn" style="width:auto; padding:10px 24px;">Search</button>
        @if($search)
            <a href="{{ route('admin.records') }}" class="pill-btn" style="display:flex; align-items:center;">Clear</a>
        @endif
    </form>
</div>

@forelse($pets as $pet)
<div class="panel">
    <div class="panel-head">
        <h2>
            @if($pet->photo_url)
                <img src="{{ $pet->photo_url }}" style="width:26px; height:26px; border-radius:50%; object-fit:cover; vertical-align:middle; margin-right:6px;">
            @else
                🐾
            @endif
            {{ $pet->pet_name }} <span style="font-weight:400; color:#8a877c; font-size:0.85rem;">— {{ $pet->owner->full_name ?? 'No owner' }}</span>
        </h2>
        <span class="role-pill {{ $pet->rfid_serial ? '' : 'inactive' }}">{{ $pet->rfid_serial ? 'RFID Linked' : 'No RFID' }}</span>
    </div>

    <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:6px 18px; font-size:0.85rem; margin-bottom:14px; padding-bottom:14px; border-bottom:1px solid var(--line);">
        <div><strong>Species:</strong> {{ $pet->species }}</div>
        <div><strong>Breed:</strong> {{ $pet->breed ?: '—' }}</div>
        <div><strong>Sex:</strong> {{ $pet->sex ?: '—' }}</div>
        <div><strong>Weight:</strong> {{ $pet->weight ? $pet->weight.' kg' : '—' }}</div>
        <div style="grid-column:1/5;"><strong>Owner contact:</strong> {{ $pet->owner->contact_number ?? '—' }} · {{ $pet->owner->email ?? '' }}</div>
        @if($pet->past_diseases)
        <div style="grid-column:1/5;"><strong>Past diseases / notes:</strong> {{ $pet->past_diseases }}</div>
        @endif
    </div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
        <div>
            <h3 style="font-size:0.85rem; color:var(--leaf-dark); margin-bottom:8px;">🩺 Medical Records</h3>
            @forelse($pet->medicalRecords as $r)
            <div style="border-bottom:1px solid var(--line); padding:8px 0; font-size:0.82rem;">
                <strong>{{ \Carbon\Carbon::parse($r->record_date)->format('M d, Y') }}</strong>
                — Dr. {{ $r->vet->full_name ?? 'Unknown' }}
                <div><strong>Diagnosis:</strong> {{ $r->diagnosis ?: '—' }}</div>
                <div><strong>Treatment:</strong> {{ $r->treatment ?: '—' }}</div>
                @if($r->prescription)<div><strong>Prescription:</strong> {{ $r->prescription }}</div>@endif
                @if($r->vaccination)<div><strong>Vaccination:</strong> {{ $r->vaccination }}</div>@endif
            </div>
            @empty
            <p style="font-size:0.82rem; color:#8a877c;">No medical records yet.</p>
            @endforelse

            @if($pet->vaccinations->isNotEmpty())
            <h3 style="font-size:0.85rem; color:var(--leaf-dark); margin:14px 0 8px;">💉 Vaccinations</h3>
            @foreach($pet->vaccinations as $v)
            <div style="font-size:0.82rem; padding:4px 0;">{{ $v->vaccine_name }} — given {{ $v->date_given->format('M d, Y') }}{{ $v->due_date ? ', next due '.$v->due_date->format('M d, Y') : '' }}</div>
            @endforeach
            @endif
        </div>

        <div>
            <h3 style="font-size:0.85rem; color:var(--leaf-dark); margin-bottom:8px;">📅 Appointment History</h3>
            @forelse($pet->appointments as $a)
            <div style="border-bottom:1px solid var(--line); padding:8px 0; font-size:0.82rem;">
                <strong>{{ \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') }}</strong> — {{ $a->service_type }}
                <span class="status-pill {{ str_replace('_','-',$a->status) }}" style="margin-left:6px;">{{ ucfirst(str_replace('_',' ',$a->status)) }}</span>
                @if($a->vet)<div style="color:#6b675e;">Dr. {{ $a->vet->full_name }}</div>@endif
                @if($a->notes)<div style="color:#6b675e;">Note: {{ $a->notes }}</div>@endif
            </div>
            @empty
            <p style="font-size:0.82rem; color:#8a877c;">No appointments on record.</p>
            @endforelse
        </div>
    </div>
</div>
@empty
<div class="panel"><p style="color:#8a877c;">No pets match "{{ $search }}".</p></div>
@endforelse
@endsection
