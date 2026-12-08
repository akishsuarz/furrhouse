@extends('layouts.frontdesk-portal')
@section('content')

@php
    $statusColors = ['pending' => '#b7791f', 'confirmed' => '#2a5d8a', 'checked_in' => '#6A4C9C', 'completed' => '#4a7a1e', 'cancelled' => '#b04a3a'];
    $dateStr = $date->toDateString();
@endphp

<style>
    .sch-input { padding:7px 10px; border:1.5px solid var(--line); border-radius:8px; font-size:0.82rem; background:#fff; }
    .sch-grid { width:100%; border-collapse:collapse; font-size:0.8rem; min-width:640px; }
    .sch-grid th { background:#F7F5EF; color:#6b675e; padding:8px 6px; border:1px solid var(--line); font-weight:700; }
    .sch-grid th small { display:block; font-weight:400; color:#8a877c; }
    .sch-grid td { border:1px solid var(--line); vertical-align:top; padding:4px; height:54px; }
    .sch-time { width:92px; background:#FAF8F2; color:#6b675e; font-weight:600; white-space:nowrap; }
    .sch-lunch td { background:#F3ECE1; color:#8A6D3B; text-align:center; height:30px; font-weight:600; }
    .sch-cell { border-radius:8px; padding:5px 7px; margin-bottom:3px; color:#fff; font-size:0.76rem; line-height:1.3; }
    .sch-cell.cont { opacity:0.55; font-size:0.7rem; }
    .pill-status { border-radius:999px; padding:2px 10px; font-size:0.7rem; font-weight:700; color:#fff; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">🗓 Schedule</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Manage the day, choose the doctor for each visit and see who does what. Hours: {{ $hoursText }}</p>
    </div>
</div>

{{-- Date bar --}}
<div class="panel" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; padding:12px 16px;">
    <a href="{{ route('frontdesk.schedule') }}" class="pill-btn" style="text-decoration:none;">Today</a>
        @if($prevScheduled)
        <a href="{{ route('frontdesk.schedule', ['date' => $prevScheduled]) }}" class="pill-btn" style="text-decoration:none;" title="Jump to the previous day that has appointments">⏮ Previous day with appointments</a>
    @endif
    @if($nextScheduled)
        <a href="{{ route('frontdesk.schedule', ['date' => $nextScheduled]) }}" class="pill-btn" style="text-decoration:none;" title="Jump to the next day that has appointments">Next day with appointments ⏭</a>
    @endif
    <form method="GET" action="{{ route('frontdesk.schedule') }}" style="display:flex; gap:6px; align-items:center;">
        <input type="date" name="date" value="{{ $dateStr }}" class="sch-input" onchange="this.form.submit()">
    </form>
    <strong style="margin-left:auto; color:var(--leaf-dark);">{{ $date->format('l, F j, Y') }}</strong>
</div>

@if($isClosedDay)
    <div class="panel" style="background:#F3ECE1;"><p style="margin:0; color:#8A6D3B;">The clinic is closed on {{ $date->format('l') }}s.</p></div>
@endif

{{-- Days that have appointments --}}
@php
    $firstWeekday = $monthStart->dayOfWeek;
    $daysInMonth = $monthStart->daysInMonth;
    $prevMonth = $monthStart->copy()->subMonth()->format('Y-m');
    $nextMonth = $monthStart->copy()->addMonth()->format('Y-m');
@endphp
<div class="panel">
    <div class="panel-head">
        <h2>📆 Days with appointments</h2>
        <div style="display:flex; gap:6px; align-items:center;">
            <a href="{{ route('frontdesk.schedule', ['date' => $dateStr, 'month' => $prevMonth]) }}" class="pill-btn" style="text-decoration:none;">‹</a>
            <strong style="min-width:130px; text-align:center;">{{ $monthStart->format('F Y') }}</strong>
            <a href="{{ route('frontdesk.schedule', ['date' => $dateStr, 'month' => $nextMonth]) }}" class="pill-btn" style="text-decoration:none;">›</a>
        </div>
    </div>

    <div style="display:grid; grid-template-columns:repeat(7, 1fr); gap:6px;">
        @foreach(['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dn)
            <div style="text-align:center; font-size:0.72rem; color:#8a877c; font-weight:700;">{{ $dn }}</div>
        @endforeach

        @for($i = 0; $i < $firstWeekday; $i++)<div></div>@endfor

        @for($d = 1; $d <= $daysInMonth; $d++)
            @php
                $iso = $monthStart->copy()->day($d)->toDateString();
                $info = $monthCounts[$iso] ?? null;
                $isSelected = $iso === $dateStr;
                $isToday = $iso === today()->toDateString();
                $bg = $isSelected ? 'var(--leaf)' : ($info ? '#EAF4DE' : '#fff');
                $fg = $isSelected ? '#fff' : '#232323';
            @endphp
            <a href="{{ route('frontdesk.schedule', ['date' => $iso, 'month' => $monthStart->format('Y-m')]) }}"
               style="text-decoration:none; color:{{ $fg }}; background:{{ $bg }}; border:1.5px solid {{ $isToday ? '#b7791f' : 'var(--line)' }}; border-radius:10px; padding:6px 4px; text-align:center; min-height:58px;">
                <div style="font-weight:700;">{{ $d }}</div>
                @if($info)
                    <div style="font-size:0.68rem; font-weight:700;">{{ $info->total }} {{ $info->total == 1 ? 'appt' : 'appts' }}</div>
                    <div style="font-size:0.68rem;">{{ $info->er > 0 ? '🚨' : '' }}{{ $info->unassigned > 0 ? '⚠' : '' }}</div>
                @endif
            </a>
        @endfor
    </div>
    <p style="font-size:0.74rem; color:#8a877c; margin:8px 0 0;">Green days have appointments. 🚨 has an emergency, ⚠ still needs a doctor. The orange outline is today.</p>

    @if($upcomingDays->isNotEmpty())
        <div style="margin-top:10px;">
            <div style="font-size:0.78rem; color:#6b675e; font-weight:700; margin-bottom:6px;">Coming up</div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                @foreach($upcomingDays as $u)
                    @php $uIso = substr((string) $u->appointment_date, 0, 10); @endphp
                    <a href="{{ route('frontdesk.schedule', ['date' => $uIso]) }}" class="pill-btn" style="text-decoration:none;">
                        {{ \Carbon\Carbon::parse($uIso)->format('D, M d') }} · {{ $u->total }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif
</div>

{{-- Emergency queue --}}
@if($emergencies->isNotEmpty())
<div class="panel" style="border-color:#E8B9B1; background:#FFF8F6;">
    <div class="panel-head"><h2 style="color:#b04a3a;">🚨 Emergency (ER) queue ({{ $emergencies->count() }})</h2></div>
    <table class="admin-table">
        <tr><th>Pet &amp; owner</th><th>Reported</th><th>Arrive by</th><th>Status</th><th>Assign a vet</th><th></th></tr>
        @foreach($emergencies as $e)
        <tr>
            <td>
                <strong>{{ $e->pet->pet_name ?? '—' }}</strong>
                <div style="font-size:0.76rem; color:#6b675e;">{{ $e->pet->species ?? '' }} · {{ $e->client->formal_name ?? ($e->pet->owner_formal_name ?? '—') }}</div>
                @if($e->client?->contact_number)<div style="font-size:0.74rem; color:#8a877c;">{{ $e->client->contact_number }}</div>@endif
            </td>
            <td style="font-size:0.78rem; color:#4a463d; max-width:200px;">{{ $e->notes ?: '—' }}</td>
            <td style="font-size:0.82rem;">
                {{ $e->arrive_by ? $e->arrive_by->format('g:i A') : '—' }}
                @if($e->arrive_by)
                    <div class="countdown" data-arrive-by="{{ $e->arrive_by->toIso8601String() }}" style="font-weight:700; font-size:0.78rem;"></div>
                @endif
            </td>
            <td><span class="pill-status" style="background:{{ $statusColors[$e->status] ?? '#6b675e' }};">{{ ucfirst(str_replace('_', ' ', $e->status)) }}</span></td>
            <td>
                <form method="POST" action="{{ route('frontdesk.schedule.assign', $e) }}" style="display:flex; gap:6px;">
                    @csrf
                    <input type="hidden" name="date" value="{{ $dateStr }}">
                    <select name="vet_id" class="sch-input">
                        <option value="">— Choose vet —</option>
                        @foreach($vets as $v)
                            <option value="{{ $v->id }}" {{ $e->vet_id === $v->id ? 'selected' : '' }}>Dr. {{ $v->full_name }}</option>
                        @endforeach
                    </select>
                    <button class="confirm-btn" style="width:auto; padding:7px 14px; margin:0;">Assign</button>
                </form>
            </td>
            <td>
                @if(in_array($e->status, ['pending', 'confirmed']))

                <details style="margin-bottom:6px;">
                    <summary class="pill-btn" style="cursor:pointer; display:inline-block;"> No-show</summary>
                    <form method="POST" action="{{ route('frontdesk.schedule.noshow', $e) }}" style="margin-top:6px; display:grid; gap:6px; min-width:220px;">
                        @csrf
                        <select name="reason" required class="sch-input">
                            <option value="">— Why? —</option>
                            @foreach(\App\Services\AppointmentOutcome::REASONS as $key => $label)
                                <option value="{{ $key }}" {{ $key === 'er_not_arrived' ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="note" maxlength="150" class="sch-input" placeholder="Note (for “Other reason”)">
                        <button class="confirm-btn" style="width:auto; padding:6px 14px; margin:0;">Save</button>
                    </form>
                </details>

                @if($e->isPrepaid())
                    <span style="font-size:0.74rem; color:#8a877c;" title="Paid online. No cancelling and no refunds.">Paid online</span>
                @else
                <form method="POST" action="{{ route('frontdesk.schedule.cancel', $e) }}" onsubmit="return confirm('Cancel this emergency visit?');">
                    @csrf
                    <input type="hidden" name="date" value="{{ $dateStr }}">
                    <button class="pill-btn" style="border:none; cursor:pointer; color:var(--danger);">Cancel</button>
                </form>
                @endif
                @endif
            </td>
        </tr>
        @endforeach
    </table>
</div>
@endif

{{-- Appointments of the day: what has to be done, and who does it --}}
<div class="panel">
    <div class="panel-head">
        <h2>Appointments ({{ $regular->count() }})</h2>
        @if($needsDoctor > 0)
            <span style="background:#c0392b; color:#fff; border-radius:999px; padding:3px 12px; font-size:0.74rem; font-weight:700;">⚠ {{ $needsDoctor }} need a doctor</span>
        @endif
    </div>

    <table class="admin-table">
        <tr><th>Time</th><th>Pet &amp; owner</th><th>Services to do</th><th>Status</th><th>Doctor</th><th></th></tr>
        @forelse($regular as $a)
        @php $needs = ($a->needs_vet && !$a->vet_id) || ($a->needs_groomer && !$a->groomer_id); @endphp
        <tr style="{{ $needs ? 'background:#FFFBEF;' : '' }}">
            <td style="font-size:0.8rem; white-space:nowrap;"><strong>{{ $a->time_range }}</strong></td>
            <td>
                <strong>{{ $a->pet->pet_name ?? '—' }}</strong>
                <div style="font-size:0.76rem; color:#6b675e;">{{ $a->pet->species ?? '' }}{{ $a->pet?->size_label ? ' · ' . $a->pet->size_label : '' }} · {{ $a->client->formal_name ?? ($a->pet->owner_formal_name ?? '—') }}</div>
            </td>
            <td style="font-size:0.8rem;">
                @forelse($a->services as $s)
                    <div>{{ $s->done_at ? '✔' : '☐' }} {{ $s->service_name }}</div>
                @empty
                    <div>{{ $a->service_type }}</div>
                @endforelse
                @if($a->notes)<div style="color:#8a877c; font-size:0.74rem;">Note: {{ $a->notes }}</div>@endif
            </td>
            <td><span class="pill-status" style="background:{{ $statusColors[$a->status] ?? '#6b675e' }};">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span></td>
            <td style="min-width:260px;">
                @if(in_array($a->status, ['pending', 'confirmed', 'checked_in']))
                <form method="POST" action="{{ route('frontdesk.schedule.assign', $a) }}" style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                    @csrf
                    <input type="hidden" name="date" value="{{ $dateStr }}">
                    @if($a->needs_vet)
                    <select name="vet_id" class="sch-input">
                        <option value="">Vet: not assigned</option>
                        @foreach($vets as $v)
                            <option value="{{ $v->id }}" {{ $a->vet_id === $v->id ? 'selected' : '' }}>Dr. {{ $v->full_name }}</option>
                        @endforeach
                    </select>
                    @endif
                    @if($a->needs_groomer)
                    <select name="groomer_id" class="sch-input">
                        <option value="">Groomer: not assigned</option>
                        @foreach($groomers as $g)
                            <option value="{{ $g->id }}" {{ $a->groomer_id === $g->id ? 'selected' : '' }}>{{ $g->full_name }}</option>
                        @endforeach
                    </select>
                    @endif
                    <button class="confirm-btn" style="width:auto; padding:7px 14px; margin:0;">Save</button>
                </form>
                @else
                    <span style="font-size:0.8rem; color:#6b675e;">
                        {{ $a->vet ? 'Dr. ' . $a->vet->full_name : '' }}{{ $a->vet && $a->groomer ? ' · ' : '' }}{{ $a->groomer ? $a->groomer->full_name : '' }}
                    </span>
                @endif
            </td>
            <td>
                @if(in_array($a->status, ['pending', 'confirmed']))

                <details style="margin-bottom:6px;">
                    <summary class="pill-btn" style="cursor:pointer; display:inline-block;"> No-show</summary>
                    <form method="POST" action="{{ route('frontdesk.schedule.noshow', $a) }}" style="margin-top:6px; display:grid; gap:6px; min-width:220px;">
                        @csrf
                        <select name="reason" required class="sch-input">
                            <option value="">— Why? —</option>
                            @foreach(\App\Services\AppointmentOutcome::REASONS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="note" maxlength="150" class="sch-input" placeholder="Note (for “Other reason”)">
                        <button class="confirm-btn" style="width:auto; padding:6px 14px; margin:0;">Save</button>
                    </form>
                </details>

                <details style="margin-bottom:6px;">
                    <summary class="pill-btn" style="cursor:pointer; display:inline-block;">Reschedule</summary>
                    <form method="POST" action="{{ route('frontdesk.schedule.move', $a) }}" class="rs-form" data-slots="{{ route('frontdesk.schedule.slots', $a) }}" style="margin-top:6px; display:grid; gap:6px; min-width:230px;">
                        @csrf
                        <input type="hidden" name="date" value="{{ $dateStr }}">
                        <input type="date" name="new_date" min="{{ today()->toDateString() }}" required class="sch-input rs-date">
                        <select name="new_time" required class="sch-input rs-time"><option value="">Pick a date first</option></select>
                        <input type="text" name="note" maxlength="150" class="sch-input" placeholder="Note for the pet owner (optional)">
                        <button class="confirm-btn" style="width:auto; padding:6px 14px; margin:0;">Move now</button>
                    </form>
                </details>

                @if($a->isPrepaid())
                    <span style="font-size:0.74rem; color:#8a877c;" title="Paid online. No cancelling and no refunds.">Paid online</span>
                @else
                <form method="POST" action="{{ route('frontdesk.schedule.cancel', $a) }}" onsubmit="return confirm('Cancel this appointment? This frees the time slot.');">
                    @csrf
                    <input type="hidden" name="date" value="{{ $dateStr }}">
                    <button class="pill-btn" style="border:none; cursor:pointer; color:var(--danger);">Cancel</button>
                </form>
                @endif
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="6" style="color:#8a877c;">No appointments on this day.</td></tr>
        @endforelse
    </table>
</div>

{{-- Day grid --}}
<div class="panel">
    <div class="panel-head"><h2>Day grid</h2></div>
    <div style="overflow-x:auto;">
        <table class="sch-grid">
            <tr>
                <th>Time</th>
                @foreach($columns as $col)
                    <th>{{ $col['label'] }}<small>{{ $col['sub'] }}</small></th>
                @endforeach
            </tr>

            @foreach($sessions as $sessionIndex => $hours)
                @if($sessionIndex > 0)
                    <tr class="sch-lunch"><td colspan="{{ count($columns) + 1 }}">🍽 Lunch break · {{ $lunchLabel }}</td></tr>
                @endif

                @foreach($hours as $hour)
                <tr>
                    <td class="sch-time">{{ \App\Services\ScheduleService::slotLabel($hour) }}</td>
                    @foreach($columns as $key => $col)
                    <td>
                        @foreach($cells[$hour][$key] ?? [] as $c)
                            @php $ca = $c['appointment']; @endphp
                            <div class="sch-cell {{ $c['first'] ? '' : 'cont' }}" style="background:{{ $key === 'u' ? '#b7791f' : ($statusColors[$ca->status] ?? '#6b675e') }};">
                                @if($c['first'])
                                    <strong>{{ $ca->pet->pet_name ?? '—' }}</strong><br>
                                    {{ \Illuminate\Support\Str::limit($ca->service_type, 38) }}
                                @else
                                    ↳ {{ $ca->pet->pet_name ?? '' }} (continues)
                                @endif
                            </div>
                        @endforeach
                    </td>
                    @endforeach
                </tr>
                @endforeach
            @endforeach
        </table>
    </div>
    <p style="font-size:0.74rem; color:#8a877c; margin:8px 0 0;">Amber blocks are waiting for a doctor. Other colours show the appointment status.</p>
</div>

<script>
// Live countdown to each emergency visit's arrive-by time.
function tickCountdowns() {
    document.querySelectorAll('.countdown').forEach(el => {
        const ms = new Date(el.dataset.arriveBy).getTime() - Date.now();
        if (ms <= 0) {
            el.textContent = '⚠ Overdue';
            el.style.color = '#b04a3a';
            return;
        }
        const mins = Math.floor(ms / 60000);
        el.textContent = Math.floor(mins / 60) + 'h ' + (mins % 60) + 'm left';
        el.style.color = mins < 30 ? '#b7791f' : '#4a7a1e';
    });
}
tickCountdowns();
setInterval(tickCountdowns, 30000);
</script>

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