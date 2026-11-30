@extends('layouts.staff-portal')
@section('content')

@php $urgencyColors = ['High' => '#b04a3a', 'Medium' => '#b7791f', 'Low' => '#4a7a1e']; @endphp

<style>
    .result-row { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border:1.5px solid var(--line); border-radius:10px; margin-bottom:8px; text-decoration:none; color:inherit; background:#fff; }
    .result-row:hover { border-color:var(--leaf); background:#F6FAEF; }
    .result-row .sub { font-size:0.78rem; color:#8a877c; }
    .result-row .arrow { color:var(--leaf-dark); font-size:1.2rem; }
    .tag { border-radius:999px; padding:1px 9px; font-size:0.68rem; font-weight:700; background:#F3ECE1; color:#8A6D3B; margin-left:6px; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);"> Patient Records</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Type the first letters of a pet or owner name. Click a pet to open its complete health record.</p>
    </div>
</div>

<div class="panel">
    <form method="GET" action="{{ route('vet.ehr') }}" style="display:flex; gap:10px;">
        <input type="search" name="search" value="{{ $search }}" autofocus autocomplete="off" placeholder="e.g. bro → Brownie, Brown, Bronson..."
               style="flex:1; padding:11px 18px; border:1.5px solid var(--line); border-radius:999px; font-size:0.95rem;">
        <button type="submit" class="confirm-btn" style="width:auto; padding:10px 26px;">Search</button>
        @if($search !== '')
            <a href="{{ route('vet.ehr') }}" class="pill-btn" style="display:flex; align-items:center;">Clear</a>
        @endif
    </form>
</div>

@if($search !== '')
    <div class="panel">
        <div class="panel-head"><h2>Select a pet ({{ $matches->count() }})</h2></div>
        @forelse($matches as $m)
            <a class="result-row" href="{{ route('vet.patient', ['pet' => $m, 'search' => $search]) }}">
                <div>
                    <strong>{{ $m->pet_name }}</strong>@if($m->is_guest)<span class="tag">Walk-in</span>@endif
                    <div class="sub">{{ $m->species }}{{ $m->breed ? ' · ' . $m->breed : '' }} · Owner: {{ $m->owner_formal_name }}</div>
                </div>
                <span class="arrow">›</span>
            </a>
        @empty
            <p style="color:#8a877c; font-size:0.88rem;">No pet or owner names start with “{{ $search }}”.</p>
        @endforelse
    </div>
@else
<div class="portal-grid" style="grid-template-columns:1fr 1fr;">
    <div class="panel">
        <div class="panel-head"><h2> New AI chat inputs</h2></div>
        <p style="font-size:0.78rem; color:#8a877c; margin:-6px 0 10px;">Pet owners who used the AI chat in the last 14 days. Read it before the check-up.</p>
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
            <p style="color:#8a877c; font-size:0.85rem;">No new AI chat inputs.</p>
        @endforelse
    </div>

    <div class="panel">
        <div class="panel-head"><h2> Recently seen by you</h2></div>
        @forelse($recent as $r)
            <a class="result-row" href="{{ route('vet.patient', ['pet' => $r->pet_id]) }}">
                <div>
                    <strong>{{ $r->pet->pet_name }}</strong>
                    <div class="sub">{{ $r->pet->species }} · Owner: {{ $r->pet->owner_formal_name }}</div>
                    <div class="sub">Last consultation {{ \Carbon\Carbon::parse($r->record_date)->format('M d, Y') }}</div>
                </div>
                <span class="arrow">›</span>
            </a>
        @empty
            <p style="color:#8a877c; font-size:0.85rem;">No consultations yet.</p>
        @endforelse
    </div>
</div>
@endif
@endsection