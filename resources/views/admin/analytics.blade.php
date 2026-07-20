@extends('layouts.app')
@section('content')
<h1>Data Analytics Dashboard</h1>
<p style="color:var(--muted);">Insights for management decision-making, based on recorded clinic data.</p>

<div class="grid-2">
    <div class="card">
        <h2>Revenue This Month</h2>
        <div class="stat-box"><div class="num">₱{{ number_format($revenue, 2) }}</div>Collected (paid bills)</div>
    </div>

    <div class="card">
        <h2>Top Requested Services</h2>
        <table>
            <tr><th>Service</th><th>Bookings</th></tr>
            @forelse($top_services as $s)
            <tr><td>{{ $s->service_type }}</td><td>{{ $s->total }}</td></tr>
            @empty
            <tr><td colspan="2">No data yet.</td></tr>
            @endforelse
        </table>
    </div>
</div>

<div class="card">
    <h2>Appointments Trend (Last 6 Months)</h2>
    @php $max_month = $monthly->max('total') ?: 1; @endphp
    <div style="display:flex; align-items:flex-end; gap:14px; height:150px; padding-top:10px;">
        @forelse($monthly as $m)
            <div style="text-align:center;">
                <div style="background:var(--sage); width:36px; height:{{ max(6, ($m->total/$max_month)*120) }}px;"></div>
                <div style="font-size:0.75rem; margin-top:4px;">{{ $m->ym }}</div>
                <div style="font-size:0.75rem; color:var(--muted);">{{ $m->total }}</div>
            </div>
        @empty
            <p>No appointment history yet.</p>
        @endforelse
    </div>
</div>

<div class="card">
    <h2>Common Diagnoses</h2>
    <table>
        <tr><th>Diagnosis</th><th>Occurrences</th></tr>
        @forelse($top_diagnoses as $d)
        <tr><td>{{ $d->diagnosis }}</td><td>{{ $d->total }}</td></tr>
        @empty
        <tr><td colspan="2">No medical records yet.</td></tr>
        @endforelse
    </table>
</div>
@endsection
