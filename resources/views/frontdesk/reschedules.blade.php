@extends('layouts.frontdesk-portal')
@section('content')

@php
    $statusColors = ['approved' => '#4a7a1e', 'declined' => '#b04a3a', 'cancelled' => '#8a877c'];
@endphp

<style>
    .rs-tab { padding:8px 18px; border-radius:999px; border:1.5px solid var(--line); text-decoration:none; font-size:0.86rem; font-weight:700; color:#4a463d; }
    .rs-tab.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .sch-input { padding:7px 10px; border:1.5px solid var(--line); border-radius:8px; font-size:0.82rem; background:#fff; font-family:inherit; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Reschedules</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Requests from pet owners to move an appointment. To move one yourself, use <strong>Reschedule</strong> in the Schedule tab.</p>
    </div>
</div>

<div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px;">
    <a href="{{ route('frontdesk.reschedules') }}" class="rs-tab {{ $tab === 'pending' ? 'active' : '' }}">Waiting ({{ $pending->count() }})</a>
    <a href="{{ route('frontdesk.reschedules', ['tab' => 'history']) }}" class="rs-tab {{ $tab === 'history' ? 'active' : '' }}">History ({{ $historyCount }})</a>
</div>

@if($tab === 'pending')
<div class="panel">
    @forelse($pending as $r)
        @php $a = $r->appointment; @endphp
        <div style="border:1.5px solid var(--line); border-radius:12px; padding:14px 16px; margin-bottom:12px;">
            <div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                <div>
                    <strong style="font-size:1rem;">{{ $a->pet->pet_name ?? '—' }}</strong>
                    <span style="color:#8a877c; font-size:0.82rem;">· {{ $r->client->formal_name ?? ($a->pet->owner_formal_name ?? '—') }} · asked {{ $r->created_at->diffForHumans() }}</span>
                    <div style="font-size:0.82rem; color:#4a463d; margin-top:2px;">
                        @foreach($a->services as $s)• {{ $s->service_name }} @endforeach
                        @if($a->vet) · Dr. {{ $a->vet->full_name }}@endif
                    </div>
                </div>
                <div style="font-size:0.78rem; color:#8a877c;">Moved {{ $a->reschedule_count }} time(s) before</div>
            </div>

            <div style="display:flex; gap:14px; align-items:center; flex-wrap:wrap; margin-top:10px; font-size:0.92rem;">
                <div style="background:#F3F1EA; border-radius:10px; padding:8px 14px;"><div style="font-size:0.68rem; color:#8a877c; font-weight:700;">NOW</div>{{ $r->old_when }}</div>
                <div style="font-size:1.4rem; color:var(--leaf-dark);">→</div>
                <div style="background:#EAF4DE; border-radius:10px; padding:8px 14px;"><div style="font-size:0.68rem; color:#4A7A1E; font-weight:700;">REQUESTED</div><strong>{{ $r->new_when }}</strong></div>
            </div>

            @if($r->reason)
                <p style="background:#FAF8F2; border-radius:8px; padding:8px 12px; font-size:0.84rem; margin:10px 0 0;"><strong>Reason:</strong> {{ $r->reason }}</p>
            @endif

            <div style="margin-top:10px; font-size:0.82rem; font-weight:700; color:{{ $r->check['ok'] ? '#4a7a1e' : '#b04a3a' }};">
                {{ $r->check['ok'] ? '✔' : '✖' }} {{ $r->check['note'] }}
            </div>

            <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:12px; align-items:flex-start;">
                <form method="POST" action="{{ route('frontdesk.reschedules.approve', $r) }}" style="margin:0;" onsubmit="return confirm('Approve and move the appointment?');">
                    @csrf
                    <button class="confirm-btn" style="width:auto; padding:9px 24px; margin:0;" {{ $r->check['ok'] ? '' : 'disabled' }}>Approve</button>
                </form>

                <details>
                    <summary class="pill-btn" style="cursor:pointer; display:inline-block; color:var(--danger);">✖ Decline</summary>
                    <form method="POST" action="{{ route('frontdesk.reschedules.decline', $r) }}" style="margin-top:8px; display:flex; gap:6px;">
                        @csrf
                        <input type="text" name="note" required maxlength="200" class="sch-input" style="min-width:260px;" placeholder="Reason for the pet owner">
                        <button class="pill-btn" style="border:none; cursor:pointer; color:var(--danger);">Send</button>
                    </form>
                </details>
            </div>
        </div>
    @empty
        <p style="color:#8a877c; font-size:0.9rem; margin:0;">No reschedule requests are waiting.</p>
    @endforelse
</div>
@else
<div class="panel">
    <table class="admin-table">
        <tr><th>Pet &amp; owner</th><th>Moved</th><th>Who</th><th>Result</th><th>Notes</th></tr>
        @forelse($history as $r)
        @php $a = $r->appointment; @endphp
        <tr>
            <td><strong>{{ $a->pet->pet_name ?? '—' }}</strong><div style="font-size:0.76rem; color:#8a877c;">{{ $r->client->formal_name ?? ($a->pet->owner_formal_name ?? '—') }}</div></td>
            <td style="font-size:0.82rem;">{{ $r->old_when }}<br>→ <strong>{{ $r->new_when }}</strong></td>
            <td style="font-size:0.8rem;">{{ $r->source === 'client' ? 'Pet owner asked' : 'Front desk moved it' }}<div style="color:#8a877c;">{{ $r->created_at->format('M d, g:i A') }}</div></td>
            <td>
                <span style="background:{{ $statusColors[$r->status] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:2px 10px; font-size:0.7rem; font-weight:700;">{{ ucfirst($r->status) }}</span>
                @if($r->decider)<div style="font-size:0.74rem; color:#8a877c;">by {{ $r->decider->full_name }}</div>@endif
            </td>
            <td style="font-size:0.8rem;">
                @if($r->reason)<div>Owner: {{ $r->reason }}</div>@endif
                @if($r->decision_note)<div style="color:#8a877c;">{{ $r->decision_note }}</div>@endif
            </td>
        </tr>
        @empty
        <tr><td colspan="5" style="color:#8a877c;">Nothing here yet.</td></tr>
        @endforelse
    </table>

    @if($history && $history->hasPages())
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; font-size:0.82rem;">
        <span style="color:#6b675e;">Page {{ $history->currentPage() }} of {{ $history->lastPage() }}</span>
        <div style="display:flex; gap:8px;">
            @if($history->previousPageUrl())<a href="{{ $history->previousPageUrl() }}" class="pill-btn">← Newer</a>@endif
            @if($history->nextPageUrl())<a href="{{ $history->nextPageUrl() }}" class="pill-btn">Older →</a>@endif
        </div>
    </div>
    @endif
</div>
@endif
@endsection