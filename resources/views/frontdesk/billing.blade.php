@extends('layouts.frontdesk-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $tabs = ['draft' => 'To arrange', 'unpaid' => 'Awaiting payment', 'paid' => 'Paid'];
    $statusColors = ['draft' => '#b7791f', 'unpaid' => '#2a5d8a', 'paid' => '#4a7a1e'];
@endphp

<style>
    .result-row { display:flex; justify-content:space-between; align-items:center; gap:10px; padding:12px 14px; border:1.5px solid var(--line); border-radius:10px; margin-bottom:8px; text-decoration:none; color:inherit; background:#fff; }
    .result-row:hover { border-color:var(--leaf); background:#F6FAEF; }
    .result-row .sub { font-size:0.78rem; color:#8a877c; }
    .result-row .arrow { color:var(--leaf-dark); font-size:1.2rem; }
    .bill-tab { padding:8px 16px; border-radius:999px; border:1.5px solid var(--line); text-decoration:none; font-size:0.84rem; font-weight:600; color:#4a463d; }
    .bill-tab.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .tag { border-radius:999px; padding:1px 9px; font-size:0.68rem; font-weight:700; background:#F3ECE1; color:#8A6D3B; margin-left:6px; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Billing</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Arrange each bill, finalize it, then take payment. Every payment issues a digital receipt.</p>
    </div>
</div>

<div class="stat-row">
    <div class="stat-card"><div class="num">{{ $counts['draft'] ?? 0 }}</div><div class="label">Bills to arrange</div></div>
    <div class="stat-card"><div class="num">{{ $money($awaiting) }}</div><div class="label">Awaiting payment</div></div>
    <div class="stat-card"><div class="num">{{ $money($paidToday) }}</div><div class="label">Paid today</div></div>
</div>

{{-- ============ Start a bill ============ --}}
<div class="panel">
    <div class="panel-head"><h2>Start a bill</h2></div>

    <form method="GET" action="{{ route('frontdesk.billing') }}" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:12px;">
        <input type="search" name="search" value="{{ $search }}" autocomplete="off" placeholder="Scan RFID or type the first letters of a pet or owner name"
               style="flex:1; min-width:260px; padding:10px 16px; border:1.5px solid var(--line); border-radius:999px; font-size:0.9rem;">
        <button class="confirm-btn" style="width:auto; padding:10px 24px;">Search</button>
        @if($search !== '' || $pet)
            <a href="{{ route('frontdesk.billing') }}" class="pill-btn" style="display:flex; align-items:center; text-decoration:none;">Clear</a>
        @endif
    </form>

    @if($pet)
        {{-- A pet was chosen: bill one of its appointments, or start a walk-in bill --}}
        @if(request('pet') && $search !== '')
            <a href="{{ route('frontdesk.billing', ['search' => $search]) }}" class="pill-btn" style="text-decoration:none; display:inline-block; margin-bottom:10px;">← Back to search results</a>
        @endif

        <div style="background:var(--leaf-pale); border-radius:10px; padding:10px 14px; margin-bottom:12px; font-size:0.9rem;">
            <strong>{{ $pet->pet_name }}</strong> · {{ $pet->species }} · Owner: {{ $pet->owner_formal_name }}{{ $pet->is_guest ? ' (walk-in)' : '' }}
        </div>

        <h3 style="font-size:0.85rem; color:var(--leaf-dark); margin:0 0 6px;">Appointments without a bill</h3>
        @forelse($petAppointments as $a)
            <form method="POST" action="{{ route('frontdesk.bill.start') }}" style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 12px; border:1.5px solid var(--line); border-radius:10px; margin-bottom:8px;">
                @csrf
                <input type="hidden" name="appointment_id" value="{{ $a->id }}">
                <div style="font-size:0.88rem;">
                    <strong>{{ \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') }}</strong> · {{ $a->time_range }}
                    <div style="font-size:0.78rem; color:#8a877c;">{{ $a->service_type }} · {{ ucfirst(str_replace('_', ' ', $a->status)) }}</div>
                </div>
                <button class="confirm-btn" style="width:auto; padding:8px 18px; margin:0;">Bill this appointment</button>
            </form>
        @empty
            <p style="font-size:0.85rem; color:#8a877c;">No appointments waiting for a bill.</p>
        @endforelse

        <form method="POST" action="{{ route('frontdesk.bill.start') }}" style="margin-top:8px;">
            @csrf
            <input type="hidden" name="pet_id" value="{{ $pet->id }}">
            <button class="pill-btn" style="cursor:pointer;">Walk-in bill without an appointment</button>
        </form>

    @elseif($search !== '')
        <h3 style="font-size:0.85rem; color:var(--leaf-dark); margin:0 0 6px;">Select a pet ({{ $matches->count() }})</h3>
        @forelse($matches as $m)
            <a class="result-row" href="{{ route('frontdesk.billing', ['pet' => $m->id, 'search' => $search]) }}">
                <div>
                    <strong>{{ $m->pet_name }}</strong>@if($m->is_guest)<span class="tag">Walk-in</span>@endif
                    <div class="sub">{{ $m->species }} · Owner: {{ $m->owner_formal_name }}</div>
                </div>
                <span class="arrow">›</span>
            </a>
        @empty
            <p style="color:#8a877c; font-size:0.88rem;">No pet or owner names start with “{{ $search }}”.</p>
        @endforelse

    @else
        <h3 style="font-size:0.85rem; color:var(--leaf-dark); margin:0 0 6px;">Appointments ready to bill (last 7 days)</h3>
        @forelse($ready as $a)
            <form method="POST" action="{{ route('frontdesk.bill.start') }}" style="display:flex; justify-content:space-between; align-items:center; gap:10px; padding:10px 12px; border:1.5px solid var(--line); border-radius:10px; margin-bottom:8px; flex-wrap:wrap;">
                @csrf
                <input type="hidden" name="appointment_id" value="{{ $a->id }}">
                <div style="font-size:0.88rem;">
                    <strong>{{ $a->pet->pet_name ?? '—' }}</strong>
                    <span style="color:#8a877c; font-size:0.8rem;">· {{ $a->client->formal_name ?? ($a->pet->owner_formal_name ?? '—') }}</span>
                    <div style="font-size:0.78rem; color:#8a877c;">{{ \Carbon\Carbon::parse($a->appointment_date)->format('M d') }} · {{ \Illuminate\Support\Str::limit($a->service_type, 60) }} · {{ ucfirst(str_replace('_', ' ', $a->status)) }}</div>
                </div>
                <button class="confirm-btn" style="width:auto; padding:8px 18px; margin:0;">Create bill</button>
            </form>
        @empty
            <p style="font-size:0.88rem; color:#8a877c; margin:0;">Nothing waiting. Search for a pet above to bill a walk-in.</p>
        @endforelse
    @endif
</div>

{{-- ============ Bills by stage ============ --}}
<div style="display:flex; gap:8px; flex-wrap:wrap; margin:6px 0 12px;">
    @foreach($tabs as $key => $label)
        <a href="{{ route('frontdesk.billing', ['tab' => $key]) }}" class="bill-tab {{ $tab === $key ? 'active' : '' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
    @endforeach
</div>

<div class="panel">
    <table class="admin-table">
        <tr><th>Bill</th><th>Pet &amp; owner</th><th>Items</th><th>Total</th><th>{{ $tab === 'paid' ? 'Paid' : 'Balance due' }}</th><th></th></tr>
        @forelse($bills as $b)
        <tr>
            <td>
                <strong>{{ $b->bill_no ?: '#' . $b->id }}</strong>
                @if($b->has_surgery)<span class="tag" style="background:#EDE4F6; color:#6A4C9C;">Surgery</span>@endif
                <div style="font-size:0.74rem; color:#8a877c;">{{ $b->created_at->format('M d, Y') }}</div>
            </td>
            <td>
                <strong>{{ $b->pet->pet_name ?? '—' }}</strong>
                <div style="font-size:0.76rem; color:#8a877c;">{{ $b->client->formal_name ?? ($b->pet->owner_formal_name ?? '—') }}</div>
            </td>
            <td style="font-size:0.82rem;">{{ $b->billingItems->count() }} {{ $b->billingItems->count() === 1 ? 'item' : 'items' }}</td>
            <td style="font-weight:700;">{{ $money($b->total_amount) }}</td>
            <td style="font-size:0.84rem;">
                @if($tab === 'paid')
                    {{ $b->paid_at ? $b->paid_at->format('M d, Y') : '—' }}
                    <div style="font-size:0.72rem; color:#8a877c;">{{ $b->receipt_no }}</div>
                @else
                    {{ $money($b->balance_due) }}
                @endif
            </td>
            <td><a href="{{ route('frontdesk.bill.show', $b) }}" class="pill-btn" style="text-decoration:none;">Open</a></td>
        </tr>
        @empty
        <tr><td colspan="6" style="color:#8a877c;">No bills here yet.</td></tr>
        @endforelse
    </table>

    @if($bills->hasPages())
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; font-size:0.82rem;">
        <span style="color:#6b675e;">Page {{ $bills->currentPage() }} of {{ $bills->lastPage() }}</span>
        <div style="display:flex; gap:8px;">
            @if($bills->previousPageUrl())<a href="{{ $bills->previousPageUrl() }}" class="pill-btn">← Previous</a>@endif
            @if($bills->nextPageUrl())<a href="{{ $bills->nextPageUrl() }}" class="pill-btn">Next →</a>@endif
        </div>
    </div>
    @endif
</div>
@endsection