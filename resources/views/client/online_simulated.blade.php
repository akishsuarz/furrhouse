<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Practice checkout — Sandbox</title>
    <style>
        body { margin:0; font-family: Arial, Helvetica, sans-serif; background:#E9F7EE; color:#1d2b22; }
        .wrap { max-width:430px; margin:0 auto; min-height:100vh; background:#fff; box-shadow:0 0 30px rgba(0,0,0,.08); position:relative; }
        .top { background:#0d9b4a; color:#fff; padding:20px; display:flex; justify-content:space-between; align-items:center; }
        .top strong { font-size:1.25rem; letter-spacing:.5px; }
        .badge { background:#fff; color:#0d9b4a; border-radius:999px; padding:3px 11px; font-size:.7rem; font-weight:700; }
        .banner { background:#FFF4D6; color:#7a5b00; padding:10px 20px; font-size:.82rem; }
        .body { padding:22px 20px 30px; }
        .label { font-size:.72rem; color:#7b867f; font-weight:700; text-transform:uppercase; margin-top:16px; }
        .val { font-size:.98rem; margin-top:3px; }
        .amount { font-size:2.1rem; font-weight:700; margin:16px 0 6px; color:#0d6e36; }
        button { width:100%; padding:14px; border-radius:12px; border:none; font-size:1rem; font-weight:700; cursor:pointer; margin-top:12px; font-family:inherit; }
        .pay { background:#0d9b4a; color:#fff; }
        .decline { background:#fff; color:#b04a3a; border:1.5px solid #E8B9B1; font-size:.9rem; padding:11px; }
        .cancel { display:block; text-align:center; margin-top:16px; color:#5a655e; font-size:.9rem; }
        #processing { display:none; position:absolute; inset:0; background:rgba(255,255,255,.95); align-items:center; justify-content:center; flex-direction:column; gap:14px; font-weight:700; color:#0d6e36; }
        .spin { width:44px; height:44px; border:5px solid #CDEBD8; border-top-color:#0d9b4a; border-radius:50%; animation:spin .8s linear infinite; }
        @keyframes spin { to { transform:rotate(360deg); } }
    </style>
</head>
<body>
<div class="wrap">
    <div class="top"><strong>Maya · sandbox</strong><span class="badge">PRACTICE</span></div>
    <div class="banner">This is a built-in practice checkout. No real money moves.</div>

    <div class="body">
        <div class="label">Pay to</div>
        <div class="val">Furrhouse Veterinary Clinic</div>

        <div class="label">For</div>
        <div class="val">{{ $description }}</div>

        <div class="amount">₱{{ number_format($amount, 2) }}</div>

        <div class="label">Pay with</div>
        <div class="val">Maya test wallet · +63 990 010 0900</div>

        <form id="payForm" method="POST" action="{{ $confirmUrl }}">
            @csrf
            <input type="hidden" name="outcome" id="outcome" value="success">
            <button type="button" class="pay" id="payBtn">Pay ₱{{ number_format($amount, 2) }}</button>
            <button type="button" class="decline" id="declineBtn">Simulate a declined payment</button>
        </form>

        <a class="cancel" href="{{ $backUrl }}">Cancel and go back</a>
    </div>

    <div id="processing"><div class="spin"></div><div>Processing payment…</div></div>
</div>

<script>
function submitWith(outcome) {
    document.getElementById('outcome').value = outcome;
    document.getElementById('processing').style.display = 'flex';
    setTimeout(function () { document.getElementById('payForm').submit(); }, 900);
}
document.getElementById('payBtn').addEventListener('click', function () { submitWith('success'); });
document.getElementById('declineBtn').addEventListener('click', function () { submitWith('failed'); });
</script>
</body>
</html>