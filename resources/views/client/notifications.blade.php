@extends('layouts.client-portal')
@section('content')

@php
    $tabs = ['new' => 'New', 'earlier' => 'Earlier', 'done' => 'Done'];
    $icons = [
        'payment_verified' => '', 'payment_rejected' => '', 'vaccination_declined' => '', 'vaccination_reminder' => '',
       'receipt_issued' => '', 'bill_ready' => '', 'appointment_no_show' => '', 'appointment_rescheduled' => '',
    ];
    $buttons = [
        'vaccination_declined' => 'Book vaccination', 'vaccination_reminder' => 'Book vaccination',
        'receipt_issued' => 'View receipt', 'bill_ready' => 'View & pay', 'appointment_no_show' => 'Book again', 'appointment_rescheduled' => 'My appointments',
    ];
    $empty = [
        'new' => "You're all caught up. New notifications appear here.",
        'earlier' => 'Notifications you have read appear here.',
        'done' => 'Notifications you mark as Done appear here.',
    ];
@endphp

<style>
    .ntab { padding:9px 20px; border-radius:999px; border:1.5px solid var(--line); text-decoration:none; font-size:0.88rem; font-weight:700; color:#4a463d; background:#fff; }
    .ntab.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .nbadge { background:#c0392b; color:#fff; border-radius:999px; padding:0 8px; font-size:0.7rem; margin-left:6px; }
    .ntab.active .nbadge { background:#fff; color:var(--leaf-dark); }
</style>

<div class="portal-greeting">
    <h1>Notifications</h1>
    <p>Updates about your appointments, payments, receipts and your pets' vaccinations.</p>
</div>

<div style="display:flex; gap:8px; flex-wrap:wrap; justify-content:space-between; align-items:center; margin-bottom:12px;">
    <div style="display:flex; gap:8px; flex-wrap:wrap;">
        @foreach($tabs as $key => $label)
            <a href="{{ route('client.notifications', ['tab' => $key]) }}" class="ntab {{ $tab === $key ? 'active' : '' }}">
                {{ $label }}@if($counts[$key] > 0)<span class="nbadge">{{ $counts[$key] }}</span>@endif
            </a>
        @endforeach
    </div>

    @if($counts['new'] > 0)
    <form method="POST" action="{{ route('client.notifications.read_all') }}" style="margin:0;">
        @csrf
        <button type="submit" class="pill-btn" style="border:none; cursor:pointer;">Mark all as read</button>
    </form>
    @endif
</div>

<div class="panel">
    @forelse($notifications as $n)
        @php
            $type = $n->data['type'] ?? '';
            $isNew = $n->read_at === null && $n->archived_at === null;
            $hasLink = !empty($n->data['url']);
        @endphp
        <div style="display:flex; gap:12px; padding:14px 8px; border-bottom:1px solid var(--line); {{ $isNew ? 'background:#F6FAEF;' : '' }}">
            <div style="font-size:1.5rem;">{{ $icons[$type] ?? '' }}</div>
            <div style="flex:1;">
                <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                    <strong style="font-size:0.94rem;">
                        {{ $n->data['title'] ?? 'Notification' }}
                        @if($isNew)<span style="background:#c0392b; color:#fff; border-radius:999px; padding:1px 8px; font-size:0.66rem; margin-left:6px;">NEW</span>@endif
                    </strong>
                    <span style="font-size:0.75rem; color:#8a877c;" title="{{ $n->created_at->format('M d, Y g:i A') }}">{{ $n->created_at->diffForHumans() }}</span>
                </div>
                <div style="font-size:0.86rem; color:#4a463d; margin-top:3px;">{{ $n->data['message'] ?? '' }}</div>

                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:10px;">
                    @if($hasLink)
                        <a href="{{ route('client.notifications.open', $n->id) }}" class="pill-btn" style="text-decoration:none;">{{ $buttons[$type] ?? 'View details' }}</a>
                    @endif

                    @if($n->archived_at === null)
                        @if($n->read_at === null)
                            <form method="POST" action="{{ route('client.notifications.read', $n->id) }}" style="margin:0;">
                                @csrf
                                <button type="submit" class="pill-btn" style="border:none; cursor:pointer;">Mark as read</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('client.notifications.done', $n->id) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="confirm-btn" style="width:auto; padding:7px 18px; margin:0;">Done</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('client.notifications.restore', $n->id) }}" style="margin:0;">
                            @csrf
                            <button type="submit" class="pill-btn" style="border:none; cursor:pointer;">Move back</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <p style="color:#8a877c; font-size:0.9rem; margin:0;">{{ $empty[$tab] }}</p>
    @endforelse

    @if($notifications->hasPages())
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; font-size:0.82rem;">
        <span style="color:#6b675e;">Page {{ $notifications->currentPage() }} of {{ $notifications->lastPage() }}</span>
        <div style="display:flex; gap:8px;">
            @if($notifications->previousPageUrl())<a href="{{ $notifications->previousPageUrl() }}" class="pill-btn">← Newer</a>@endif
            @if($notifications->nextPageUrl())<a href="{{ $notifications->nextPageUrl() }}" class="pill-btn">Older →</a>@endif
        </div>
    </div>
    @endif
</div>
@endsection