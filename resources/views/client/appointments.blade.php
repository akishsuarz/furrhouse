@extends('layouts.client-portal')
@section('content')

@php
    $statusColors = ['pending' => '#b7791f', 'confirmed' => '#2a5d8a', 'checked_in' => '#6A4C9C', 'completed' => '#4a7a1e', 'cancelled' => '#b04a3a', 'no_show' => '#8a877c'];
@endphp

<div class="portal-greeting">
    <h1>My Appointments</h1>
    <p>Your upcoming visits. Need another date? You can ask the front desk to move it.</p>
</div>

<div style="background:#EAF1F8; border:1px solid #BFD3E6; color:#2a5d8a; border-radius:12px; padding:12px 16px; margin-bottom:14px; font-size:0.86rem; line-height:1.6;">
    <strong>Rescheduling:</strong> ask the front desk to move your appointment <strong>at least {{ $noticeDays }} days before</strong> the visit.
    Example: for an appointment on Dec 10, you can ask until Dec {{ 10 - $noticeDays }}. Requests are not accepted closer than that, on the day itself, or after it has passed.
    The front desk approves each request, and your current appointment stays as it is until then. A paid appointment cannot be cancelled or refunded.
</div>

@foreach($decisions as $d)
    <div style="background:{{ $d->status === 'approved' ? '#EAF4DE' : '#FBEAE7' }}; border-radius:10px; padding:10px 14px; margin-bottom:8px; font-size:0.85rem; color:{{ $d->status === 'approved' ? '#4A7A1E' : '#8E2F22' }};">
        {{ $d->status === 'approved' ? 'Approved' : 'Declined' }}:
        {{ $d->appointment->pet->pet_name ?? '' }}'s request for {{ $d->new_when }}.
        @if($d->status === 'declined' && $d->decision_note) Reason: {{ $d->decision_note }} @endif
    </div>
@endforeach

<div class="panel">
    <div class="panel-head"><h2>Upcoming ({{ $upcoming->count() }})</h2><a href="{{ route('client.book') }}" class="pill-btn" style="text-decoration:none;">Book another</a></div>

    @forelse($upcoming as $a)
        @php
            $block = $blocks[$a->id] ?? null;
            $request = $pending[$a->id] ?? null;
            $date = \Carbon\Carbon::parse($a->appointment_date);
        @endphp
        <div style="border:1.5px solid var(--line); border-radius:12px; padding:14px 16px; margin-bottom:12px;">
            <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; align-items:center;">
                <div>
                    <strong style="font-size:1rem;">{{ $date->format('l, M d, Y') }}</strong>
                    <span style="color:#6b675e;">· {{ $a->time_range }}</span>
                </div>
                <span style="background:{{ $statusColors[$a->status] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:2px 12px; font-size:0.72rem; font-weight:700;">
                    {{ $a->is_emergency ? 'Emergency · ' : '' }}{{ ucfirst(str_replace('_', ' ', $a->status)) }}
                </span>
            </div>

            <div style="margin-top:6px; font-size:0.88rem;">
                <strong>{{ $a->pet->pet_name ?? '—' }}</strong>
                <div style="color:#4a463d;">
                    @forelse($a->services as $s)• {{ $s->service_name }}<br>@empty {{ $a->service_type }} @endforelse
                </div>
                @if($a->reschedule_count > 0)
                    <div style="font-size:0.76rem; color:#8a877c; margin-top:4px;">Rescheduled {{ $a->reschedule_count }} {{ $a->reschedule_count === 1 ? 'time' : 'times' }} so far.</div>
                @endif
            </div>

            @if($request)
                <div style="background:#FFF8E5; border:1px solid #E6D3A8; border-radius:10px; padding:10px 12px; margin-top:10px; font-size:0.85rem; color:#7a5b00;">
                    <strong>Waiting for the front desk:</strong> you asked to move this to <strong>{{ $request->new_when }}</strong>.
                    Your current appointment stays until it is approved.
                    <form method="POST" action="{{ route('client.reschedule.cancel', $request) }}" style="margin-top:8px;" onsubmit="return confirm('Cancel this reschedule request?');">
                        @csrf
                        <button class="pill-btn" style="border:none; cursor:pointer;">Cancel the request</button>
                    </form>
                </div>
            @elseif($block === null)
                <div style="margin-top:10px;">
                    <a href="{{ route('client.reschedule', $a) }}" class="confirm-btn" style="width:auto; padding:9px 22px; display:inline-block; text-decoration:none;">Reschedule</a>
                    <span style="font-size:0.76rem; color:#8a877c; margin-left:8px;">You can ask until {{ $reschedule->lastRequestDay($a)->format('M d') }}.</span>
                </div>
            @else
                <div style="margin-top:10px; font-size:0.8rem; color:#8a877c;">Reschedule is not available: {{ $block }}</div>
            @endif

            @if($a->payment && $a->payment->status !== 'paid')
                <div style="margin-top:8px;"><a href="{{ route('client.payment', $a) }}" class="pill-btn" style="text-decoration:none;">Payment: {{ $a->payment->status_label }}</a></div>
            @endif
        </div>
    @empty
        <p style="color:#8a877c; font-size:0.9rem; margin:0;">No upcoming appointments. <a href="{{ route('client.book') }}">Book one</a>.</p>
    @endforelse
</div>

<div class="panel">
    <div class="panel-head"><h2>Recent history</h2></div>
    @forelse($history as $a)
        <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; padding:9px 0; border-bottom:1px solid var(--line); font-size:0.86rem;">
            <div>
                <strong>{{ \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') }}</strong> · {{ $a->pet->pet_name ?? '' }}
                <div style="color:#8a877c; font-size:0.78rem;">{{ \Illuminate\Support\Str::limit($a->service_type, 70) }}</div>
                @if($a->status === 'no_show' && $a->no_show_reason)<div style="color:#8a877c; font-size:0.76rem;">Reason: {{ $a->no_show_reason }}</div>@endif
            </div>
            <span style="background:{{ $statusColors[$a->status] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:2px 12px; font-size:0.7rem; font-weight:700; align-self:center;">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span>
        </div>
    @empty
        <p style="color:#8a877c; font-size:0.88rem; margin:0;">No past appointments yet.</p>
    @endforelse
</div>
@endsection