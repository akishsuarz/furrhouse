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

        @if($appointments->isEmpty())
            <div class="portal-alert-error" style="margin-bottom:10px;">No appointment today for {{ $pet->pet_name }}.</div>
            @if($walkedInToday)
                <p style="font-size:0.84rem; color:#6b675e;">Already checked in as a walk-in today.</p>
            @else
                <form method="POST" action="{{ route('frontdesk.checkin.walkin', $pet) }}" style="margin-bottom:12px;">
                    @csrf
                    <button class="confirm-btn" style="margin:0;">Check in as a walk-in</button>
                </form>
            @endif
        @else
            <p style="font-size:0.78rem; font-weight:700; color:#6b675e; text-transform:uppercase; letter-spacing:0.04em; margin:12px 0 6px;">Appointment{{ $appointments->count() > 1 ? 's' : '' }} today</p>
            @foreach($appointments as $a)
            <div style="border:1.5px solid var(--line); border-radius:12px; padding:12px 14px; margin-bottom:10px; background:#fff;">
                <div style="display:flex; justify-content:space-between; gap:8px; align-items:flex-start;">
                    <div>
                        <strong>{{ \Carbon\Carbon::parse($a->appointment_time)->format('g:i A') }}</strong>
                        <span style="color:#6b675e; font-size:0.84rem;"> · {{ $a->services->count() ? $a->services->pluck('service_name')->join(', ') : $a->service_type }}</span>
                        @if($a->vet)<div style="font-size:0.8rem; color:#6b675e;">Dr. {{ $a->vet->full_name }}</div>@endif
                    </div>
                    <span class="status-pill {{ str_replace('_', '-', $a->status) }}">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span>
                </div>

                @if(in_array($a->status, ['pending', 'confirmed']))
                <div style="margin-top:10px; display:flex; gap:6px; flex-wrap:wrap; align-items:flex-start;">
                    <form method="POST" action="{{ route('frontdesk.checkin.arrive', $a) }}">
                        @csrf
                        <button class="confirm-btn" style="width:auto; padding:7px 16px; margin:0;">Check in now</button>
                    </form>

                    <details>
                        <summary class="pill-btn" style="cursor:pointer; display:inline-block;">No-show</summary>
                        <form method="POST" action="{{ route('frontdesk.schedule.noshow', $a) }}" style="margin-top:6px; display:grid; gap:6px; min-width:220px;">
                            @csrf
                            <select name="reason" required class="sch-input" style="padding:7px 10px; border:1.5px solid var(--line); border-radius:8px;">
                                <option value="">— Why? —</option>
                                @foreach(\App\Services\AppointmentOutcome::REASONS as $key => $label)
                                    <option value="{{ $key }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="note" maxlength="150" placeholder="Note (for “Other reason”)" style="padding:7px 10px; border:1.5px solid var(--line); border-radius:8px;">
                            <button class="confirm-btn" style="width:auto; padding:6px 14px; margin:0;">Save</button>
                        </form>
                    </details>

                    <details>
                        <summary class="pill-btn" style="cursor:pointer; display:inline-block;">Reschedule</summary>
                        <form method="POST" action="{{ route('frontdesk.schedule.move', $a) }}" class="rs-form" data-slots="{{ route('frontdesk.schedule.slots', $a) }}" style="margin-top:6px; display:grid; gap:6px; min-width:220px;">
                            @csrf
                            <input type="hidden" name="date" value="{{ today()->toDateString() }}">
                            <input type="date" name="new_date" min="{{ today()->toDateString() }}" required class="rs-date" style="padding:7px 10px; border:1.5px solid var(--line); border-radius:8px;">
                            <select name="new_time" required class="rs-time" style="padding:7px 10px; border:1.5px solid var(--line); border-radius:8px;"><option value="">Pick a date first</option></select>
                            <input type="text" name="note" maxlength="150" placeholder="Note for the pet owner (optional)" style="padding:7px 10px; border:1.5px solid var(--line); border-radius:8px;">
                            <button class="confirm-btn" style="width:auto; padding:6px 14px; margin:0;">Move now</button>
                        </form>
                    </details>
                </div>
                @endif
            </div>
            @endforeach
        @endif

        @if($recentPreConsult)
        <div style="background:#EAF4E2; border:1px solid #B7D3BA; border-radius:8px; padding:10px 14px; font-size:0.82rem; margin-bottom:10px;">
            <strong>AI Pre-Screening submitted:</strong> {{ \Illuminate\Support\Str::limit($recentPreConsult->symptoms, 60) }}
        </div>
        @endif

        @if($lastVisit)
        <p style="font-size:0.82rem; color:#6b675e;"><strong>Last Visit:</strong> {{ \Carbon\Carbon::parse($lastVisit->record_date)->format('M d, Y') }} — {{ $lastVisit->diagnosis ?: 'No diagnosis noted' }}</p>
        @endif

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

<script>
// "Reschedule": the free times of the chosen day for that appointment.
document.querySelectorAll('.rs-form').forEach(function (form) {
    var date = form.querySelector('.rs-date');
    var time = form.querySelector('.rs-time');

    date.addEventListener('change', function () {
        time.innerHTML = '<option value="">Checking…</option>';

        fetch(form.dataset.slots + '?date=' + encodeURIComponent(date.value), { headers: { 'Accept': 'application/json' } })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.open) { time.innerHTML = '<option value="">' + (data.message || 'Not available') + '</option>'; return; }

                var html = '<option value="">— Choose a time —</option>';
                var any = false;
                data.slots.forEach(function (s) {
                    if (!s.lunch && s.available) { any = true; html += '<option value="' + s.time + '">' + s.label + '</option>'; }
                });
                time.innerHTML = any ? html : '<option value="">No free time that day</option>';
            })
            .catch(function () { time.innerHTML = '<option value="">Could not load the times</option>'; });
    });
});
</script>
@endsection
