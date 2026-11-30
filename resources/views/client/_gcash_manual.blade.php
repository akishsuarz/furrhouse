<div style="text-align:center; margin:10px 0 12px;">
    @if($hasQr)
        <img src="{{ asset('images/gcash-qr.png') }}" alt="GCash QR code" style="width:210px; max-width:100%; border-radius:12px; border:1.5px solid var(--line);">
    @else
        <div style="width:210px; max-width:100%; height:210px; margin:0 auto; border:2px dashed var(--line); border-radius:12px; display:flex; align-items:center; justify-content:center; color:#8a877c; font-size:0.85rem; padding:16px;">GCash QR code will appear here</div>
    @endif
</div>

<ol style="font-size:0.85rem; color:#4a463d; padding-left:18px; line-height:1.6; margin:0 0 10px;">
    <li>Open GCash and scan the QR code.</li>
    <li>Pay exactly <strong>₱{{ number_format($amount, 2) }}</strong>.</li>
    <li>Copy the <strong>reference number</strong> from your GCash receipt and enter it below.</li>
</ol>

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" style="margin-top:12px;">
    @csrf
    <p style="font-size:0.75rem; color:#8a877c; margin:0 0 6px;"><span style="color:#c0392b; font-weight:700;">*</span> Required field</p>

    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">GCash reference number <span style="color:#c0392b; font-weight:700;">*</span></label>
    <input type="text" name="reference_no" value="{{ old('reference_no') }}" inputmode="numeric" required placeholder="e.g. 1234 567 890123"
           style="width:100%; padding:9px 12px; border:1.5px solid var(--line); border-radius:8px; margin-bottom:12px;">

    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;">Screenshot of the receipt (optional)</label>
    <input type="file" name="proof" accept="image/*" style="width:100%; margin-bottom:14px;">

    <button type="submit" class="confirm-btn">I've paid — submit for verification</button>
</form>