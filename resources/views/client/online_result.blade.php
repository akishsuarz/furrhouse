@extends('layouts.client-portal')
@section('content')

<div style="max-width:560px; margin:48px auto 0; text-align:center;">
    <h1 style="font-family:'Fredoka',sans-serif; font-size:1.8rem; margin:0 0 6px; color:{{ $kind === 'failed' ? '#8E2F22' : '#6b675e' }};">{{ $title }}</h1>
    <p style="margin:0 0 22px; color:#6b675e; font-size:0.95rem;">{{ $message }}</p>

    <div class="panel" style="text-align:center;">
        <p style="font-size:0.95rem; color:#4a463d; margin:6px 0 0;">
            Going back to {{ $target }} in <strong id="count">{{ $seconds }}</strong> <span id="unit">seconds</span>…
        </p>

        <div style="height:6px; background:#EAF4DE; border-radius:999px; overflow:hidden; margin:14px 0 18px;">
            <div id="bar" style="height:100%; width:100%; background:var(--leaf);"></div>
        </div>

        <a href="{{ $backUrl }}" class="confirm-btn" style="display:inline-block; text-decoration:none; width:auto; padding:10px 26px;">Go back now</a>
    </div>
</div>

<noscript><meta http-equiv="refresh" content="{{ $seconds }};url={{ $backUrl }}"></noscript>
<script>
    let left = {{ $seconds }};
    const back = @json($backUrl);
    const countEl = document.getElementById('count');
    const unitEl = document.getElementById('unit');
    const bar = document.getElementById('bar');

    requestAnimationFrame(() => {
        bar.style.transition = 'width ' + left + 's linear';
        bar.style.width = '0%';
    });

    const timer = setInterval(() => {
        left--;
        countEl.textContent = Math.max(left, 0);
        unitEl.textContent = left === 1 ? 'second' : 'seconds';
        if (left <= 0) {
            clearInterval(timer);
            window.location.replace(back);
        }
    }, 1000);
</script>
@endsection
