{{-- Adds a show / hide (eye) button inside every password box. Included by the auth layout and the portal layouts. --}}
<style>
    .pw-wrap { position: relative; display: block; width: 100%; }
    .pw-wrap > input { width: 100%; box-sizing: border-box; padding-right: 46px !important; }
    .pw-wrap > input::-ms-reveal, .pw-wrap > input::-ms-clear { display: none; }
    .pw-toggle {
        position: absolute; left: 0; top: 0; width: 34px; height: 34px; padding: 0; margin: 0;
        display: flex; align-items: center; justify-content: center;
        background: transparent; border: 0; border-radius: 8px; cursor: pointer; color: #6b675e;
    }
    .pw-toggle:hover { color: #4A7A1E; background: #EAF4DE; }
    .pw-toggle:focus-visible { outline: 2px solid #6FA828; }
    .pw-toggle svg { width: 20px; height: 20px; display: block; }
</style>
<script>
(function () {
    var EYE = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var EYE_OFF = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17.94 17.94A10.94 10.94 0 0 1 12 19C5 19 1 12 1 12a18.5 18.5 0 0 1 5.06-5.94M9.9 4.24A10.9 10.9 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12A3 3 0 1 1 9.88 9.88"/><path d="M1 1l22 22"/></svg>';

    function place(input, btn) {
        btn.style.top = (input.offsetTop + (input.offsetHeight - 34) / 2) + 'px';
        btn.style.left = (input.offsetLeft + input.offsetWidth - 34 - 8) + 'px';
    }

    function enhance(input) {
        if (input.dataset.pw) return;
        input.dataset.pw = '1';

        var wrap = document.createElement('span');
        wrap.className = 'pw-wrap';
        input.parentNode.insertBefore(wrap, input);
        wrap.appendChild(input);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'pw-toggle';
        btn.setAttribute('aria-label', 'Show password');
        btn.setAttribute('title', 'Show password');
        btn.innerHTML = EYE_OFF;   // hidden now: slashed eye
        wrap.appendChild(btn);

        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = show ? EYE : EYE_OFF;   // visible: open eye, hidden: slashed eye
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            btn.setAttribute('title', show ? 'Hide password' : 'Show password');
            place(input, btn);
            input.focus();
        });

        place(input, btn);
        window.addEventListener('resize', function () { place(input, btn); });
        window.addEventListener('load', function () { place(input, btn); });
        if (window.ResizeObserver) new ResizeObserver(function () { place(input, btn); }).observe(input);
    }

    function run() { document.querySelectorAll('input[type="password"]').forEach(enhance); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();
</script>
