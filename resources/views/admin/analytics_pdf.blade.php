<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Analytics — {{ $periodLabel }}</title>
    <style>
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 11px; color: #232323; margin: 26px; }
        h1 { font-size: 18px; color: #4A7A1E; margin: 0 0 2px; }
        h2 { font-size: 13px; color: #4A7A1E; margin: 18px 0 6px; border-bottom: 2px solid #6FA828; padding-bottom: 3px; }
        .sub { color: #6b675e; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        th { background: #EAF4DE; text-align: left; padding: 5px 6px; border: 1px solid #D9D6C8; }
        td { padding: 5px 6px; border: 1px solid #D9D6C8; }
        td.n, th.n { text-align: right; }
        .note { font-size: 10px; color: #6b675e; }
    </style>
</head>
<body>
@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $s = $summary;
    $focus = $service !== null;
@endphp

<h1>Furrhouse Veterinary Clinic — Analytics</h1>
<div class="sub">{{ $periodLabel }} · {{ $focus ? 'Only: ' . $service->name : 'All services' }} · Created {{ now()->format('M d, Y g:i A') }}</div>

<h2>Summary</h2>
<table>
    <tr><th>Measure</th><th class="n">Value</th></tr>
    <tr><td>Appointments (not cancelled)</td><td class="n">{{ $s['appointments'] }}</td></tr>
    <tr><td>Completed visits</td><td class="n">{{ $s['completed'] }}</td></tr>
    <tr><td>No-shows</td><td class="n">{{ $s['no_show'] }}</td></tr>
    <tr><td>Cancelled</td><td class="n">{{ $s['cancelled'] }}</td></tr>
    <tr><td>Upcoming</td><td class="n">{{ $s['upcoming'] }}</td></tr>
    <tr><td>Emergency (ER) visits</td><td class="n">{{ $s['emergencies'] }}</td></tr>
    <tr><td>{{ $focus ? 'Revenue from this service (paid, before discounts)' : 'Revenue (paid invoices)' }}</td><td class="n">{{ $money($s['revenue']) }}</td></tr>
    <tr><td>Outstanding (unpaid invoices)</td><td class="n">{{ $money($s['outstanding']) }}</td></tr>
    <tr><td>Average per paid visit</td><td class="n">{{ $money($s['average']) }}</td></tr>
    @if($focus)
        <tr><td>Times performed (completed)</td><td class="n">{{ $s['performed'] }}</td></tr>
        <tr><td>Share of all appointments</td><td class="n">{{ $share }}%</td></tr>
    @else
        <tr><td>Discounts given</td><td class="n">{{ $money($s['discounts']) }}</td></tr>
    @endif
</table>

<h2>Trend</h2>
<table>
    <tr><th>Period</th><th class="n">Appointments</th><th class="n">Completed</th><th class="n">Revenue</th></tr>
    @foreach($series as $r)
        <tr><td>{{ $r['long'] }}</td><td class="n">{{ $r['appointments'] }}</td><td class="n">{{ $r['completed'] }}</td><td class="n">{{ $money($r['revenue']) }}</td></tr>
    @endforeach
</table>

@unless($focus)
<h2>Services</h2>
<table>
    <tr><th>Service</th><th class="n">Booked</th><th class="n">Completed</th><th class="n">Revenue</th></tr>
    @foreach($services as $r)
        <tr><td>{{ $r['name'] }}</td><td class="n">{{ $r['booked'] }}</td><td class="n">{{ $r['completed'] }}</td><td class="n">{{ $money($r['revenue']) }}</td></tr>
    @endforeach
</table>

<h2>Revenue by category</h2>
<table>
    <tr><th>Category</th><th class="n">Amount</th></tr>
    @foreach($categories['rows'] as $r)
        <tr><td>{{ $r['label'] }}</td><td class="n">{{ $money($r['amount']) }}</td></tr>
    @endforeach
    <tr><td>Discounts given</td><td class="n">− {{ $money($categories['discount']) }}</td></tr>
    <tr><td><strong>Revenue</strong></td><td class="n"><strong>{{ $money($categories['subtotal'] - $categories['discount']) }}</strong></td></tr>
</table>

<h2>How the money came in</h2>
<table>
    <tr><th>Method</th><th class="n">Amount</th></tr>
    @foreach($methods as $r)
        <tr><td>{{ $r['label'] }}</td><td class="n">{{ $money($r['amount']) }}</td></tr>
    @endforeach
</table>
@endunless

<h2>{{ $focus ? 'Who performed it' : 'Veterinarians & groomers' }}</h2>
<table>
    <tr><th>Name</th><th>Role</th><th class="n">Appointments</th><th class="n">Completed</th></tr>
    @forelse($staff as $r)
        <tr><td>{{ $r['name'] }}</td><td>{{ $r['role'] }}</td><td class="n">{{ $r['count'] }}</td><td class="n">{{ $r['completed'] }}</td></tr>
    @empty
        <tr><td colspan="4">No assigned staff in this period.</td></tr>
    @endforelse
</table>

<h2>Forecast: next 3 months{{ $focus ? ' · ' . $service->name : '' }}</h2>
@if($forecast['count'] === null)
    <p class="note">Not enough data yet (needs at least 3 months with appointments).</p>
@else
    <table>
        <tr><th>Month</th><th class="n">Expected appointments</th><th class="n">Expected revenue</th></tr>
        @foreach($forecast['predict'] as $r)
            <tr><td>{{ $r['label'] }}</td><td class="n">{{ $r['appointments'] }}</td><td class="n">{{ $money($r['revenue']) }}</td></tr>
        @endforeach
    </table>
    <p class="note">Straight-line trend over the last 12 full months. R² = {{ number_format($forecast['count']['r2'], 2) }}. An estimate, not a promise.</p>
@endif

<p class="note" style="margin-top:14px;">Counted by visit date. Revenue counts paid invoices only, after discounts (before discounts in one-service mode). Draft and voided invoices are never counted.</p>
</body>
</html>