@extends('layouts.frontdesk-portal')
@section('content')

@php
    $card = 'background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 14px;';
    $ownerLink = $pet->is_guest
        ? route('frontdesk.find.guest', ['pet' => $pet, 'q' => $q])
        : ($pet->owner ? route('frontdesk.find.owner', ['user' => $pet->owner, 'q' => $q]) : null);
@endphp

<div style="margin-bottom:12px;">
    <a href="{{ $backUrl }}" class="pill-btn">← {{ $backLabel }}</a>
</div>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">🐾 {{ $pet->pet_name }}</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Pet information</p>
    </div>
    <div class="admin-topbar-icons">
        <a href="{{ route('frontdesk.book', ['pet' => $pet->id, 'q' => $q]) }}" class="confirm-btn" style="width:auto; padding:10px 22px; display:inline-block; text-decoration:none;">Book an appointment</a>
    </div>
</div>

<div class="panel">
    <div style="display:flex; gap:18px; align-items:flex-start; flex-wrap:wrap;">
        @if($pet->photo_url)
            <img src="{{ $pet->photo_url }}" alt="{{ $pet->pet_name }}" style="width:110px; height:110px; border-radius:14px; object-fit:cover; border:1px solid var(--line);">
        @else
            <div style="width:110px; height:110px; border-radius:14px; background:#F3ECE1; display:flex; align-items:center; justify-content:center; font-size:2.4rem;"></div>
        @endif

        <div style="flex:1; min-width:240px; display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); gap:6px 18px; font-size:0.88rem;">
            <div><strong>Species:</strong> {{ $pet->species ?: '—' }}</div>
            <div><strong>Breed:</strong> {{ $pet->breed ?: '—' }}</div>
            <div><strong>Sex:</strong> {{ $pet->sex ?: '—' }}</div>
            <div><strong>Age:</strong> {{ $pet->age ?: '—' }}</div>
            <div><strong>Weight:</strong> {{ $pet->weight ? $pet->weight . ' kg' : '—' }}</div>
            <div><strong>Size:</strong> {{ $pet->size_label ?: '—' }}</div>
            <div><strong>Color:</strong> {{ $pet->color ?: '—' }}</div>
            <div><strong>RFID tag:</strong> {{ $pet->rfid_serial ? 'Linked' : 'Not linked' }}</div>
        </div>
    </div>

    @if($pet->past_diseases)
        <div style="background:var(--leaf-pale); border-radius:8px; padding:10px 12px; font-size:0.85rem; margin-top:14px;">
            <strong>Past diseases / notes:</strong> {{ $pet->past_diseases }}
        </div>
    @endif
</div>

<div class="portal-grid" style="grid-template-columns:1fr 1fr;">
    <div class="panel">
        <div class="panel-head"><h2>Owner</h2></div>
        <div style="font-size:0.9rem; line-height:1.7;">
            <strong>{{ $pet->owner_formal_name }}</strong>
            @if($pet->is_guest)<span style="background:#F3ECE1; color:#8A6D3B; border-radius:999px; padding:1px 9px; font-size:0.68rem; font-weight:700; margin-left:6px;">Walk-in</span>@endif
            <div>Contact: {{ $pet->owner_contact ?: '—' }}</div>
            @if($pet->owner)<div>Email: {{ $pet->owner->email }}</div>@endif
            <div>Online account: {{ $pet->is_guest ? 'None yet' : 'Yes' }}</div>
        </div>
        @if($ownerLink)
            <a href="{{ $ownerLink }}" class="pill-btn" style="margin-top:10px; display:inline-block;">View owner and all their pets</a>
        @endif
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Upcoming appointments</h2></div>
        @forelse($upcoming as $a)
            <div style="border-bottom:1px solid var(--line); padding:8px 0; font-size:0.85rem;">
                <strong>{{ \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') }} · {{ \Carbon\Carbon::parse($a->appointment_time)->format('g:i A') }}</strong>
                <div style="color:#6b675e;">{{ $a->service_type }}</div>
                <div style="font-size:0.74rem; color:#8a877c;">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</div>
            </div>
        @empty
            <p style="font-size:0.85rem; color:#8a877c;">No upcoming appointments.</p>
        @endforelse
    </div>
</div>

<div class="portal-grid" style="grid-template-columns:1fr 1fr;">
    <div class="panel">
        <div class="panel-head"><h2>Recent visits</h2></div>
        @forelse($pet->medicalRecords as $r)
            <div style="border-bottom:1px solid var(--line); padding:8px 0; font-size:0.85rem;">
                <strong>{{ \Carbon\Carbon::parse($r->record_date)->format('M d, Y') }}</strong>
                <div style="color:#4a463d;">{{ $r->diagnosis ?: 'No diagnosis noted' }}</div>
            </div>
        @empty
            <p style="font-size:0.85rem; color:#8a877c;">No visits on record yet.</p>
        @endforelse
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Vaccinations</h2></div>
        @forelse($pet->vaccinations->take(5) as $v)
            <div style="border-bottom:1px solid var(--line); padding:8px 0; font-size:0.85rem;">
                <strong>{{ $v->vaccine_name }}</strong>
                <div style="color:#6b675e;">
                    Given {{ $v->date_given->format('M d, Y') }}{{ $v->due_date ? ' · next due ' . $v->due_date->format('M d, Y') : '' }}
                    @if($v->due_date && $v->due_date->isPast())<span style="color:#b04a3a; font-weight:700;"> (overdue)</span>@endif
                </div>
            </div>
        @empty
            <p style="font-size:0.85rem; color:#8a877c;">No vaccinations recorded yet.</p>
        @endforelse
    </div>
</div>
@endsection