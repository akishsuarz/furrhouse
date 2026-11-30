@extends('layouts.staff-portal')
@section('content')

@php
    $urgencyColors = ['High' => '#b04a3a', 'Medium' => '#b7791f', 'Low' => '#4a7a1e'];
    $statusColors = ['pending' => '#b7791f', 'confirmed' => '#2a5d8a', 'checked_in' => '#6A4C9C', 'completed' => '#4a7a1e', 'cancelled' => '#b04a3a'];
    $erToday = $items->filter(fn ($i) => $i->appointment->is_emergency)->count();
@endphp

<style>
    .result-row { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border:1.5px solid var(--line); border-radius:10px; margin-bottom:8px; text-decoration:none; color:inherit; background:#fff; }
    .result-row:hover { border-color:var(--leaf); background:#F6FAEF; }
    .result-row .sub { font-size:0.78rem; color:#8a877c; }
    .result-row .arrow { color:var(--leaf-dark); font-size:1.2rem; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Welcome, Dr. {{ auth()->user()->first_name }} 🐾</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">{{ now()->format('l, F j, Y') }}</p>
    </div>
</div>

<div class="stat-row">
    <div class="stat-card"><div class="num">{{ $items->count() }}</div><div class="label">Appointments today</div></div>
    <div class="stat-card {{ $unassignedEmergencies > 0 ? 'alert' : '' }}"><div class="num">{{ $unassignedEmergencies }}</div><div class="label"> Emergencies waiting for a vet</div></div>
    <div class="stat-card"><div class="num">{{ $aiInputs->count() }}</div><div class="label">New AI chat inputs</div></div>
    <div class="stat-card"><div class="num">{{ $followUps->count() }}</div><div class="label">Follow-ups in 7 days</div></div>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>Today's appointments</h2>
        <a href="{{ route('vet.schedule') }}" class="pill-btn" style="text-decoration:none;">Open My Schedule →</a>
    </div>

    @forelse($items as $item)
        @php
            $a = $item->appointment;
            $color = $a->is_emergency ? '#c0392b' : ($statusColors[$a->status] ?? '#6b675e');
        @endphp
        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid var(--line); flex-wrap:wrap;">
            <div style="min-width:240px;">
                <strong>{{ $a->is_emergency ? ' ' : '' }}{{ $a->time_range }}</strong>
                <span style="background:{{ $color }}; color:#fff; border-radius:999px; padding:1px 10px; font-size:0.68rem; font-weight:700; margin-left:6px;">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span>
                <div style="font-size:0.95rem; margin-top:2px;"><strong>{{ $a->pet->pet_name ?? '—' }}</strong>
                    <span style="color:#8a877c; font-size:0.82rem;">· {{ $a->pet->species ?? '' }} · {{ $a->client->full_name ?? ($a->pet->owner_name ?? '—') }}</span>
                </div>
                <div style="font-size:0.82rem; color:#4a463d;">To do: {{ $item->todo->implode(', ') ?: '—' }}
    @if($item->totalCount > 0)
        <span style="font-weight:700; color:{{ $item->doneCount === $item->totalCount ? '#4a7a1e' : '#b7791f' }};">· {{ $item->doneCount === $item->totalCount ? ' all done' : '☐ ' . $item->doneCount . '/' . $item->totalCount . ' done' }}</span>
    @endif
</div>
            </div>

            <div style="flex:1; min-width:200px; font-size:0.8rem;">
                @if($item->ai)
                    <span style="background:{{ $urgencyColors[$item->ai->urgency_level] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:1px 10px; font-size:0.68rem; font-weight:700;"> AI chat · {{ $item->ai->urgency_level }}</span>
                    <div style="color:#6b675e; margin-top:3px;">{{ \Illuminate\Support\Str::limit($item->ai->symptoms, 90) }}</div>
                @endif
            </div>

            <div style="display:flex; gap:8px;">
                <a href="{{ route('vet.patient', ['pet' => $a->pet_id, 'appointment_id' => $a->id]) }}" class="pill-btn" style="text-decoration:none;">Open record</a>
                <a href="{{ route('vet.consultation.create', ['pet' => $a->pet_id, 'appointment_id' => $a->id]) }}" class="confirm-btn" style="width:auto; padding:8px 16px; margin:0; display:inline-block; text-decoration:none;"> Consultation</a>
            </div>
        </div>
    @empty
        <p style="color:#8a877c; font-size:0.9rem; margin:0;">No appointments assigned to you today.</p>
    @endforelse
</div>

<div class="portal-grid" style="grid-template-columns:1fr 1fr;">
    <div class="panel">
        <div class="panel-head"><h2> New AI chat inputs</h2></div>
        <p style="font-size:0.78rem; color:#8a877c; margin:-6px 0 10px;">Pet owners who used the AI chat in the last 14 days.</p>
        @forelse($aiInputs as $p)
            <a class="result-row" href="{{ route('vet.patient', ['pet' => $p->pet_id]) }}">
                <div>
                    <strong>{{ $p->pet->pet_name }}</strong>
                    <span style="background:{{ $urgencyColors[$p->urgency_level] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:1px 9px; font-size:0.66rem; font-weight:700; margin-left:6px;">{{ $p->urgency_level }}</span>
                    <div class="sub">{{ \Illuminate\Support\Str::limit($p->symptoms, 70) }}</div>
                    <div class="sub">{{ $p->created_at->diffForHumans() }} · {{ $p->pet->owner_formal_name }}</div>
                </div>
                <span class="arrow">›</span>
            </a>
        @empty
            <p style="color:#8a877c; font-size:0.85rem; margin:0;">No new AI chat inputs.</p>
        @endforelse
    </div>

    <div class="panel">
        <div class="panel-head"><h2> Follow-ups coming up</h2></div>
        @forelse($followUps as $r)
            <a class="result-row" href="{{ route('vet.patient', ['pet' => $r->pet_id, 'tab' => 'consultations']) }}">
                <div>
                    <strong>{{ $r->pet->pet_name }}</strong>
                    <div class="sub">{{ $r->diagnosis ? \Illuminate\Support\Str::limit($r->diagnosis, 60) : 'Follow-up visit' }}</div>
                    <div class="sub">Owner: {{ $r->pet->owner_formal_name }}</div>
                </div>
                <div style="text-align:right; font-size:0.8rem; color:#b7791f; font-weight:700;">{{ $r->follow_up_date->format('M d') }}</div>
            </a>
        @empty
            <p style="color:#8a877c; font-size:0.85rem; margin:0;">No follow-ups planned for the next 7 days.</p>
        @endforelse
    </div>
</div>
@endsection