@extends('layouts.frontdesk-portal')
@section('content')

<style>
    .result-row { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border:1.5px solid var(--line); border-radius:10px; margin-bottom:8px; text-decoration:none; color:inherit; background:#fff; }
    .result-row:hover { border-color:var(--leaf); background:#F6FAEF; }
    .result-row .sub { font-size:0.78rem; color:#8a877c; }
    .result-row .arrow { color:var(--leaf-dark); font-size:1.2rem; }
    .tag { border-radius:999px; padding:1px 9px; font-size:0.68rem; font-weight:700; background:#F3ECE1; color:#8A6D3B; margin-left:6px; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Find Pet / Owner</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Type the first letters of a pet or owner name. Click a result to see the details and book an appointment.</p>
    </div>
</div>

<div class="panel">
    <form method="GET" action="{{ route('frontdesk.find') }}" style="display:flex; gap:10px;">
        <input type="search" name="q" value="{{ $q }}" autofocus autocomplete="off" placeholder="e.g. bro → Brownie, Brown, Bronson..."
               style="flex:1; padding:11px 18px; border:1.5px solid var(--line); border-radius:999px; font-size:0.95rem;">
        <button type="submit" class="confirm-btn" style="width:auto; padding:10px 26px;">Search</button>
        @if($q !== '')
            <a href="{{ route('frontdesk.find') }}" class="pill-btn" style="display:flex; align-items:center;">Clear</a>
        @endif
    </form>
</div>

@if($q === '')
    <div class="panel">
        <p style="color:#8a877c; font-size:0.9rem; margin:0;">Start typing a name above. You don't need the full name: "bro" finds every pet or owner whose name starts with "bro".</p>
    </div>
@else
<div class="portal-grid" style="grid-template-columns:1fr 1fr;">
    <div class="panel">
        <div class="panel-head"><h2>Pets ({{ $pets->count() }})</h2></div>
        @forelse($pets as $p)
            <a class="result-row" href="{{ route('frontdesk.find.pet', ['pet' => $p, 'q' => $q]) }}">
                <div>
                    <strong>{{ $p->pet_name }}</strong>
                    <div class="sub">{{ $p->species }} · Owner: {{ $p->owner_formal_name }}</div>
                </div>
                <span class="arrow">›</span>
            </a>
        @empty
            <p style="color:#8a877c; font-size:0.85rem;">No pet names start with “{{ $q }}”.</p>
        @endforelse
    </div>

    <div class="panel">
        <div class="panel-head"><h2> Pet owners ({{ $owners->count() }})</h2></div>
        @forelse($owners as $o)
            <a class="result-row" href="{{ $o->type === 'user' ? route('frontdesk.find.owner', ['user' => $o->id, 'q' => $q]) : route('frontdesk.find.guest', ['pet' => $o->id, 'q' => $q]) }}">
                <div>
                    <strong>{{ $o->name }}</strong>@if($o->walkin)<span class="tag">Walk-in</span>@endif
                    <div class="sub">{{ $o->pets }} {{ $o->pets === 1 ? 'pet' : 'pets' }}{{ $o->contact ? ' · ' . $o->contact : '' }}</div>
                </div>
                <span class="arrow">›</span>
            </a>
        @empty
            <p style="color:#8a877c; font-size:0.85rem;">No owner names start with “{{ $q }}”.</p>
        @endforelse
    </div>
</div>
@endif
@endsection