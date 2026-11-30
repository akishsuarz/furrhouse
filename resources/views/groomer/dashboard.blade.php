@extends('layouts.staff-portal')
@section('content')

@php
    $statusColors = ['pending' => '#b7791f', 'confirmed' => '#2a5d8a', 'checked_in' => '#6A4C9C', 'completed' => '#4a7a1e', 'cancelled' => '#b04a3a'];
    $totalLines = $progressTotal;
    $doneLines = $progressDone;
    $nextLine = $next ? $next->lines->first(fn ($t) => !$t->line->is_done) : null;
    $comingUp = $week->skip(1)->sum('total');
@endphp

<style>
    .chk-row { display:flex; gap:12px; align-items:center; flex-wrap:wrap; padding:8px 0; border-bottom:1px solid #F1EEE4; }
    .chk-row:last-child { border-bottom:none; }
    .task-time { min-width:110px; font-size:0.82rem; font-weight:700; color:var(--leaf-dark); }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Welcome, {{ auth()->user()->first_name }} </h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">{{ now()->format('l, F j, Y') }}</p>
    </div>
</div>

<div class="stat-row">
    <div class="stat-card"><div class="num">{{ $items->count() }}</div><div class="label">Groomings left today</div></div>
    <div class="stat-card" style="border-color:var(--leaf);"><div class="num" style="color:var(--leaf-dark);">{{ $doneLines }}/{{ $totalLines }}</div><div class="label">Services done today</div></div>
    <div class="stat-card">
        <div class="num">{{ $nextLine && $nextLine->start ? $nextLine->start->format('g:i A') : '—' }}</div>
        <div class="label">Next up{{ $next ? ': ' . ($next->appointment->pet->pet_name ?? '') : '' }}</div>
    </div>
    <div class="stat-card"><div class="num">{{ $comingUp }}</div><div class="label">Coming in the next 6 days</div></div>
</div>

<div class="portal-grid" style="grid-template-columns:1.6fr 1fr; align-items:start;">
    <div>
        @forelse($items as $item)
            @php
                $a = $item->appointment;
                $pet = $a->pet;
                $color = $statusColors[$a->status] ?? '#6b675e';
                $pct = $item->totalCount ? round($item->doneCount / $item->totalCount * 100) : 0;
            @endphp
            <div class="panel" id="appt-{{ $a->id }}" style="border-left:6px solid {{ $color }};">
                <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; align-items:center;">
                    <h2 style="margin:0; font-size:1.05rem;">{{ $a->time_range }}</h2>
                    <span style="background:{{ $color }}; color:#fff; border-radius:999px; padding:2px 12px; font-size:0.74rem; font-weight:700;">{{ ucfirst(str_replace('_', ' ', $a->status)) }}</span>
                </div>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:14px; margin-top:12px;">
                    <div>
                        <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">PET</div>
                        <div style="font-size:1.05rem; font-weight:700;">{{ $pet->pet_name ?? '—' }}</div>
                        <div style="font-size:0.85rem; color:#4a463d;">
                            {{ $pet->species ?? '' }}{{ $pet?->breed ? ' · ' . $pet->breed : '' }}<br>
                            @if($pet)Size: <strong>{{ $pet->size_label ?: '—' }}</strong> · Weight: <strong>{{ $pet->weight ? $pet->weight . ' kg' : '—' }}</strong>@endif
                        </div>
                    </div>
                    <div>
                        <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">OWNER</div>
                        <div style="font-size:0.95rem;">{{ $a->client->full_name ?? ($pet->owner_name ?? '—') }}</div>
                        <div style="font-size:0.82rem; color:#8a877c;">{{ $pet?->owner_contact ?: '' }}</div>
                    </div>
                    <div>
                        <div style="font-size:0.72rem; color:#8a877c; font-weight:700;">PROGRESS</div>
                        <div style="font-size:0.95rem; font-weight:700; color:{{ $item->doneCount === $item->totalCount ? '#4a7a1e' : '#b7791f' }};">
                            {{ $item->doneCount === $item->totalCount ? '✔ All done' : '☐ ' . $item->doneCount . ' of ' . $item->totalCount . ' done' }}
                        </div>
                        <div style="height:8px; background:#EFEBDD; border-radius:999px; margin-top:6px; overflow:hidden;">
                            <div style="height:100%; width:{{ $pct }}%; background:#6FA828;"></div>
                        </div>
                    </div>
                </div>

                @if($a->notes)
                    <p style="background:#FAF8F2; border-radius:8px; padding:8px 12px; font-size:0.85rem; margin:12px 0 0;"><strong>Owner's note:</strong> {{ $a->notes }}</p>
                @endif

                <div style="margin-top:12px; border-top:1px dashed var(--line); padding-top:8px;">
                    <div style="font-size:0.78rem; color:#6b675e; font-weight:700; margin-bottom:2px;">CHECKLIST</div>
                    @foreach($item->lines as $t)
                        <div class="chk-row">
                            <div class="task-time">{{ $t->start ? $t->start->format('g:i') . ' – ' . $t->end->format('g:i A') : '—' }}</div>
                            <div style="flex:1; min-width:150px; font-weight:600; font-size:0.9rem;">{{ $t->line->service_name }}</div>
                            @include('schedule._line_actions', ['line' => $t->line, 'appointment' => $a, 'entries' => 0, 'canAct' => true, 'role' => 'groomer', 'routeName' => 'groomer.schedule'])
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="panel"><p style="margin:0; color:#8a877c;">No groomings are left for you today.</p></div>
        @endforelse
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2>Quick links</h2></div>
            <a href="{{ route('groomer.schedule') }}" class="confirm-btn" style="display:block; text-align:center; text-decoration:none; margin-bottom:10px;">Open my full schedule</a>
            <a href="{{ route('settings') }}" class="pill-btn" style="display:block; text-align:center; text-decoration:none;">Settings · change my password</a>
        </div>

        <div class="panel">
            <div class="panel-head"><h2>Coming up</h2></div>
            <div style="display:grid; grid-template-columns:repeat(7, 1fr); gap:6px;">
                @foreach($week as $w)
                    <a href="{{ route('groomer.schedule', ['date' => $w->date]) }}"
                       style="text-align:center; text-decoration:none; color:inherit; border:1.5px solid {{ $loop->first ? 'var(--leaf)' : 'var(--line)' }}; border-radius:10px; padding:6px 2px; background:{{ $loop->first ? '#F6FAEF' : '#fff' }};">
                        <div style="font-size:0.66rem; color:#8a877c;">{{ $w->label }}</div>
                        <div style="font-size:1rem; font-weight:700;">{{ $w->day }}</div>
                        <div style="font-size:0.66rem; color:{{ $w->total > 0 ? '#b7791f' : '#8a877c' }}; font-weight:{{ $w->total > 0 ? '700' : '400' }};">{{ $w->total }}</div>
                    </a>
                @endforeach
            </div>
            <p style="font-size:0.76rem; color:#8a877c; margin:8px 0 0;">Tap a day to open it in your schedule.</p>
        </div>
    </div>
</div>
@endsection