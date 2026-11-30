@extends('layouts.admin-portal')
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
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Records</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Find a pet or owner, then click to open the full record</p>
    </div>
</div>

<div class="panel">
    <form method="GET" action="{{ route('admin.records') }}" style="display:flex; gap:10px;">
        <input type="search" name="search" value="{{ $search }}" autocomplete="off" placeholder="Type the first letters of a pet or owner name, e.g. bro"
               style="flex:1; padding:10px 16px; border:1.5px solid var(--line); border-radius:999px; font-size:0.9rem;">
        <button type="submit" class="confirm-btn" style="width:auto; padding:10px 24px;">Search</button>
        @if($search !== '')
            <a href="{{ route('admin.records') }}" class="pill-btn" style="display:flex; align-items:center;">Clear</a>
        @endif
    </form>
</div>

<div class="panel">
    <div class="panel-head">
        <h2>{{ $search !== '' ? 'Results' : 'All pets' }} ({{ $pets->total() }})</h2>
    </div>

    @forelse($pets as $pet)
        <a class="result-row" href="{{ route('admin.records.show', ['pet' => $pet, 'search' => $search]) }}">
            <div>
                <strong>{{ $pet->pet_name }}</strong>
                @if($pet->is_guest)<span class="tag">Walk-in</span>@endif
                <div class="sub">
                    {{ $pet->species }}{{ $pet->breed ? ' · ' . $pet->breed : '' }}
                    · Owner: {{ $pet->owner_formal_name }}
                    · {{ $pet->medical_records_count }} {{ $pet->medical_records_count === 1 ? 'record' : 'records' }}
                </div>
            </div>
            <span class="arrow">›</span>
        </a>
    @empty
        <p style="color:#8a877c; font-size:0.9rem;">
            {{ $search !== '' ? 'No pet or owner names start with “' . $search . '”.' : 'No pets registered yet.' }}
        </p>
    @endforelse

    @if($pets->hasPages())
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; font-size:0.82rem;">
        <span style="color:#6b675e;">Page {{ $pets->currentPage() }} of {{ $pets->lastPage() }}</span>
        <div style="display:flex; gap:8px;">
            @if($pets->previousPageUrl())<a href="{{ $pets->previousPageUrl() }}" class="pill-btn">← Previous</a>@endif
            @if($pets->nextPageUrl())<a href="{{ $pets->nextPageUrl() }}" class="pill-btn">Next →</a>@endif
        </div>
    </div>
    @endif
</div>
@endsection