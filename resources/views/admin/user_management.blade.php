@extends('layouts.admin-portal')
@section('content')

<style>
    .req { color:#c0392b; font-weight:700; }
    .um-tab { padding:8px 18px; border-radius:999px; border:1.5px solid var(--line); text-decoration:none; font-size:0.85rem; font-weight:600; color:#4a463d; }
    .um-tab.active { background:var(--leaf); border-color:var(--leaf); color:#fff; }
    .um-label { font-size:0.8rem; font-weight:600; display:block; margin-bottom:3px; }
    .um-input { padding:8px 12px; border:1.5px solid var(--line); border-radius:8px; }
</style>

<p style="color:#8a877c; font-size:0.82rem; margin-bottom:2px;">Dashboard → <strong style="color:var(--leaf-dark);">User Management</strong></p>
<div class="admin-topbar">
    <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Account Management</h1>
</div>

<div style="display:flex; gap:8px; margin-bottom:14px;">
    <a href="{{ route('admin.users') }}" class="um-tab {{ $tab === 'staff' ? 'active' : '' }}">Staff Accounts</a>
    <a href="{{ route('admin.users', ['tab' => 'owners']) }}" class="um-tab {{ $tab === 'owners' ? 'active' : '' }}">Pet Owner Accounts ({{ $ownerCounts['total'] }})</a>
</div>

@if($tab === 'staff')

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
            <tr><th>User</th><th>Role</th><th>Email</th><th>Status</th><th>Last Login</th><th>Actions</th></tr>
            @foreach($staff as $s)
            @php
                $initials = strtoupper(mb_substr($s->first_name, 0, 1) . mb_substr($s->last_name, 0, 1));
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
                    @if($s->id === auth()->id())
                        <span class="status-pill active">● Active (you)</span>
                    @else
                        <form method="POST" action="{{ route('admin.users.toggle', $s) }}" style="display:inline;"
                              @if($s->is_active) onsubmit="return confirm('Deactivate {{ addslashes($s->full_name) }}? They will be signed out and cannot log in.');" @endif>
                            @csrf
                            <button type="submit" class="status-pill {{ $s->is_active ? 'active' : 'inactive' }}" style="border:none; cursor:pointer;">
                                {{ $s->is_active ? '● Active' : '● Inactive' }}
                            </button>
                        </form>
                    @endif
                </td>
                <td style="font-size:0.8rem; color:#6b675e;">{{ $s->last_login_at ? $s->last_login_at->diffForHumans() : 'Never' }}</td>
                <td><button type="button" class="pill-btn" onclick="togglePw({{ $s->id }})">Change password</button></td>
            </tr>
            <tr class="pw-row" id="pw-{{ $s->id }}" style="display:none;">
                <td colspan="6" style="background:#FAF8F2;">
                    <form method="POST" action="{{ route('admin.users.password', $s) }}" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap; padding:6px 0;">
                        @csrf
                        <div>
                            <label class="um-label">New password for {{ $s->first_name }} <span class="req">*</span></label>
                            <input type="password" name="password" class="um-input" minlength="8" required autocomplete="new-password">
                        </div>
                        <div>
                            <label class="um-label">Confirm password <span class="req">*</span></label>
                            <input type="password" name="password_confirmation" class="um-input" minlength="8" required autocomplete="new-password">
                        </div>
                        <button type="button" class="pill-btn" onclick="generatePw(this)">Generate</button>
                        <button type="submit" class="confirm-btn" style="width:auto; padding:9px 18px;">Save new password</button>
                    </form>
                    <div style="font-size:0.74rem; color:#8a877c;">At least 8 characters. Give the new password to {{ $s->first_name }} after saving.</div>
                </td>
            </tr>
            @endforeach
        </table>
    </div>

    <div class="panel">
        <div class="panel-head"><h2>Add New Staff</h2></div>
        <p style="font-size:0.75rem; color:#8a877c; margin:-6px 0 10px;"><span class="req">*</span> Required field</p>
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0 12px;">
                <div>
                    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Last Name <span class="req">*</span></label>
                    <input type="text" name="last_name" required maxlength="50" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                </div>
                <div>
                    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">First Name <span class="req">*</span></label>
                    <input type="text" name="first_name" required maxlength="50" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                </div>
                <div>
                    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Middle Name</label>
                    <input type="text" name="middle_name" maxlength="50" placeholder="Optional" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 12px;">
                <div>
                    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Username <span class="req">*</span></label>
                    <input type="text" name="username" required placeholder="e.g. john.smith" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                </div>
                <div>
                    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Role <span class="req">*</span></label>
                    <select name="role" required style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">
                        <option value="">Select role...</option>
                        <option value="admin">Administrator</option>
                        <option value="vet">Veterinarian</option>
                        <option value="frontdesk">Front Desk</option>
                        <option value="groomer">Groomer</option>
                    </select>
                </div>
            </div>

            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Email Address <span class="req">*</span></label>
            <input type="email" name="email" required placeholder="staff@furrhouse.ph" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

            <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Contact Number</label>
            <input type="text" name="contact_number" placeholder="+63 9XX XXX XXXX" style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:16px;">

            <div style="background:var(--leaf-pale); border-radius:8px; padding:10px 14px; font-size:0.78rem; color:var(--leaf-dark); margin-bottom:14px;">
                A temporary password will be generated automatically and shown after account creation.
            </div>

            <button type="submit" class="confirm-btn">Create Account</button>
        </form>
    </div>
</div>

@else

<div class="stat-row">
    <div class="stat-card"><div class="num">{{ $ownerCounts['total'] }}</div><div class="label">Pet Owners</div></div>
    <div class="stat-card"><div class="num">{{ $ownerCounts['active'] }}</div><div class="label">Active</div></div>
    <div class="stat-card"><div class="num">{{ $ownerCounts['inactive'] }}</div><div class="label">Deactivated</div></div>
</div>

<div class="panel">
    <div class="panel-head"><h2>Pet Owner Accounts</h2></div>

    <form method="GET" action="{{ route('admin.users') }}" style="display:flex; gap:10px; margin-bottom:14px;">
        <input type="hidden" name="tab" value="owners">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search by name or email..."
               style="flex:1; padding:9px 16px; border:1.5px solid var(--line); border-radius:999px; font-size:0.88rem;">
        <button type="submit" class="confirm-btn" style="width:auto; padding:9px 22px;">Search</button>
        @if($search)
            <a href="{{ route('admin.users', ['tab' => 'owners']) }}" class="pill-btn" style="display:flex; align-items:center;">Clear</a>
        @endif
    </form>

    <table class="admin-table">
        <tr><th>Owner</th><th>Email</th><th>Contact</th><th>Pets</th><th>Last Login</th><th>Status</th></tr>
        @forelse($owners as $o)
        <tr>
            <td>
                <strong>{{ $o->formal_name }}</strong>
                @unless($o->email_verified_at)
                    <span style="background:#F3ECE1; color:#8A6D3B; border-radius:999px; padding:1px 8px; font-size:0.68rem; font-weight:700; margin-left:4px;">Unverified</span>
                @endunless
                <div style="font-size:0.74rem; color:#8a877c;">Joined {{ $o->created_at->format('M d, Y') }}</div>
            </td>
            <td style="font-size:0.82rem;">{{ $o->email }}</td>
            <td style="font-size:0.82rem;">{{ $o->contact_number ?: '—' }}</td>
            <td>{{ $o->pets_count }}</td>
            <td style="font-size:0.8rem; color:#6b675e;">{{ $o->last_login_at ? $o->last_login_at->diffForHumans() : 'Never' }}</td>
            <td>
                <form method="POST" action="{{ route('admin.users.toggle', $o) }}" style="display:inline;"
                      @if($o->is_active) onsubmit="return confirm('Deactivate {{ addslashes($o->full_name) }}? They will be signed out and cannot log in until you reactivate the account.');" @endif>
                    @csrf
                    <button type="submit" class="status-pill {{ $o->is_active ? 'active' : 'inactive' }}" style="border:none; cursor:pointer;">
                        {{ $o->is_active ? '● Active' : '● Deactivated' }}
                    </button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td colspan="6" style="color:#8a877c;">No pet owners found.</td></tr>
        @endforelse
    </table>

    @if($owners->hasPages())
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; font-size:0.82rem;">
        <span style="color:#6b675e;">Page {{ $owners->currentPage() }} of {{ $owners->lastPage() }}</span>
        <div style="display:flex; gap:8px;">
            @if($owners->previousPageUrl())<a href="{{ $owners->previousPageUrl() }}" class="pill-btn">← Previous</a>@endif
            @if($owners->nextPageUrl())<a href="{{ $owners->nextPageUrl() }}" class="pill-btn">Next →</a>@endif
        </div>
    </div>
    @endif
</div>

@endif

<script>
// Staff: filter by status
document.querySelectorAll('#statusFilter button').forEach(btn => {
    btn.addEventListener('click', () => {
        document.querySelectorAll('#statusFilter button').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const filter = btn.dataset.filter;
        document.querySelectorAll('.pw-row').forEach(r => r.style.display = 'none');
        document.querySelectorAll('tr[data-status]').forEach(row => {
            row.style.display = (filter === 'all' || row.dataset.status === filter) ? '' : 'none';
        });
    });
});

// Staff: show or hide the "change password" row
function togglePw(id) {
    const row = document.getElementById('pw-' + id);
    row.style.display = row.style.display === 'none' ? '' : 'none';
}

// Fills both password boxes with a temporary password and shows it, so the admin can pass it on.
function generatePw(btn) {
    const form = btn.closest('form');
    const bytes = new Uint8Array(6);
    crypto.getRandomValues(bytes);
    const chars = 'abcdefghjkmnpqrstuvwxyz23456789';
    const pw = 'furr-' + Array.from(bytes, b => chars[b % chars.length]).join('');
    form.querySelectorAll('input[name="password"], input[name="password_confirmation"]').forEach(input => {
        input.type = 'text';
        input.value = pw;
    });
}
</script>
@endsection