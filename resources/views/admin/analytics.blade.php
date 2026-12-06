@extends('layouts.admin-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $pct = fn ($n, $d) => $d > 0 ? round($n / $d * 100) : 0;
    $focus = $service !== null;
    $unit = ['day' => 'day', 'month' => 'month', 'year' => 'year'][$bucket];
    $prevWord = $period === 'month' ? 'last month' : 'last year';
    $base = array_filter(['period' => $period, 'month' => request('month'), 'year' => request('year')], fn ($v) => $v !== null && $v !== '');
    $with = fn (array $extra) => array_filter(array_merge($base, ['service' => $serviceId], $extra), fn ($v) => $v !== null && $v !== '');
    $s = $summary;

    // The change against the previous period, e.g. "▲ 12% vs last month".
    $delta = function ($now, $prev, $bad = false) use ($prevWord) {
        if ($prev === null || $prev <= 0) { return ''; }
        $change = round(($now - $prev) / $prev * 100);
        if ($change == 0) { return '<span style="color:#8a877c;">no change vs ' . $prevWord . '</span>'; }
        $good = $bad ? $change < 0 : $change > 0;
        return '<span style="color:' . ($good ? '#4a7a1e' : '#b04a3a') . ';">' . ($change > 0 ? '▲' : '▼') . ' ' . abs($change) . '% vs ' . $prevWord . '</span>';
    };

    $p = $previous;
    $cards = $focus ? [
        ['Times performed', $s['performed'], $s['performed'], $p['performed'] ?? null, 'completed visits with this service', false],
        ['Booked', $s['booked'], $s['booked'], $p['booked'] ?? null, 'not cancelled', false],
        ['Revenue from this service', $money($s['revenue']), $s['revenue'], $p['revenue'] ?? null, 'paid invoices, before discounts', false],
        ['Average per time', $money($s['average']), null, null, 'revenue ÷ paid visits', false],
        ['Share of all appointments', $share . '%', null, null, 'of the appointments in this period', false],
        ['No-shows', $s['no_show'], $s['no_show'], $p['no_show'] ?? null, 'visits with this service', true],
        ['Cancelled', $s['cancelled'], $s['cancelled'], $p['cancelled'] ?? null, 'visits with this service', true],
    ] : [
        ['Appointments', $s['appointments'], $s['appointments'], $p['appointments'] ?? null, 'booked, not cancelled', false],
        ['Completed visits', $s['completed'], $s['completed'], $p['completed'] ?? null, 'finished', false],
        ['Revenue', $money($s['revenue']), $s['revenue'], $p['revenue'] ?? null, 'paid invoices', false],
        ['Average per paid visit', $money($s['average']), $s['average'], $p['average'] ?? null, 'revenue ÷ paid invoices', false],
        ['Outstanding', $money($s['outstanding']), null, null, 'unpaid invoices', false],
        ['No-shows', $s['no_show'], $s['no_show'], $p['no_show'] ?? null, 'did not come', true],
        ['Cancelled', $s['cancelled'], $s['cancelled'], $p['cancelled'] ?? null, 'cancelled', true],
        ['Upcoming', $s['upcoming'], null, null, 'not yet done', false],
        ['Emergency (ER) visits', $s['emergencies'], $s['emergencies'], $p['emergencies'] ?? null, 'not cancelled', false],
    ];

    $forecast = $forecast;
    $historyBars = $forecast['series'];
    $predictBars = array_map(fn ($r) => ['label' => substr($r['label'], 0, 3), 'long' => $r['label'] . ' (forecast)', 'appointments' => $r['appointments'] ?? 0, 'revenue' => $r['revenue'] ?? 0, 'future' => true], $forecast['predict']);
    $forecastBars = array_merge($historyBars, $predictBars);
@endphp

<style>
    .an-tab { padding:9px 20px; border-radius:999px; border:1.5px solid var(--line); text-decoration:none; font-size:0.88rem; font-weight:700; color:#4a463d; background:#fff; }
    .an-tab.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .an-input { padding:8px 12px; border:1.5px solid var(--line); border-radius:8px; font-size:0.86rem; font-family:inherit; background:#fff; }
    .an-card { background:#fff; border:1px solid var(--line); border-radius:12px; padding:12px 14px; }
    .an-card .k { font-size:0.7rem; color:#8a877c; font-weight:700; text-transform:uppercase; }
    .an-card .v { font-size:1.25rem; font-weight:700; margin-top:3px; }
    .an-card .d { font-size:0.72rem; margin-top:3px; }
    .an-card .h { font-size:0.7rem; color:#8a877c; }
    .bar-row { display:flex; align-items:center; gap:10px; font-size:0.84rem; margin:6px 0; }
    .bar-track { flex:1; height:10px; background:#EFEBDD; border-radius:999px; overflow:hidden; }
    .bar-fill { height:100%; background:#6FA828; }
</style>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Analytics</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">{{ $periodLabel }} · {{ $focus ? 'Only: ' . $service->name : 'All services' }}</p>
    </div>
    <div class="admin-topbar-icons" style="display:flex; gap:8px; flex-wrap:wrap;">
        <a href="{{ route('admin.analytics.export', $query) }}" class="pill-btn" style="text-decoration:none;">⬇ Excel</a>
        <a href="{{ route('admin.analytics.export_pdf', $query) }}" class="pill-btn" style="text-decoration:none;">⬇ PDF</a>
    </div>
</div>

{{-- Period and service --}}
<div class="panel" style="padding:14px 16px;">
    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
        <a href="{{ route('admin.analytics', array_filter(['period' => 'month', 'service' => $serviceId])) }}" class="an-tab {{ $period === 'month' ? 'active' : '' }}">Month</a>
        <a href="{{ route('admin.analytics', array_filter(['period' => 'year', 'service' => $serviceId])) }}" class="an-tab {{ $period === 'year' ? 'active' : '' }}">Year</a>
        <a href="{{ route('admin.analytics', array_filter(['period' => 'annual', 'service' => $serviceId])) }}" class="an-tab {{ $period === 'annual' ? 'active' : '' }}">All years</a>
    </div>

    <form method="GET" action="{{ route('admin.analytics') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        <input type="hidden" name="period" value="{{ $period }}">

        @if($period === 'month')
            <input type="month" name="month" value="{{ $start->format('Y-m') }}" max="{{ now()->format('Y-m') }}" class="an-input">
        @elseif($period === 'year')
            <select name="year" class="an-input">
                @foreach($years as $y)<option value="{{ $y }}" {{ (int) $start->year === $y ? 'selected' : '' }}>{{ $y }}</option>@endforeach
            </select>
        @endif

        <select name="service" class="an-input" style="min-width:230px;">
            <option value="">All services (whole clinic)</option>
            @foreach($allServices->groupBy(fn ($sv) => $sv->category ?: 'Other') as $category => $group)
                <optgroup label="{{ $category }}">
                    @foreach($group as $sv)
                        <option value="{{ $sv->id }}" {{ $serviceId === $sv->id ? 'selected' : '' }}>{{ $sv->name }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>

        <button class="confirm-btn" style="width:auto; padding:9px 24px; margin:0;">Show</button>
        @if($focus)<a href="{{ route('admin.analytics', $base) }}" class="pill-btn" style="text-decoration:none;">Clear the service</a>@endif
    </form>
</div>

@if($focus)
<div style="background:#EAF1F8; border:1px solid #BFD3E6; color:#2a5d8a; border-radius:12px; padding:12px 16px; margin-bottom:14px; font-size:0.9rem;">
    <strong>Showing only: {{ $service->name }}.</strong> Every number, chart and table below is about this service alone. Panels about the whole clinic are hidden.
</div>
@endif

{{-- Cards --}}
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px; margin-bottom:16px;">
    @foreach($cards as [$label, $value, $now, $prev, $hint, $bad])
        <div class="an-card">
            <div class="k">{{ $label }}</div>
            <div class="v">{{ $value }}</div>
            @if($now !== null)<div class="d">{!! $delta($now, $prev, $bad) !!}</div>@endif
            <div class="h">{{ $hint }}</div>
        </div>
    @endforeach
</div>

@if(!$focus && $extras)
<div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:12px; margin-bottom:16px;">
    <div class="an-card"><div class="k">New pet owners</div><div class="v">{{ $extras['new_owners'] }}</div></div>
    <div class="an-card"><div class="k">New pets</div><div class="v">{{ $extras['new_pets'] }}</div></div>
    <div class="an-card"><div class="k">Vaccinations given</div><div class="v">{{ $extras['vaccinations'] }}</div></div>
    <div class="an-card"><div class="k">Consultation entries</div><div class="v">{{ $extras['consultations'] }}</div></div>
</div>
@endif

{{-- Trend --}}
<div class="portal-grid" style="grid-template-columns:1fr 1fr; align-items:start;">
    <div class="panel">
        <div class="panel-head"><h2>Appointments per {{ $unit }}</h2></div>
        @include('admin._bars', ['series' => $series, 'field' => 'appointments', 'money' => false, 'color' => '#6FA828'])
        <p style="font-size:0.74rem; color:#8a877c; margin:8px 0 0;">Booked and not cancelled. Light bars are still in the future.</p>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Revenue per {{ $unit }}</h2></div>
        @include('admin._bars', ['series' => $series, 'field' => 'revenue', 'money' => true, 'color' => '#2a5d8a'])
        <p style="font-size:0.74rem; color:#8a877c; margin:8px 0 0;">Paid invoices{{ $focus ? ' (this service only, before discounts)' : '' }}.</p>
    </div>
</div>

@if($period === 'annual')
<div class="panel">
    <div class="panel-head"><h2>Year by year</h2></div>
    <table class="admin-table">
        <tr><th>Year</th><th>Appointments</th><th>Completed</th><th>Revenue</th><th>Change in revenue</th></tr>
        @foreach($series as $i => $row)
            @php $prevRow = $i > 0 ? $series[$i - 1] : null; @endphp
            <tr>
                <td><strong>{{ $row['label'] }}</strong></td>
                <td>{{ $row['appointments'] }}</td>
                <td>{{ $row['completed'] }}</td>
                <td>{{ $money($row['revenue']) }}</td>
                <td>{!! $prevRow ? $delta($row['revenue'], $prevRow['revenue']) : '—' !!}</td>
            </tr>
        @endforeach
    </table>
</div>
@endif

{{-- Services (whole clinic only) --}}
@unless($focus)
<div class="panel">
    <div class="panel-head"><h2>Services</h2><span style="font-size:0.8rem; color:#8a877c;">Click a service to see only that service</span></div>
    <table class="admin-table">
        <tr><th>Service</th><th>Booked</th><th>Completed</th><th>Revenue</th><th style="width:28%;">Share of bookings</th></tr>
        @php $totalBooked = max(1, $services->sum('booked')); @endphp
        @forelse($services as $row)
            <tr>
                <td>
                    @if($row['service_id'])
                        <a href="{{ route('admin.analytics', $with(['service' => $row['service_id']])) }}" style="font-weight:700; color:var(--leaf-dark); text-decoration:none;">{{ $row['name'] }} ›</a>
                    @else
                        <strong>{{ $row['name'] }}</strong>
                    @endif
                </td>
                <td>{{ $row['booked'] }}</td>
                <td>{{ $row['completed'] }}</td>
                <td>{{ $money($row['revenue']) }}</td>
                <td>
                    <div class="bar-row" style="margin:0;"><div class="bar-track"><div class="bar-fill" style="width:{{ $pct($row['booked'], $totalBooked) }}%;"></div></div><span>{{ $pct($row['booked'], $totalBooked) }}%</span></div>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" style="color:#8a877c;">No appointments in this period.</td></tr>
        @endforelse
    </table>
</div>

<div class="portal-grid" style="grid-template-columns:1fr 1fr; align-items:start;">
    <div class="panel">
        <div class="panel-head"><h2>Revenue by category</h2></div>
        @php $catMax = max(1, collect($categories['rows'])->max('amount')); @endphp
        @foreach($categories['rows'] as $row)
            <div class="bar-row">
                <div style="width:150px;">{{ $row['label'] }}</div>
                <div class="bar-track"><div class="bar-fill" style="width:{{ $pct($row['amount'], $catMax) }}%; background:#2a5d8a;"></div></div>
                <strong style="min-width:100px; text-align:right;">{{ $money($row['amount']) }}</strong>
            </div>
        @endforeach
        <div style="border-top:1px solid var(--line); margin-top:10px; padding-top:8px; font-size:0.88rem;">
            <div style="display:flex; justify-content:space-between;"><span>Subtotal of the lines</span><strong>{{ $money($categories['subtotal']) }}</strong></div>
            <div style="display:flex; justify-content:space-between;"><span>Discounts given</span><strong>− {{ $money($categories['discount']) }}</strong></div>
            <div style="display:flex; justify-content:space-between; color:var(--leaf-dark); font-size:1rem;"><strong>Revenue</strong><strong>{{ $money($categories['subtotal'] - $categories['discount']) }}</strong></div>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>How the money came in</h2></div>
        @php $methodMax = max(1, collect($methods)->max('amount')); @endphp
        @foreach($methods as $row)
            <div class="bar-row">
                <div style="width:170px;">{{ $row['label'] }}</div>
                <div class="bar-track"><div class="bar-fill" style="width:{{ $pct($row['amount'], $methodMax) }}%; background:#6A4C9C;"></div></div>
                <strong style="min-width:100px; text-align:right;">{{ $money($row['amount']) }}</strong>
            </div>
        @endforeach
    </div>
</div>
@endunless

{{-- Who, what and when --}}
<div class="portal-grid" style="grid-template-columns:1fr 1fr; align-items:start;">
    <div class="panel">
        <div class="panel-head"><h2>{{ $focus ? 'Who performed it' : 'Veterinarians & groomers' }}</h2></div>
        <table class="admin-table">
            <tr><th>Name</th><th>Role</th><th>Appointments</th><th>Completed</th></tr>
            @forelse($staff as $row)
                <tr><td><strong>{{ $row['name'] }}</strong></td><td>{{ $row['role'] }}</td><td>{{ $row['count'] }}</td><td>{{ $row['completed'] }}</td></tr>
            @empty
                <tr><td colspan="4" style="color:#8a877c;">No assigned staff in this period.</td></tr>
            @endforelse
        </table>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Dogs, cats and others</h2></div>
        @php $speciesTotal = max(1, $species->sum('count')); @endphp
        @forelse($species as $row)
            <div class="bar-row">
                <div style="width:120px;">{{ $row['name'] }}</div>
                <div class="bar-track"><div class="bar-fill" style="width:{{ $pct($row['count'], $speciesTotal) }}%; background:#b7791f;"></div></div>
                <strong style="min-width:90px; text-align:right;">{{ $row['count'] }} ({{ $pct($row['count'], $speciesTotal) }}%)</strong>
            </div>
        @empty
            <p style="color:#8a877c; font-size:0.88rem; margin:0;">No appointments in this period.</p>
        @endforelse
    </div>
</div>

<div class="portal-grid" style="grid-template-columns:1fr 1fr; align-items:start;">
    <div class="panel">
        <div class="panel-head"><h2>Busiest weekdays</h2></div>
        @include('admin._bars', ['series' => $weekdays, 'field' => 'v', 'money' => false, 'color' => '#6FA828'])
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Busiest hours</h2></div>
        @include('admin._bars', ['series' => $hours, 'field' => 'v', 'money' => false, 'color' => '#6FA828'])
        <p style="font-size:0.74rem; color:#8a877c; margin:8px 0 0;">Emergency visits are not included (they have no fixed time).</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h2>{{ $materials['title'] }}</h2></div>
    <table class="admin-table">
        <tr><th>Item</th><th>Quantity</th></tr>
        @forelse($materials['rows'] as $row)
            <tr><td><strong>{{ $row['name'] }}</strong></td><td>{{ $row['qty'] }} {{ $row['unit'] }}</td></tr>
        @empty
            <tr><td colspan="2" style="color:#8a877c;">{{ $focus ? 'No materials were taken for this service in this period. Set them up in Inventory → Service materials.' : 'No stock was taken in this period.' }}</td></tr>
        @endforelse
    </table>
</div>

{{-- Forecast --}}
<div class="panel">
    <div class="panel-head">
        <h2>Forecast: next 3 months{{ $focus ? ' · ' . $service->name : '' }}</h2>
        <span style="font-size:0.8rem; color:#8a877c;">Based on the last 12 full months</span>
    </div>

    @if($forecast['count'] === null)
        <p style="color:#8a877c; font-size:0.9rem; margin:0;">
            Not enough data yet to draw a trend. A forecast needs at least <strong>3 months</strong> with appointments (there {{ $forecast['months'] === 1 ? 'is' : 'are' }} {{ $forecast['months'] }} so far{{ $focus ? ' for this service' : '' }}).
        </p>
    @else
        <div class="portal-grid" style="grid-template-columns:1fr 1fr; align-items:start;">
            <div>
                <div style="font-size:0.8rem; font-weight:700; color:#6b675e; margin-bottom:4px;">Appointments per month</div>
                @include('admin._bars', ['series' => $forecastBars, 'field' => 'appointments', 'money' => false, 'color' => '#6FA828'])
            </div>
            <div>
                <div style="font-size:0.8rem; font-weight:700; color:#6b675e; margin-bottom:4px;">Revenue per month</div>
                @include('admin._bars', ['series' => $forecastBars, 'field' => 'revenue', 'money' => true, 'color' => '#2a5d8a'])
            </div>
        </div>

        <table class="admin-table" style="margin-top:12px;">
            <tr><th>Month</th><th>Expected appointments</th><th>Expected revenue</th></tr>
            @foreach($forecast['predict'] as $row)
                <tr><td><strong>{{ $row['label'] }}</strong></td><td>{{ $row['appointments'] }}</td><td>{{ $money($row['revenue']) }}</td></tr>
            @endforeach
        </table>

        @php
            $slope = $forecast['count']['slope'];
            $r2 = $forecast['count']['r2'];
            $fit = $r2 >= 0.7 ? 'strong' : ($r2 >= 0.4 ? 'moderate' : 'weak');
        @endphp
        <p style="font-size:0.82rem; color:#4a463d; margin:10px 0 0; line-height:1.6;">
            The trend is <strong>{{ $slope > 0.05 ? 'going up' : ($slope < -0.05 ? 'going down' : 'flat') }}</strong>
            ({{ $slope >= 0 ? '+' : '' }}{{ number_format($slope, 1) }} appointments per month).
            How well the line fits the past months (R²): <strong>{{ number_format($r2, 2) }}</strong>, a {{ $fit }} fit.
            This is a straight-line estimate, not a promise: real months move with seasons and events.
        </p>
    @endif
</div>

{{-- Definitions --}}
<details class="panel" style="cursor:pointer;">
    <summary style="font-weight:700; color:var(--leaf-dark);">How to read these numbers</summary>
    <ul style="font-size:0.84rem; color:#4a463d; line-height:1.8; margin:10px 0 0; padding-left:18px;">
        <li><strong>Everything is counted by the visit date</strong> (the date of the appointment).</li>
        <li><strong>Appointments</strong> are booked appointments that were not cancelled (completed, no-show and upcoming). <strong>Completed</strong> are the finished visits.</li>
        <li><strong>Revenue</strong> counts only <strong>paid</strong> invoices, after discounts. <strong>Outstanding</strong> is what unpaid invoices still owe. Draft and voided invoices are never counted.</li>
        <li><strong>When you pick one service,</strong> the page shows only that service: how often it was booked or done, the revenue of its invoice lines (before discounts), who performed it, the materials it used, and its own forecast.</li>
        <li><strong>Revenue by category</strong> adds the invoice lines (services, surgery, medicines, supplies, confinement, other), subtracts the discounts, and arrives at the revenue.</li>
        <li><strong>Forecast:</strong> a straight line fitted to the last 12 full months (ordinary least squares). R² near 1 means the past months follow the line closely.</li>
    </ul>
</details>
@endsection