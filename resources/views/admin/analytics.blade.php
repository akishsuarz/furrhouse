@extends('layouts.admin-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">📈 Intelligent Analytics Dashboard</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Data-driven insights for Furrhouse Veterinary Clinic — viewing {{ \Carbon\Carbon::createFromFormat('Y-m', $selectedMonth)->format('F Y') }}</p>
    </div>
    <div class="admin-topbar-icons">
        <form method="GET" action="{{ route('admin.analytics') }}" style="display:flex; gap:8px; align-items:center;" id="monthForm">
            <select name="month" onchange="document.getElementById('monthForm').submit()" style="padding:8px 12px; border:1px solid var(--line); border-radius:999px; font-size:0.82rem;">
                @foreach($monthOptions as $value => $label)
                    <option value="{{ $value }}" {{ $selectedMonth === $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>
        </form>
        <a href="{{ route('admin.analytics.export', ['month' => $selectedMonth]) }}" class="pill-btn" style="text-decoration:none;">⬇ Export CSV</a>
        <a href="{{ route('admin.analytics.export_pdf', ['month' => $selectedMonth]) }}" class="confirm-btn" style="width:auto; padding:9px 18px; display:inline-block; text-decoration:none;">⬇ Download PDF</a>
    </div>
</div>

<div class="stat-row">
    <div class="stat-card">
        <div class="label" style="margin-bottom:4px;">MONTHLY PATIENTS</div>
        <div class="num">{{ $monthlyPatients }}</div>
        @if($patientsChange !== null)
            <div style="font-size:0.75rem; color:{{ $patientsChange >= 0 ? 'var(--leaf-dark)' : 'var(--danger)' }};">{{ $patientsChange >= 0 ? '↗' : '↘' }} {{ abs($patientsChange) }}% vs last month</div>
        @endif
    </div>
    <div class="stat-card">
        <div class="label" style="margin-bottom:4px;">MONTHLY REVENUE</div>
        <div class="num">₱{{ number_format($monthlyRevenue, 0) }}</div>
        @if($revenueChange !== null)
            <div style="font-size:0.75rem; color:{{ $revenueChange >= 0 ? 'var(--leaf-dark)' : 'var(--danger)' }};">{{ $revenueChange >= 0 ? '↗' : '↘' }} {{ abs($revenueChange) }}% vs last month</div>
        @endif
    </div>
    <div class="stat-card">
        <div class="label" style="margin-bottom:4px;">TOP SERVICE</div>
        <div class="num" style="font-size:1.15rem;">{{ $topService->service_type ?? '—' }}</div>
        <div style="font-size:0.75rem; color:#8a877c;">{{ $topService->total ?? 0 }} sessions this month</div>
    </div>
    <div class="stat-card">
        <div class="label" style="margin-bottom:4px;">COMMON DIAGNOSIS</div>
        <div class="num" style="font-size:1.15rem;">{{ $commonDiagnosis->diagnosis ?? '—' }}</div>
        <div style="font-size:0.75rem; color:#8a877c;">{{ $commonDiagnosis->total ?? 0 }} cases this month</div>
    </div>
</div>

<div class="portal-grid" style="grid-template-columns:1.3fr 1fr;">
    <div class="panel">
        <div class="panel-head"><h2>Monthly Appointments — {{ now()->format('Y') }}</h2></div>
        <div style="display:flex; align-items:flex-end; gap:14px; height:160px; padding:10px 6px 0;">
            @php $trendMax = max($monthlyTrend->max('total'), 1); @endphp
            @forelse($monthlyTrend as $m)
                <div style="text-align:center; flex:1;">
                    <div style="background:var(--leaf); border-radius:4px 4px 0 0; width:100%; height:{{ max(6, ($m->total/$trendMax)*130) }}px; margin:0 auto;"></div>
                    <div style="font-size:0.72rem; margin-top:4px; color:#6b675e;">{{ $m->label }}</div>
                </div>
            @empty
                <p style="color:#8a877c; font-size:0.85rem;">No appointment history yet.</p>
            @endforelse
        </div>
        <p style="font-size:0.75rem; color:#8a877c; margin-top:8px;">Appointments across the last 6 months.</p>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Service Breakdown</h2></div>
        @forelse($serviceBreakdown as $s)
        @php $pct = round(($s->total / $serviceTotal) * 100); @endphp
        <div style="margin-bottom:10px;">
            <div style="display:flex; justify-content:space-between; font-size:0.82rem; margin-bottom:3px;">
                <span>{{ $s->service_type }}</span><span style="font-weight:700;">{{ $pct }}%</span>
            </div>
            <div style="background:#F0EEE6; border-radius:999px; height:8px;">
                <div style="background:var(--leaf); border-radius:999px; height:8px; width:{{ $pct }}%;"></div>
            </div>
        </div>
        @empty
        <p style="color:#8a877c; font-size:0.85rem;">No services booked this month yet.</p>
        @endforelse
    </div>
</div>

<div class="portal-grid" style="grid-template-columns:1fr 1fr;">
    <div class="panel">
        <div class="panel-head"><h2>Top Diagnoses This Month</h2></div>
        @forelse($topDiagnoses as $d)
        <div style="margin-bottom:9px;">
            <div style="display:flex; justify-content:space-between; font-size:0.82rem; margin-bottom:3px;">
                <span>{{ $d->diagnosis }}</span><span style="font-weight:700;">{{ $d->total }}</span>
            </div>
            <div style="background:#F0EEE6; border-radius:999px; height:7px;">
                <div style="background:var(--gold); border-radius:999px; height:7px; width:{{ ($d->total/$diagnosisMax)*100 }}%;"></div>
            </div>
        </div>
        @empty
        <p style="color:#8a877c; font-size:0.85rem;">No diagnoses recorded this month yet.</p>
        @endforelse
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Patients by Species</h2></div>
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(110px,1fr)); gap:10px;">
            @foreach($speciesBreakdown as $s)
            <div class="stat-card-small" style="text-align:center;">
                <div class="num" style="font-size:1.3rem;">{{ $s->total }}</div>
                <div class="label">{{ $s->species ?: 'Unknown' }} ({{ round(($s->total/$speciesTotal)*100) }}%)</div>
            </div>
            @endforeach
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h2>💊 Most Dispensed Items This Month</h2></div>
    <p style="font-size:0.78rem; color:#8a877c; margin-top:-8px; margin-bottom:10px;">
        Based on stock taken via Inventory → Take Stock (front desk / vet usage during visits).
    </p>
    <table class="admin-table">
        <tr><th>Item</th><th>Category</th><th>Quantity Dispensed</th></tr>
        @forelse($topDispensed as $log)
        <tr>
            <td><strong>{{ $log->inventory->item_name ?? 'Deleted item' }}</strong></td>
            <td style="color:#6b675e;">{{ $log->inventory->category ?? '—' }}</td>
            <td style="font-weight:700;">{{ $log->total }}</td>
        </tr>
        @empty
        <tr><td colspan="3" style="color:#8a877c;">No stock has been taken yet this month.</td></tr>
        @endforelse
    </table>
</div>

<div class="panel" style="background:#F3ECE1; border-color:#C9A96A;">
    <p style="font-size:0.82rem; color:#8A6D3B; margin:0;">
        💡 <strong>Note on completeness:</strong> these figures reflect registered clients and pets only. Walk-in visitors without an account aren't counted yet — adding a "guest visit" intake at Front Desk (name, pet description, service, fee, without requiring an account) would let these numbers reflect all clinic activity, not just online bookings.
    </p>
</div>
@endsection
