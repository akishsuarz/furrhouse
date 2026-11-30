@extends('layouts.frontdesk-portal')
@section('content')

<style>
    .result-row { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border:1.5px solid var(--line); border-radius:10px; margin-bottom:8px; text-decoration:none; color:inherit; background:#fff; }
    .result-row:hover { border-color:var(--leaf); background:#F6FAEF; }
    .result-row .sub { font-size:0.78rem; color:#8a877c; }
    .result-row .arrow { color:var(--leaf-dark); font-size:1.2rem; }
</style>

<div style="margin-bottom:12px;">
    <a href="{{ $backUrl }}" class="pill-btn">← Back to search results</a>
</div>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);"> {{ $ownerName }}</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Pet owner{{ $walkin ? ' (walk-in, no online account yet)' : '' }}</p>
    </div>
    @if($walkin && $accountPet)
    <div class="admin-topbar-icons">
        <a href="{{ route('frontdesk.create_account', ['pet' => $accountPet, 'back' => request()->getRequestUri()]) }}" class="pill-btn" style="text-decoration:none;">Create online account</a>
    </div>
    @endif
</div>

<div class="panel">
    <div style="font-size:0.9rem; line-height:1.8;">
        <div><strong>Contact:</strong> {{ $contact ?: '—' }}</div>
        @if($email)<div><strong>Email:</strong> {{ $email }}</div>@endif
        <div><strong>Online account:</strong> {{ $walkin ? 'None yet' : ($accountActive ? 'Active' : 'Deactivated') }}</div>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h2>🐾 Pets ({{ $pets->count() }})</h2></div>
    @forelse($pets as $p)
        {{-- "back" brings the user back to this owner page from the pet page --}}
        <a class="result-row" href="{{ route('frontdesk.find.pet', ['pet' => $p, 'q' => $q, 'back' => request()->getRequestUri()]) }}">
            <div>
                <strong>{{ $p->pet_name }}</strong>
                <div class="sub">{{ $p->species }}{{ $p->breed ? ' · ' . $p->breed : '' }}{{ $p->size_label ? ' · ' . $p->size_label : '' }}</div>
            </div>
            <span class="arrow">›</span>
        </a>
    @empty
        <p style="color:#8a877c; font-size:0.85rem;">No pets registered under this owner.</p>
    @endforelse
</div>
@endsection