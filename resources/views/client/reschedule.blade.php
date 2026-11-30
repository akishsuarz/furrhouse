@extends('layouts.client-portal')
@section('content')

<style>
    .slot-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); gap:8px; }
    .slot-btn { padding:10px 8px; border:1.5px solid var(--line); border-radius:10px; background:#fff; font-size:0.82rem; cursor:pointer; text-align:center; font-family:inherit; }
    .slot-btn:hover:not(:disabled) { border-color:var(--leaf); background:#F6FAEF; }
    .slot-btn.selected { background:var(--leaf); border-color:var(--leaf); color:#fff; font-weight:700; }
    .slot-btn:disabled { opacity:0.5; cursor:not-allowed; background:#F3F1EA; }
    .slot-note { display:block; font-size:0.68rem; margin-top:2px; }
    .slot-lunch { grid-column:1 / -1; text-align:center; background:#F3ECE1; color:#8A6D3B; border-radius:10px; padding:8px; font-size:0.8rem; }
</style>

<div style="margin-bottom:12px;">
    <a href="{{ route('client.appointments') }}" class="pill-btn" style="text-decoration:none;">← Back to My Appointments</a>
</div>

<div class="portal-greeting">
    <h1>Reschedule</h1>
    <p>Choose a new date and time for {{ $appointment->pet->pet_name }}. The front desk will approve it.</p>
</div>

<div class="portal-grid" style="grid-template-columns:1fr 1.4fr; align-items:start;">
    <div class="panel">
        <div class="panel-head"><h2>Your current appointment</h2></div>
        <div style="font-size:0.92rem; line-height:1.8;">
            <div><strong>{{ \Carbon\Carbon::parse($appointment->appointment_date)->format('l, M d, Y') }}</strong></div>
            <div>{{ $appointment->time_range }}</div>
            <div style="margin-top:6px;"><strong>{{ $appointment->pet->pet_name }}</strong></div>
            <div style="color:#4a463d; font-size:0.86rem;">
                @foreach($appointment->services as $s)• {{ $s->service_name }}<br>@endforeach
            </div>
        </div>
        <p style="font-size:0.78rem; color:#8a877c; margin:12px 0 0; line-height:1.5;">
            It stays as it is until the front desk approves the new date. You can ask until {{ $lastDay->format('M d') }}. After that, please call the clinic.
        </p>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>New date and time</h2></div>

        <form method="POST" action="{{ route('client.reschedule.store', $appointment) }}" id="rsForm">
            @csrf
            <input type="hidden" name="new_time" id="newTime">

            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">New date <span style="color:#c0392b;">*</span></label>
            <input type="date" name="new_date" id="newDate" required min="{{ now()->addDay()->format('Y-m-d') }}" max="{{ $maxDate }}" value="{{ old('new_date') }}"
                   style="padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:14px;">

            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Time <span style="color:#c0392b;">*</span></label>
            <p id="slotInfo" style="font-size:0.8rem; color:#6b675e; margin:0 0 8px;">Choose a date to see the available times.</p>
            <div class="slot-grid" id="slotGrid"></div>

            <label style="font-size:0.85rem; font-weight:600; display:block; margin:16px 0 4px;">Reason (optional)</label>
            <textarea name="reason" rows="2" maxlength="255" placeholder="Why do you need another date?"
                      style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; font-family:inherit;">{{ old('reason') }}</textarea>

            <button type="submit" class="confirm-btn" id="sendBtn" style="margin-top:14px;" disabled>Send reschedule request</button>
        </form>
    </div>
</div>

<script>
var slotsUrl = @json(route('client.reschedule.slots', $appointment));
var dateInput = document.getElementById('newDate');
var grid = document.getElementById('slotGrid');
var info = document.getElementById('slotInfo');
var timeField = document.getElementById('newTime');
var sendBtn = document.getElementById('sendBtn');
var request = 0;

function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }

function loadSlots() {
    timeField.value = '';
    sendBtn.disabled = true;
    grid.innerHTML = '';

    if (!dateInput.value) { info.textContent = 'Choose a date to see the available times.'; return; }

    var id = ++request;
    info.textContent = 'Checking available times...';

    fetch(slotsUrl + '?date=' + encodeURIComponent(dateInput.value), { headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (data) { if (id === request) { render(data); } })
        .catch(function () { info.textContent = 'Could not load the available times. Please try again.'; });
}

function render(data) {
    if (!data.open) { info.textContent = data.message || 'No times available on that date.'; return; }
    info.textContent = 'Tap a time to choose it.';

    data.slots.forEach(function (s) {
        if (s.lunch) {
            var row = document.createElement('div');
            row.className = 'slot-lunch';
            row.textContent = s.label + ' · Lunch break';
            grid.appendChild(row);
            return;
        }

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'slot-btn';
        btn.disabled = !s.available;
        btn.innerHTML = esc(s.label) + (s.available ? '' : '<span class="slot-note">' + esc(s.note || '') + '</span>');

        btn.addEventListener('click', function () {
            grid.querySelectorAll('.slot-btn').forEach(function (b) { b.classList.remove('selected'); });
            btn.classList.add('selected');
            timeField.value = s.time;
            sendBtn.disabled = false;
        });

        grid.appendChild(btn);
    });
}

dateInput.addEventListener('change', loadSlots);
if (dateInput.value) { loadSlots(); }
</script>
@endsection