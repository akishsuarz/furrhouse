@extends('layouts.staff-portal')
@section('content')

@php
    $statusColors = ['pending' => '#b7791f', 'confirmed' => '#2a5d8a', 'checked_in' => '#6A4C9C', 'completed' => '#4a7a1e', 'cancelled' => '#b04a3a'];
    $urgencyColors = ['High' => '#b04a3a', 'Medium' => '#b7791f', 'Low' => '#4a7a1e'];
    $dateStr = $date->toDateString();
    $allParam = $everyone ? ['all' => 1] : [];
    $isToday = $date->isToday();
    $canAct = !$everyone;
    $allDone = $serviceTotals->sum('done');
    $allTotal = $serviceTotals->sum('total');
@endphp

<style>
    .svc-chip { padding:8px 16px; border-radius:999px; border:1.5px solid var(--line); background:#fff; font-size:0.86rem; font-weight:700; cursor:pointer; color:#4a463d; font-family:inherit; }
    .svc-chip.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .task-row { display:flex; gap:12px; align-items:center; flex-wrap:wrap; padding:10px 12px; border:1.5px solid var(--line); border-radius:10px; margin-top:8px; background:#fff; }
    .task-time { min-width:120px; font-size:0.82rem; font-weight:700; color:var(--leaf-dark); }
    .chk-row { display:flex; gap:12px; align-items:center; flex-wrap:wrap; padding:8px 0; border-bottom:1px solid #F1EEE4; }
    .chk-row:last-child { border-bottom:none; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">🗓 My Schedule</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">
            {{ $role === 'vet' ? 'Your appointments and the services you need to do.' : 'Your grooming appointments.' }}
            The front desk assigns the appointments. You tick off each service here.
        </p>
    </div>
</div>

{{-- Date bar --}}
<div class="panel" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; padding:12px 16px;">
    <a href="{{ route($routeName, ['date' => $date->copy()->subDay()->toDateString()] + $allParam) }}" class="pill-btn" style="text-decoration:none;">← Previous</a>
    <a href="{{ route($routeName, $allParam) }}" class="pill-btn" style="text-decoration:none;">Today</a>
    <a href="{{ route($routeName, ['date' => $date->copy()->addDay()->toDateString()] + $allParam) }}" class="pill-btn" style="text-decoration:none;">Next →</a>

    <form method="GET" action="{{ route($routeName) }}" style="display:flex; gap:6px; align-items:center; margin:0;">
        @if($everyone)<input type="hidden" name="all" value="1">@endif
        <input type="date" name="date" value="{{ $dateStr }}" onchange="this.form.submit()" style="padding:7px 10px; border:1.5px solid var(--line); border-radius:8px; font-size:0.82rem;">
    </form>

        <a href="{{ route($routeName, array_filter(['date' => $dateStr, 'finished' => $showFinished ? null : 1] + $allParam)) }}" class="pill-btn" style="text-decoration:none; margin-left:auto;">
        {{ $showFinished ? 'Hide finished visits' : 'Show finished visits' }}
    </a>
    <div style="display:flex; gap:6px;">
        <a href="{{ route($routeName, ['date' => $dateStr]) }}" class="pill-btn" style="text-decoration:none; {{ $everyone ? '' : 'background:var(--leaf); color:#fff; border-color:var(--leaf);' }}">Mine</a>
        <a href="{{ route($routeName, ['date' => $dateStr, 'all' => 1]) }}" class="pill-btn" style="text-decoration:none; {{ $everyone ? 'background:var(--leaf); color:#fff; border-color:var(--leaf);' : '' }}">Everyone</a>
    </div>
</div>

<h2 style="margin:6px 0 12px; font-family:'Fredoka',sans-serif; color:var(--leaf-dark);">
    {{ $date->format('l, F j, Y') }} {{ $isToday ? '· Today' : '' }}
    <span style="font-size:0.85rem; font-weight:400; color:#8a877c; font-family:inherit;">{{ $everyone ? '(whole clinic, read only)' : '(your appointments)' }}</span>
</h2>

@if($unassignedEmergencies > 0)
<div style="background:#FBEAE7; border:1px solid #E8B9B1; color:#8E2F22; border-radius:10px; padding:12px 16px; margin-bottom:14px; font-size:0.9rem;">
     <strong>{{ $unassignedEmergencies }}</strong> emergency {{ $unassignedEmergencies === 1 ? 'visit is' : 'visits are' }} waiting for a vet. The front desk will assign it.
</div>
@endif

{{-- Next 7 days --}}
<div class="panel" style="padding:12px;">
    <div style="display:grid; grid-template-columns:repeat(7, 1fr); gap:8px;">
        @foreach($week as $w)
            <a href="{{ route($routeName, ['date' => $w->date] + $allParam) }}"
               style="text-align:center; text-decoration:none; color:inherit; border:1.5px solid {{ $w->date === $dateStr ? 'var(--leaf)' : 'var(--line)' }}; border-radius:10px; padding:8px 4px; background:{{ $w->date === $dateStr ? '#F6FAEF' : '#fff' }};">
                <div style="font-size:0.72rem; color:#8a877c;">{{ $w->label }}</div>
                <div style="font-size:1.1rem; font-weight:700;">{{ $w->day }}</div>
                <div style="font-size:0.72rem; color:{{ $w->total > 0 ? '#b7791f' : '#8a877c' }}; font-weight:{{ $w->total > 0 ? '700' : '400' }};">
                    {{ $w->total }} {{ $w->total === 1 ? 'appt' : 'appts' }}
                </div>
            </a>
        @endforeach
    </div>
</div>

{{-- Services to do: click a service to see only that one, in time order --}}
<div class="panel">
    <div class="panel-head">
        <h2>Services to do <span style="font-size:0.85rem; font-weight:400; color:#8a877c;">· {{ $allDone }}/{{ $allTotal }} done</span></h2>
        <label style="font-size:0.8rem; color:#6b675e; display:flex; align-items:center; gap:6px; cursor:pointer;">
            <input type="checkbox" id="hideDone"> Hide done
        </label>
    </div>

    @if($serviceTotals->isEmpty())
        <p style="color:#8a877c; margin:0; font-size:0.9rem;">Nothing to do on this day.</p>
    @else
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="svc-chip active" data-filter="">All · {{ $allDone }}/{{ $allTotal }}</button>
            @foreach($serviceTotals as $name => $t)
                <button type="button" class="svc-chip" data-filter="{{ $name }}">{{ $name }} · {{ $t['done'] }}/{{ $t['total'] }}</button>
            @endforeach
        </div>
        <p style="font-size:0.76rem; color:#8a877c; margin:8px 0 0;">Tap a service to see only that one. They are listed in time order.</p>

        <div id="taskList">
            @foreach($tasks as $t)
                @php $a = $t->appointment; @endphp
                <div class="task-row" data-service="{{ $t->line->service_name }}" data-done="{{ $t->line->is_done ? 1 : 0 }}">
                    <div class="task-time">
                        @if($t->start){{ $t->start->format('g:i') }} – {{ $t->end->format('g:i A') }}@else ER @endif
                    </div>
                    <div style="flex:1; min-width:180px;">
                        <a href="#appt-{{ $a->id }}" style="text-decoration:none; color:inherit;"><strong>{{ $a->pet->pet_name ?? '—' }}</strong></a>
                        <span style="color:#8a877c; font-size:0.78rem;">· {{ $a->client->full_name ?? ($a->pet->owner_name ?? '—') }}</span>
                        <div style="font-size:0.88rem; font-weight:600;">{{ $t->line->service_name }}</div>
                    </div>
                    @include('schedule._line_actions', ['line' => $t->line, 'appointment' => $a, 'entries' => $t->entries, 'canAct' => $canAct, 'role' => $role, 'routeName' => $routeName])
                </div>
            @endforeach
            <p id="taskEmpty" style="display:none; color:#8a877c; font-size:0.88rem; margin:10px 0 0;">Nothing to show with this filter.</p>
        </div>
    @endif
</div>

{{-- Appointments --}}
@forelse($items as $item)
    @php
        $a = $item->appointment;
        $pet = $a->pet;
        $color = $a->is_emergency ? '#c0392b' : ($statusColors[$a->status] ?? '#6b675e');
        $pct = $item->totalCount ? round($item->doneCount / $item->totalCount * 100) : 0;
    @endphp
    <div class="panel" id="appt-{{ $a->id }}" style="border-left:6px solid {{ $color }};">
        <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; align-items:center;">
            <h2 style="margin:0; font-size:1.05rem;">
                @if($a->is_emergency) @endif{{ $a->time_range }}
            </h2>
            <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                @if($everyone)
                    <span style="font-size:0.8rem; color:#6b675e;">
                        @if($role === 'vet')
                            {{ $a->vet ? 'Dr. ' . $a->vet->full_name : 'No vet assigned yet' }}
                        @else
                            {{ $a->groomer ? $a->groomer->full_name : 'No groomer assigned yet' }}
                        @endif
                    </span>
                @endif
                <span style="background:{{ $color }}; color:#fff; border-radius:999px; padding:2px 12px; font-size:0.74rem; font-weight:700;">
                    {{ $a->is_emergency ? 'Emergency · ' : '' }}{{ ucfirst(str_replace('_', ' ', $a->status)) }}
                </span>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:14px; margin-top:12px;">
            <div>
                <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">PET</div>
                <div style="font-size:1.05rem; font-weight:700;">{{ $pet->pet_name ?? '—' }}</div>
                <div style="font-size:0.85rem; color:#4a463d;">
                    {{ $pet->species ?? '' }}{{ $pet?->breed ? ' · ' . $pet->breed : '' }}<br>
                    @if($pet)
                        Size: <strong>{{ $pet->size_label ?: '—' }}</strong> · Weight: <strong>{{ $pet->weight ? $pet->weight . ' kg' : '—' }}</strong><br>
                        {{ $pet->sex ?: '' }}{{ $pet->age ? ' · ' . $pet->age : '' }}
                    @endif
                </div>
            </div>

            <div>
                <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">OWNER</div>
                <div style="font-size:0.95rem;">{{ $a->client->full_name ?? ($pet->owner_name ?? '—') }}</div>
                <div style="font-size:0.82rem; color:#8a877c;">{{ $pet?->owner_contact ?: '' }}</div>
            </div>

            <div>
                <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">PROGRESS</div>
                @if($item->totalCount > 0)
                    <div style="font-size:0.95rem; font-weight:700; color:{{ $item->doneCount === $item->totalCount ? '#4a7a1e' : '#b7791f' }};">
                        {{ $item->doneCount === $item->totalCount ? 'All done' : '☐ ' . $item->doneCount . ' of ' . $item->totalCount . ' done' }}
                    </div>
                    <div style="height:8px; background:#EFEBDD; border-radius:999px; margin-top:6px; overflow:hidden;">
                        <div style="height:100%; width:{{ $pct }}%; background:#6FA828;"></div>
                    </div>
                @else
                    <div style="font-size:0.85rem; color:#8a877c;">{{ $item->todo->implode(', ') ?: '—' }}</div>
                @endif
            </div>
        </div>

        @if($a->notes)
            <p style="background:#FAF8F2; border-radius:8px; padding:8px 12px; font-size:0.85rem; margin:12px 0 0;"><strong>Owner's note:</strong> {{ $a->notes }}</p>
        @endif

        {{-- The checklist of this visit, in time order --}}
        @if($item->totalCount > 0)
        <div style="margin-top:12px; border-top:1px dashed var(--line); padding-top:8px;">
            <div style="font-size:0.78rem; color:#6b675e; font-weight:700; margin-bottom:2px;">CHECKLIST</div>
            @foreach($item->lines as $t)
                <div class="chk-row">
                    <div class="task-time" style="min-width:110px;">
                        @if($t->start){{ $t->start->format('g:i') }} – {{ $t->end->format('g:i A') }}@else  ER @endif
                    </div>
                    <div style="flex:1; min-width:160px; font-weight:600; font-size:0.9rem;">{{ $t->line->service_name }}</div>
                    @include('schedule._line_actions', ['line' => $t->line, 'appointment' => $a, 'entries' => $item->entries, 'canAct' => $canAct, 'role' => $role, 'routeName' => $routeName])
                </div>
            @endforeach
        </div>
        @endif

        {{-- No-show: the visit did not happen --}}
        @if($a->status === 'no_show')
            <div style="background:#F3F1EA; border:1px solid #D9D6C8; border-radius:10px; padding:10px 14px; margin-top:12px; font-size:0.85rem; color:#4a463d;">
                 <strong>No show</strong>{{ $a->no_show_at ? ' · ' . $a->no_show_at->format('M d, g:i A') : '' }}<br>
                <strong>Reason:</strong> {{ $a->no_show_reason ?: '—' }}
            </div>
        @elseif($canAct && in_array($a->status, ['pending', 'confirmed', 'checked_in']))
            <details style="margin-top:12px;">
                <summary class="pill-btn" style="cursor:pointer; display:inline-block;">Mark as no-show</summary>
                <form method="POST" action="{{ route($routeName . '.noshow', $a) }}" style="margin-top:8px; display:grid; gap:8px; max-width:420px;">
                    @csrf
                    <select name="reason" required style="padding:8px 10px; border:1.5px solid var(--line); border-radius:8px;">
                        <option value="">— Why did the visit not happen? —</option>
                        @foreach(\App\Services\AppointmentOutcome::REASONS as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <input type="text" name="note" maxlength="150" placeholder="Note (required for “Other reason”)" style="padding:8px 10px; border:1.5px solid var(--line); border-radius:8px;">
                    <button class="confirm-btn" style="width:auto; padding:8px 18px; margin:0;">Save no-show</button>
                </form>
            </details>
        @endif

        {{-- The owner's AI chat input, to read before the check-up --}}
        @if($role === 'vet' && $item->ai)
            <div style="background:#FFFCF3; border:1px solid #E6D3A8; border-radius:10px; padding:10px 14px; margin-top:12px; font-size:0.85rem;">
                <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                    <strong> Owner's AI chat input</strong>
                    <span>
                        <span style="color:#8a877c; font-size:0.78rem;">{{ $item->ai->created_at->diffForHumans() }}</span>
                        <span style="background:{{ $urgencyColors[$item->ai->urgency_level] ?? '#6b675e' }}; color:#fff; border-radius:999px; padding:1px 10px; font-size:0.68rem; font-weight:700; margin-left:6px;">{{ $item->ai->urgency_level }} urgency</span>
                    </span>
                </div>
                <div style="margin-top:4px;"><strong>Owner reported:</strong> {{ $item->ai->symptoms }}</div>
                <div style="color:#6b675e;"><strong>AI suggestion:</strong> {{ str_replace(' [AI-assisted]', '', $item->ai->suggested_action) }}</div>
                @if($item->aiCount > 1)
                    <a href="{{ route('vet.patient', ['pet' => $a->pet_id, 'tab' => 'aichat']) }}" style="font-size:0.78rem;">See all {{ $item->aiCount }} AI chat entries</a>
                @endif
            </div>
        @endif

        @if($role === 'vet' && !$everyone)
            <div style="display:flex; gap:8px; margin-top:12px; flex-wrap:wrap;">
                <a href="{{ route('vet.patient', ['pet' => $a->pet_id, 'appointment_id' => $a->id]) }}" class="pill-btn" style="text-decoration:none;">Open record</a>
            </div>
        @endif
    </div>
@empty
    <div class="panel"><p style="margin:0; color:#8a877c;">No appointments {{ $everyone ? 'on the clinic schedule' : 'assigned to you' }} on this day.</p></div>
@endforelse

<script>
// "Services to do": tap a service to see only that one; "Hide done" hides finished tasks.
(function () {
    var chips = document.querySelectorAll('.svc-chip');
    var rows = document.querySelectorAll('#taskList .task-row');
    var hideDone = document.getElementById('hideDone');
    var empty = document.getElementById('taskEmpty');
    var current = '';

    function apply() {
        var shown = 0;
        rows.forEach(function (r) {
            var matches = !current || r.dataset.service === current;
            var hide = hideDone && hideDone.checked && r.dataset.done === '1';
            var visible = matches && !hide;
            r.style.display = visible ? '' : 'none';
            if (visible) { shown++; }
        });
        if (empty) { empty.style.display = shown === 0 && rows.length ? '' : 'none'; }
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () {
            chips.forEach(function (c) { c.classList.remove('active'); });
            chip.classList.add('active');
            current = chip.dataset.filter;
            apply();
        });
    });

    if (hideDone) { hideDone.addEventListener('change', apply); }
})();
</script>
@endsection