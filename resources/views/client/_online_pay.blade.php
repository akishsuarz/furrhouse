@php
    $mode = config('clinic.payment_mode', 'maya_sandbox');
    $online = in_array($mode, ['maya_sandbox', 'simulated'], true);
@endphp

@if($online)
    <div style="background:#EAF1F8; border:1px solid #BFD3E6; border-radius:12px; padding:14px 16px;">
        <div style="font-size:0.88rem; color:#2a5d8a;">
             <strong>Sandbox mode</strong> — this is a practice payment. No real money moves.
        </div>

        <form method="POST" action="{{ $startUrl }}" style="margin-top:12px;">
            @csrf
            <button type="submit" class="confirm-btn">Pay ₱{{ number_format($amount, 2) }} with Maya (sandbox)</button>
        </form>

        @if($mode === 'maya_sandbox')
            <div style="font-size:0.78rem; color:#4a463d; margin-top:10px; line-height:1.6;">
                You will be taken to the Maya test page. Use the test wallet:<br>
                <strong>+639900100900</strong> · password <strong>Password@1</strong> · code <strong>123456</strong>
            </div>

            <form method="POST" action="{{ $startUrl }}" style="margin-top:10px;">
                @csrf
                <input type="hidden" name="practice" value="1">
                <button type="submit" class="pill-btn" style="border:none; cursor:pointer;">Maya's test site is not working? Use the practice checkout</button>
            </form>
        @else
            <div style="font-size:0.78rem; color:#4a463d; margin-top:10px;">You will see a practice checkout page. It works without internet.</div>
        @endif
    </div>

    <details style="margin-top:14px;">
        <summary style="cursor:pointer; font-size:0.85rem; font-weight:600; color:#4a463d;">Or pay with the clinic's GCash QR code</summary>
        @include('client._gcash_manual', ['amount' => $amount, 'action' => $manualAction, 'hasQr' => $hasQr])
    </details>
@else
    @include('client._gcash_manual', ['amount' => $amount, 'action' => $manualAction, 'hasQr' => $hasQr])
@endif