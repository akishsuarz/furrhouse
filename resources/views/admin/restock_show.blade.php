@extends('layouts.admin-portal')
@section('content')

@php
    $money = fn ($n) => '₱' . number_format($n, 2);
    $backQuery = array_filter(request()->only(['section', 'month', 'search']), fn ($v) => $v !== null && $v !== '');
    $isImage = $receipt->attachment_path && preg_match('/\.(jpe?g|png)$/i', $receipt->attachment_path);
@endphp

<style>
    @media print { .portal-sidebar, .no-print { display:none !important; } .portal-main { margin:0 !important; padding:0 !important; } }
</style>

<div class="no-print" style="margin-bottom:12px;">
    <a href="{{ route('admin.restocks', $backQuery) }}" class="pill-btn" style="text-decoration:none;">← Back to Restock History</a>
</div>

<div class="admin-topbar">
    <div>
        <h1 style="font-family:'Fredoka',sans-serif; font-size:1.4rem; margin:0; color:var(--leaf-dark);">Restock from {{ $receipt->supplier }}</h1>
        <p style="margin:2px 0 0; color:#6b675e; font-size:0.85rem;">
            {{ $receipt->purchased_on->format('F d, Y') }}{{ $receipt->receipt_no ? ' · Receipt no. ' . $receipt->receipt_no : '' }}{{ $receipt->payment_method_label ? ' · ' . $receipt->payment_method_label : '' }}
        </p>
    </div>
    <div class="admin-topbar-icons no-print">
        <button type="button" class="pill-btn" style="cursor:pointer;" onclick="window.print()">Print</button>
    </div>
</div>

<div class="portal-grid" style="grid-template-columns:1.6fr 1fr; align-items:start;">
    <div class="panel">
        <div class="panel-head"><h2>Items bought</h2></div>
        <table class="admin-table">
            <tr><th>Item</th><th>Category</th><th style="width:70px;">Qty</th><th style="width:100px;">Cost / unit</th><th style="width:110px;">Line total</th><th>Expiry · Batch</th></tr>
            @foreach($receipt->items as $i)
            <tr>
                <td><strong>{{ $i->item_name }}</strong></td>
                <td style="font-size:0.8rem; color:#6b675e;">{{ $i->category ?: '—' }}</td>
                <td>{{ $i->quantity }} {{ $i->unit }}</td>
                <td>{{ $money($i->unit_cost) }}</td>
                <td style="font-weight:700;">{{ $money($i->line_total) }}</td>
                <td style="font-size:0.78rem;">{{ $i->expiry_date ? $i->expiry_date->format('M d, Y') : '—' }}{{ $i->batch_no ? ' · ' . $i->batch_no : '' }}</td>
            </tr>
            @endforeach
        </table>

        <div style="display:flex; justify-content:space-between; border-top:2px solid var(--leaf); margin-top:12px; padding-top:8px; font-size:1.1rem; color:var(--leaf-dark);">
            <strong>Total cost</strong><strong>{{ $money($receipt->total_cost) }}</strong>
        </div>

        @if($receipt->notes)
            <p style="background:#FAF8F2; border-radius:8px; padding:8px 12px; font-size:0.84rem; margin:12px 0 0;"><strong>Notes:</strong> {{ $receipt->notes }}</p>
        @endif
    </div>

    <div>
        <div class="panel">
            <div class="panel-head"><h2>Record</h2></div>
            <div style="font-size:0.86rem; line-height:1.8;">
                <div><strong>Recorded by:</strong> {{ $receipt->recorder->full_name ?? '—' }}</div>
                <div><strong>Recorded on:</strong> {{ $receipt->created_at->format('M d, Y g:i A') }}</div>
            </div>
        </div>

        @if($receipt->attachment_path)
        <div class="panel">
            <div class="panel-head"><h2>Paper receipt</h2></div>
            @if($isImage)
                <a href="{{ $receipt->attachment_url }}" target="_blank"><img src="{{ $receipt->attachment_url }}" alt="Receipt" style="max-width:100%; border-radius:10px; border:1px solid var(--line);"></a>
            @else
                <a href="{{ $receipt->attachment_url }}" target="_blank" class="pill-btn" style="text-decoration:none;">Open the PDF</a>
            @endif
        </div>
        @endif
    </div>
</div>
@endsection