@extends('layouts.admin-portal')
@section('content')

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Alerts</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">What needs restocking now, and the low stock alerts that were sent to you.</p>
    </div>
</div>

<div class="panel" style="{{ $lowItems->isNotEmpty() ? 'border-color:var(--danger);' : '' }}">
    <div class="panel-head"><h2>Needs restocking now ({{ $lowItems->count() }})</h2></div>
    <table class="admin-table">
        <tr><th>Item</th><th>Category</th><th>In stock</th><th>Minimum</th><th>Status</th><th></th></tr>
        @forelse($lowItems as $it)
        <tr style="{{ $it->quantity <= 0 ? 'background:#FBEAE5;' : '' }}">
            <td><strong>{{ $it->item_name }}</strong></td>
            <td style="font-size:0.82rem; color:#6b675e;">{{ $it->category ?: '—' }}</td>
            <td style="font-weight:700;">{{ $it->quantity }} {{ $it->unit }}</td>
            <td style="color:#8a877c;">{{ $it->reorder_level }}</td>
            <td><span class="status-pill {{ str_replace('_','-',$it->status) }}">{{ $it->status_label }}</span></td>
            <td><a href="{{ route('admin.restocks.create', ['item' => $it->id]) }}" class="confirm-btn" style="width:auto; padding:6px 16px; margin:0; display:inline-block; text-decoration:none;">Restock</a></td>
        </tr>
        @empty
        <tr><td colspan="6" style="color:#4a7a1e;">Everything is above its minimum stock.</td></tr>
        @endforelse
    </table>
</div>

<div class="panel">
    <div class="panel-head"><h2>Alerts sent</h2></div>
    @forelse($notifications as $n)
        @php $isNew = in_array($n->id, $unreadIds); @endphp
        <div style="display:flex; gap:12px; padding:12px 8px; border-bottom:1px solid var(--line); {{ $isNew ? 'background:#FFF6F4;' : '' }}">
            <div style="font-size:1.3rem;"></div>
            <div style="flex:1;">
                <div style="display:flex; justify-content:space-between; gap:8px; flex-wrap:wrap;">
                    <strong style="font-size:0.9rem;">
                        {{ $n->data['title'] ?? 'Alert' }}
                        @if($isNew)<span style="background:#c0392b; color:#fff; border-radius:999px; padding:1px 8px; font-size:0.64rem; margin-left:6px;">NEW</span>@endif
                    </strong>
                    <span style="font-size:0.75rem; color:#8a877c;" title="{{ $n->created_at->format('M d, Y g:i A') }}">{{ $n->created_at->diffForHumans() }}</span>
                </div>
                <div style="font-size:0.84rem; color:#4a463d; margin-top:3px;">{{ $n->data['message'] ?? '' }}</div>
                @if(!empty($n->data['url']))
                    <a href="{{ url($n->data['url']) }}" class="pill-btn" style="margin-top:6px; display:inline-block; text-decoration:none;">Restock this item</a>
                @endif
            </div>
        </div>
    @empty
        <p style="color:#8a877c; font-size:0.9rem; margin:0;">No alerts yet. You'll be alerted here, and by email, when an item reaches its minimum stock.</p>
    @endforelse

    @if($notifications->hasPages())
    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px; font-size:0.82rem;">
        <span style="color:#6b675e;">Page {{ $notifications->currentPage() }} of {{ $notifications->lastPage() }}</span>
        <div style="display:flex; gap:8px;">
            @if($notifications->previousPageUrl())<a href="{{ $notifications->previousPageUrl() }}" class="pill-btn">← Newer</a>@endif
            @if($notifications->nextPageUrl())<a href="{{ $notifications->nextPageUrl() }}" class="pill-btn">Older →</a>@endif
        </div>
    </div>
    @endif
</div>
@endsection