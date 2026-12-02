@extends('layouts.admin-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Appointments</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">
            {{ $allDates ? 'Every date' : $date->format('l, F j, Y') }} · {{ $total }} {{ $total === 1 ? 'appointment' : 'appointments' }}
        </p>
    </div>
    <div class="admin-topbar-icons">
        <a href="{{ route('admin.dashboard') }}" class="pill-btn" style="text-decoration:none;">← Back to Dashboard</a>
    </div>
</div>

<div class="panel">
    <form method="GET" action="{{ route('admin.appointments') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin-bottom:14px;">
        <input type="date" name="date" value="{{ $allDates ? '' : $date->toDateString() }}" style="padding:7px 12px; border:1.5px solid var(--line); border-radius:999px; font-size:0.85rem;">
        <input type="search" name="q" value="{{ $search }}" placeholder="Pet or owner name" style="padding:7px 14px; border:1.5px solid var(--line); border-radius:999px; font-size:0.85rem; min-width:200px;">
        @if($status !== '')<input type="hidden" name="status" value="{{ $status }}">@endif
        <button type="submit" class="pill-btn" style="cursor:pointer; padding:8px 16px;">Show</button>
        <a href="{{ route('admin.appointments', ['date' => 'all']) }}" class="pill-btn" style="text-decoration:none; padding:8px 16px;">All dates</a>
        <a href="{{ route('admin.appointments') }}" class="pill-btn" style="text-decoration:none; padding:8px 16px;">Today</a>
    </form>

    @php $tabQuery = array_filter(['date' => $allDates ? 'all' : $date->toDateString(), 'q' => $search]); @endphp
    <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:14px;">
        <a href="{{ route('admin.appointments', $tabQuery) }}" class="status-pill {{ $status === '' ? 'done' : '' }}" style="text-decoration:none; {{ $status === '' ? '' : 'background:#fff; color:#6b675e;' }}">All ({{ $total }})</a>
        @foreach($statuses as $key => $label)
            @if(($counts[$key] ?? 0) > 0 || $status === $key)
                <a href="{{ route('admin.appointments', $tabQuery + ['status' => $key]) }}" class="status-pill {{ str_replace('_', '-', $key) }}" style="text-decoration:none; {{ $status === $key ? 'box-shadow:0 0 0 2px var(--leaf);' : '' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
            @endif
        @endforeach
    </div>

    <table class="admin-table">
        <tr>
            @if($allDates)<th>Date</th>@endif
            <th>Time</th><th>Pet</th><th>Owner</th><th>Service</th><th>Vet</th><th>Status</th>
        </tr>
        @forelse($appointments as $a)
        <tr>
            @if($allDates)<td>{{ \Carbon\Carbon::parse($a->appointment_date)->format('M d, Y') }}</td>@endif
            <td>{{ \Carbon\Carbon::parse($a->appointment_time)->format('g:i A') }}</td>
            <td>{{ $a->pet->pet_name ?? '—' }}</td>
            <td>{{ $a->client->full_name ?? '—' }}</td>
            <td>{{ $a->services->count() ? $a->services->pluck('service_name')->join(', ') : ($a->service_type ?: '—') }}</td>
            <td>{{ $a->vet->full_name ?? '—' }}</td>
            <td><span class="status-pill {{ str_replace('_', '-', $a->status) }}">{{ $statuses[$a->status] ?? ucfirst(str_replace('_', ' ', $a->status)) }}</span></td>
        </tr>
        @empty
        <tr><td colspan="{{ $allDates ? 7 : 6 }}" style="color:#8a877c;">No appointments found.</td></tr>
        @endforelse
    </table>

    @include('partials.pager', ['paginator' => $appointments])
</div>
@endsection
