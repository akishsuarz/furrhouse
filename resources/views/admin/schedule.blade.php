@extends('layouts.admin-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Schedule</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">Staff status overview — self-service clock-in coming in a future sprint</p>
    </div>
</div>

<div class="panel">
    <div class="panel-head"><h2>📅 Today's Appointments — All Sources</h2></div>
    <table class="admin-table">
        <tr><th>Time</th><th>Pet</th><th>Owner</th><th>Service</th><th>Vet</th><th>Status</th><th>Payment</th></tr>
        @forelse($todaysAppointments as $a)
        <tr>
            <td>{{ \Carbon\Carbon::parse($a->appointment_time)->format('g:i A') }}</td>
            <td>{{ $a->pet->pet_name ?? '—' }}</td>
            <td>
                {{ $a->pet->owner_name ?? '—' }}
                @if($a->pet && $a->pet->is_guest)<span class="status-pill low">Walk-in</span>@endif
            </td>
            <td>{{ $a->service_type }}</td>
            <td>{{ $a->vet ? 'Dr. '.$a->vet->full_name : '—' }}</td>
            <td><span class="status-pill {{ str_replace('_','-',$a->status) }}">{{ ucfirst(str_replace('_',' ',$a->status)) }}</span></td>
            <td>
                @if($a->bill)
                    <span class="status-pill {{ $a->bill->payment_status }}">{{ ucfirst($a->bill->payment_status) }} · ₱{{ number_format($a->bill->total_amount, 0) }}</span>
                @else
                    <span style="color:#8a877c; font-size:0.8rem;">No bill yet</span>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="7" style="color:#8a877c;">No appointments today from any source.</td></tr>
        @endforelse
    </table>
</div>

<div class="portal-grid">
    <div class="panel">
        <div class="panel-head"><h2>👥 Staff Status</h2></div>
        <table class="admin-table">
            <tr><th>Name</th><th>Role</th><th>Status</th><th>Set Status</th></tr>
            @foreach($staff as $s)
            <tr>
                <td><strong>{{ $s->full_name }}</strong></td>
                <td><span class="role-pill {{ $s->role }}">{{ ucfirst($s->role === 'frontdesk' ? 'Front Desk' : $s->role) }}</span></td>
                <td>
                    @php
                        $statusColors = ['working' => 'done', 'lunch' => 'pending', 'surgery' => 'critical', 'day_off' => 'inactive', 'off_duty' => 'low'];
                    @endphp
                    <span class="status-pill {{ $statusColors[$s->staff_status] }}">{{ ucfirst(str_replace('_',' ',$s->staff_status)) }}</span>
                </td>
                <td>
                    <form method="POST" action="{{ route('admin.schedule.status', $s) }}" style="display:flex; gap:6px;">
                        @csrf
                        <select name="staff_status" onchange="this.form.submit()" style="padding:5px 8px; border:1px solid var(--line); border-radius:6px; font-size:0.8rem;">
                            @foreach(\App\Http\Controllers\Admin\ScheduleController::STATUSES as $st)
                                <option value="{{ $st }}" {{ $s->staff_status === $st ? 'selected' : '' }}>{{ ucfirst(str_replace('_',' ',$st)) }}</option>
                            @endforeach
                        </select>
                    </form>
                </td>
            </tr>
            @endforeach
        </table>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>🩺 Today's Scheduled Vets</h2></div>
        @forelse($todaysVets as $vetName => $appts)
        <div style="margin-bottom:14px;">
            <strong style="font-size:0.9rem;">Dr. {{ $vetName }}</strong>
            @foreach($appts as $a)
            <div style="font-size:0.82rem; color:#6b675e; padding:4px 0 4px 10px; border-left:2px solid var(--leaf-pale);">
                {{ \Carbon\Carbon::parse($a->appointment_time)->format('g:i A') }} — {{ $a->pet->pet_name ?? 'Unknown' }} ({{ $a->service_type }})
            </div>
            @endforeach
        </div>
        @empty
        <p style="font-size:0.85rem; color:#8a877c;">No vet-assigned appointments scheduled today.</p>
        @endforelse
    </div>
</div>

<div class="panel" style="background:#F3ECE1; border-color:#C9A96A;">
    <p style="font-size:0.82rem; color:#8A6D3B; margin:0;">
        💡 This page lets admin manually set each staff member's current status for now. A future sprint will let vets, front desk, and groomers clock in/out themselves (with actual timestamps), which this page will then display automatically instead of relying on manual updates.
    </p>
</div>
@endsection
