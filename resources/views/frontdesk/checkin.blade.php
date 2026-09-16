@extends('layouts.app')
@section('content')
<h1>RFID Patient Check-In</h1>
<p style="color:var(--muted);">Scan RFID to retrieve patient records instantly</p>

<div class="grid-3">
    <div class="card">
        <h3>Scan or Enter RFID</h3>
        <form method="POST" action="{{ route('frontdesk.checkin.lookup') }}">
            @csrf
            <input type="text" name="rfid_serial" placeholder="Ready to scan..." autofocus required>
            <button class="btn" style="margin-top:12px; width:100%;">Search</button>
        </form>

        <a href="{{ route('frontdesk.quick_visit') }}" class="btn btn-secondary" style="display:block; text-align:center; margin-top:16px;">+ Walk-In Check-In (No Tag)</a>
    </div>

    @if(isset($unrecognizedTag))
    <div class="card" style="border:2px solid var(--danger);">
        <h3 style="color:var(--danger);">⚠ No Pet Connected</h3>
        <p style="font-size:0.9rem;">Tag <strong>{{ $unrecognizedTag }}</strong> isn't linked to any pet yet.</p>

        <form method="POST" action="{{ route('frontdesk.link_tag.store') }}">
            @csrf
            <input type="hidden" name="rfid_serial" value="{{ $unrecognizedTag }}">
            <label>Link this tag to a pet</label>
            <select name="pet_id" required>
                <option value="">-- Select Pet --</option>
                @foreach($unlinkedPets as $p)
                    <option value="{{ $p->id }}">{{ $p->pet_name }} ({{ $p->owner_name }}){{ $p->is_guest ? ' — not registered' : '' }}</option>
                @endforeach
            </select>
            <button class="btn" style="margin-top:12px; width:100%;">Link Tag</button>
        </form>
        <p style="font-size:0.8rem; color:var(--muted); margin-top:10px;">Don't see the pet? Register them first via Quick Visit or Client Registration.</p>
    </div>
    @elseif(isset($pet))
    <div class="card">
        <h3>{{ $pet->pet_name }} <span class="badge badge-confirmed">Tag Verified</span></h3>
        <p><strong>{{ $pet->species }} · {{ $pet->breed }}</strong>{{ $pet->age ? ' · ' . $pet->age : '' }}</p>

        <p><strong>Owner:</strong> {{ $pet->owner_name }}
            @if($pet->is_guest)<span class="badge" style="background:#F3ECE1; color:#8A6D3B;">Not registered</span>@endif
        </p>
        <p><strong>Contact:</strong> {{ $pet->owner_contact ?? '—' }}</p>

        @if($pet->is_guest)
        <a href="{{ route('frontdesk.create_account', $pet) }}" class="btn btn-secondary" style="display:block; text-align:center; margin-bottom:12px;">Create Website Account for Owner</a>
        @endif

        @if($appointment)
            <div class="alert alert-success">
                <strong>Appointment:</strong> {{ $appointment->service_type }} at {{ \Carbon\Carbon::parse($appointment->appointment_time)->format('g:i A') }}
                @if($appointment->vet)<br><strong>Vet Assigned:</strong> Dr. {{ $appointment->vet->full_name }}@endif
            </div>
        @else
            <div class="alert alert-error">No scheduled appointment today for this pet — checked in as a walk-in.</div>
        @endif

        @if($recentPreConsult)
        <div class="alert" style="background:#EAF4E2; border:1px solid #B7D3BA;">
            <strong>AI Pre-Screening submitted:</strong> {{ \Illuminate\Support\Str::limit($recentPreConsult->symptoms, 60) }} — vet should review.
        </div>
        @endif

        @if($lastVisit)
        <p style="font-size:0.85rem; color:var(--muted);"><strong>Last Visit:</strong> {{ \Carbon\Carbon::parse($lastVisit->record_date)->format('M d, Y') }} — {{ $lastVisit->diagnosis ?: 'No diagnosis noted' }}</p>
        @endif

        <a href="{{ route('vet.ehr', ['pet_id' => $pet->id]) }}" class="btn btn-secondary" style="margin-right:8px;">View EHR</a>
    </div>
    @else
    <div class="card">
        <p style="color:var(--muted); text-align:center; padding:30px 0;">Scan a tag to see patient info here.</p>
    </div>
    @endif

    <div class="card">
        <h3>Today's Check-In Log</h3>
        <table>
            <tr><th>Time</th><th>Pet</th><th>Status</th></tr>
            @forelse($todaysLog as $log)
            <tr>
                <td style="font-size:0.82rem;">{{ $log->checked_in_at->format('g:i A') }}</td>
                <td>{{ $log->pet->pet_name ?? '—' }}</td>
                <td>
                    @if($log->appointment)
                        <span class="badge badge-{{ str_replace('_','-',$log->appointment->status) }}">{{ ucfirst(str_replace('_',' ',$log->appointment->status)) }}</span>
                    @else
                        <span class="badge" style="background:#F3ECE1; color:#8A6D3B;">Walk-in</span>
                    @endif
                </td>
            </tr>
            @empty
            <tr><td colspan="3" style="color:var(--muted);">No check-ins yet today.</td></tr>
            @endforelse
        </table>

        <h3 style="margin-top:20px;">Queue Overview</h3>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <span class="badge badge-completed">Done: {{ $queueCounts['done'] }}</span>
            <span class="badge badge-checked_in">In Progress: {{ $queueCounts['in_progress'] }}</span>
            <span class="badge badge-pending">Waiting: {{ $queueCounts['waiting'] }}</span>
        </div>
    </div>
</div>
@endsection
