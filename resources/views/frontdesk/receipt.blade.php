@extends('layouts.frontdesk-portal')
@section('title', 'Receipt ' . $bill->receipt_no)
@section('content')

<style>
    @media print { .portal-sidebar, .no-print { display:none !important; } .portal-main { margin:0 !important; padding:0 !important; } }
</style>

<div class="receipt-wrap">
<div class="no-print" style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
    <a href="{{ route('frontdesk.receipts') }}" class="pill-btn" style="text-decoration:none;">← Back to Receipts</a>
    <a href="{{ route('frontdesk.bill.show', $bill) }}" class="pill-btn" style="text-decoration:none;">View the invoice</a>
    <a href="{{ route('frontdesk.receipts.pdf', $bill) }}" class="pill-btn" style="text-decoration:none;">⬇ Download PDF</a>
    <button type="button" class="pill-btn" style="cursor:pointer;" onclick="window.print()">🖨 Print</button>
    @if($bill->client)
    <form method="POST" action="{{ route('frontdesk.receipts.resend', $bill) }}" style="margin:0;">
        @csrf
        <button class="confirm-btn" style="width:auto; padding:8px 18px; margin:0;">Send to the pet owner again</button>
    </form>
    @else
        <span style="font-size:0.8rem; color:#8a877c; align-self:center;">Walk-in owner: no online account, so print this receipt for them.</span>
    @endif
</div>

<div class="panel receipt-sheet">
    @include('receipts._body', ['bill' => $bill])
</div>
</div>
@endsection