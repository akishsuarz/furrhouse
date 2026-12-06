@extends('layouts.client-portal')
@section('title', 'Receipt ' . $bill->receipt_no)
@section('content')

<style>
    @media print { .portal-sidebar, .no-print { display:none !important; } .portal-main { margin:0 !important; padding:0 !important; } }
</style>

<div class="receipt-wrap">
<div class="no-print" style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
    <a href="{{ route('client.payments') }}" class="pill-btn" style="text-decoration:none;">← Back to Payments &amp; Receipts</a>
    <a href="{{ route('client.bills.show', $bill) }}" class="pill-btn" style="text-decoration:none;">View invoice details</a>
    <a href="{{ route('client.receipts.pdf', $bill) }}" class="pill-btn" style="text-decoration:none;">⬇ Download PDF</a>
    <button type="button" class="pill-btn" style="cursor:pointer;" onclick="window.print()">Print</button>
</div>

<div class="panel receipt-sheet">
    @include('receipts._body', ['bill' => $bill])
</div>
</div>
@endsection