@extends('layouts.admin-portal')
@section('content')

<p style="color:#8a877c; font-size:0.82rem; margin-bottom:2px;">Dashboard → <strong style="color:var(--leaf-dark);">User Management</strong></p>
<div class="admin-topbar">
    <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Staff Account Management</h1>
</div>

<div class="stat-row">
    <div class="stat-card"><div class="num">{{ $counts['admin'] }}</div><div class="label">Administrators</div></div>
    <div class="stat-card"><div class="num">{{ $counts['vet'] }}</div><div class="label">Veterinarians</div></div>
    <div class="stat-card"><div class="num">{{ $counts['frontdesk'] }}</div><div class="label">Front Desk Staff</div></div>
    <div class="stat-card"><div class="num">{{ $counts['groomer'] }}</div><div class="label">Groomers</div></div>
</div>

<div class="portal-grid">
    <div class="panel">
        <div class="panel-head">
            <h2>All Staff Accounts</h2>
            <div class="filter-toggle" id="statusFilter">
                <button type="button" class="active" data-filter="all">All</button>
                <button type="button" data-filter="active">Active</button>
                <button type="button" data-filter="inactive">Inactive</button>
            </div>
        </div>

        <table class="admin-table">
            <tr><th>User</th><th>Role</th><th>Email</th><th>Status</th><th>Last Login</th><th></th></tr>
            @foreach($staff as $s)
            @php
                $initials = collect(explode(' ', $s->full_name))->map(fn($w) => strtoupper($w[0] ?? ''))->take(2)->implode('');
                $colors = ['admin' => '#4A7A1E', 'vet' => '#2A5D8A', 'frontdesk' => '#8A6D3B', 'groomer' => '#6A4C9C'];
            @endphp
            <tr data-status="{{ $s->is_active ? 'active' : 'inactive' }}">
                <td style="display:flex; align-items:center; gap:8px;">
                    <div class="avatar-circle" style="background:{{ $colors[$s->role] }};">{{ $initials }}</div>
                    {{ $s->full_name }}
                </td>
                <td><span class="role-pill {{ $s->role }}">{{ ucfirst($s->role === 'frontdesk' ? 'Front Desk' : $s->role) }}</span></td>
                <td style="font-size:0.82rem;">{{ $s->email }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.users.toggle', $s) }}" style="display:inline;">
                        @csrf
                        <button type="submit" class="status-pill {{ $s->is_active ? 'active' : 'inactive' }}" style="border:none; cursor:pointer;">
                            {{ $s->is_active ? '● Active' : '● Inactive' }}
                        </button>
                    </form>
                </td>
                <td style="font-size:0.8rem; color:#6b675e;">{{ $s->last_login_at ? $s->last_login_at->diffForHumans() : 'Never' }}</td>
                <td></td>
            </tr>
            @endforeach
        </table>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Add New Staff</h2></div>
        @if(session('success'))
            <div class="portal-alert-success" style="font-size:0.82rem;">{{ session('success') }}</div>
        @endif
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Full Name</label>
            <input type="text" name="full_name" required placeholder="Enter full name" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 12px;">
                <div>
                    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Username</label>
                    <input type="text" name="username" required placeholder="e.g. john.smith" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                </div>
                <div>
                    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Role</label>
                    <select name="role" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                        <option value="">Select role...</option>
                        <option value="admin">Administrator</option>
                        <option value="vet">Veterinarian</option>
                        <option value="frontdesk">Front Desk</option>
                        <option value="groomer">Groomer</option>
                    </select>
                </div>
            </div>

            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Email Address</label>
            <input type="email" name="email" required placeholder="staff@furrhouse.ph" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Contact Number</label>
            <input type="text" name="contact_number" placeholder="+63 9XX XXX XXXX" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:16px;">

            <div style="background:var(--leaf-pale); border-radius:8px; padding:10px 14px; font-size:0.78rem; color:var(--leaf-dark); margin-bottom:14px;">
                ℹ️ A temporary password will be generated automatically and shown after account creation.
            </div>

            <button type="submit" class="confirm-btn">Create Account</button>
        </form>
    </div>
</div>

<script>
document.querySelectorAll('#statusFilter button').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#statusFilter button').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const filter = btn.dataset.filter;
        document.querySelectorAll('tr[data-status]').forEach(row => {
            row.style.display = (filter === 'all' || row.dataset.status === filter) ? '' : 'none';
        });
    });
});
</script>
@endsection
