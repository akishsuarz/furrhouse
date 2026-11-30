@extends('layouts.frontdesk-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">RFID Patient Check-In</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Scan RFID to retrieve patient records instantly</p>
    </div>
</div>

<div class="stat-row">
    <span class="status-pill done">Done: {{ $queueCounts['done'] }}</span>
    <span class="status-pill in-progress">In Progress: {{ $queueCounts['in_progress'] }}</span>
    <span class="status-pill pending">Waiting: {{ $queueCounts['waiting'] }}</span>
</div>

<div class="portal-grid" style="grid-template-columns:1fr 1.2fr 1fr;">
    <div class="panel">
        <div class="panel-head"><h2>Scan or Enter RFID</h2></div>
        <form method="POST" action="{{ route('frontdesk.checkin.lookup') }}">
            @csrf
            <input type="text" name="rfid_serial" placeholder="Ready to scan..." autofocus required
                   style="width:100%; padding:12px 14px; border:1.5px solid var(--line); border-radius:8px; font-size:0.95rem; margin-bottom:12px;">
            <button class="confirm-btn">Search</button>
        </form>

        <a href="{{ route('frontdesk.quick_visit') }}" class="pill-btn" style="display:block; text-align:center; margin-top:14px; text-decoration:none;">Walk-In Check-In (No Tag)</a>
    </div>

    @if(isset($unrecognizedTag))
    <div class="panel" style="border-color:var(--danger); background:#FBEAE5;">
        <div class="panel-head"><h2 style="color:var(--danger);">No Pet Connected</h2></div>
        <p style="font-size:0.88rem;">Tag <strong>{{ $unrecognizedTag }}</strong> isn't linked to any pet yet.</p>

        <form method="POST" action="{{ route('frontdesk.link_tag.store') }}">
            @csrf
            <input type="hidden" name="rfid_serial" value="{{ $unrecognizedTag }}">
            <label style="font-size:0.85rem; font-weight:600; display:block; margin:10px 0 4px;">Link this tag to a pet</label>
            <select name="pet_id" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px;">
                <option value="">-- Select Pet --</option>
                @foreach($unlinkedPets as $p)
                    <option value="{{ $p->id }}">{{ $p->pet_name }} ({{ $p->owner_name }}){{ $p->is_guest ? ' — not registered' : '' }}</option>
                @endforeach
            </select>
            <button class="confirm-btn">Link Tag</button>
        </form>
        <p style="font-size:0.78rem; color:#8A6D3B; margin-top:10px;">Don't see the pet? Register them first via Registration.</p>
    </div>
    @elseif(isset($pet))
    <div class="panel">
        <div class="panel-head">
            <h2>{{ $pet->pet_name }}</h2>
            <span class="status-pill active">Tag Verified</span>
        </div>
        <p style="font-size:0.85rem;">{{ $pet->species }} · {{ $pet->breed }}{{ $pet->age ? ' · ' . $pet->age : '' }}</p>

        <p style="font-size:0.85rem;"><strong>Owner:</strong> {{ $pet->owner_name }}
            @if($pet->is_guest)<span class="status-pill low">Not registered</span>@endif
        </p>
        <p style="font-size:0.85rem;"><strong>Contact:</strong> {{ $pet->owner_contact ?? '—' }}</p>

        @if($pet->is_guest)
        <a href="{{ route('frontdesk.create_account', $pet) }}" class="pill-btn" style="display:block; text-align:center; margin-bottom:12px; text-decoration:none;">Create Website Account for Owner</a>
        @endif

        @if($appointment)
            <div class="portal-alert-success">
                <strong>Appointment:</strong> {{ $appointment->service_type }} at {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('g:i A') }}
                @if($appointment->vet)<br><strong>Vet:</strong> Dr. {{ $appointment->vet->full_name }}@endif
            </div>
        @else
            <div class="portal-alert-error">No scheduled appointment today — checked in as walk-in.</div>
        @endif

        @if($recentPreConsult)
        <div style="background:#EAF4E2; border:1px solid #B7D3BA; border-radius:8px; padding:10px 14px; font-size:0.82rem; margin-bottom:10px;">
            <strong>AI Pre-Screening submitted:</strong> {{ \Illuminate\Support\Str::limit($recentPreConsult->symptoms, 60) }}
        </div>
        @endif

        @if($lastVisit)
        <p style="font-size:0.82rem; color:#6b675e;"><strong>Last Visit:</strong> {{ \Carbon\Carbon::parse($lastVisit->record_date)->format('M d, Y') }} — {{ $lastVisit->diagnosis ?: 'No diagnosis noted' }}</p>
        @endif

        <a href="{{ route('vet.ehr', ['pet_id' => $pet->id]) }}" class="pill-btn" style="text-decoration:none;">View EHR</a>
    </div>
    @else
    <div class="panel" style="display:flex; align-items:center; justify-content:center; color:#8a877c; font-size:0.9rem;">
        Scan a tag to see patient info here.
    </div>
    @endif

    <div class="panel">
        <div class="panel-head"><h2>Today's Check-In Log</h2></div>
        <table class="admin-table">
            <tr><th>Time</th><th>Pet</th><th>Status</th></tr>
            @forelse($todaysLog as $log)
            <tr>
                <td style="font-size:0.8rem;">{{ $log->checked_in_at->format('g:i A') }}</td>
                <td>{{ $log->pet->pet_name ?? '—' }}</td>
                <td>
                    @if($log->appointment)
                        <span class="status-pill {{ str_replace('_','-',$log->appointment->status) }}">{{ ucfirst(str_replace('_',' ',$log->appointment->status)) }}</span>
                    @else
                        <span class="status-pill low">Walk-in</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="3" style="color:#8a877c;">No check-ins yet today.</td></tr>
            @endforelse
        </table>
    </div>
</div>
@endsection
