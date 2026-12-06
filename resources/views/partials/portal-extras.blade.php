<style>
    /* ---------- Larger back buttons ---------- */
    a.back-btn {
        font-size: 1.02rem !important; font-weight: 700 !important; padding: 12px 26px !important;
        display: inline-flex !important; align-items: center; gap: 6px; line-height: 1.2;
    }

    /* ---------- Menu toggle (side menu) ---------- */
    #sbToggle {
        position: fixed; top: 12px; left: 12px; z-index: 1100; width: 48px; height: 48px;
        border-radius: 12px; border: 1.5px solid #D9D6C8; background: #fff; font-size: 1.5rem;
        cursor: pointer; box-shadow: 0 2px 10px rgba(0,0,0,.15); display: none; align-items: center; justify-content: center;
    }
    #sbBackdrop { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.45); z-index: 1000; }
    .sb-collapse-btn {
        display: block; margin: 10px 12px 0 auto; background: none; border: 1px solid #D9D6C8; border-radius: 999px;
        padding: 6px 14px; font-size: .78rem; cursor: pointer; color: #6b675e; font-family: inherit;
    }

    /* Small screens and phones: the menu is a drawer that opens with the button */
    @media (max-width: 900px) {
        #sbToggle { display: flex; }
        .portal { display: block !important; }
        .portal-sidebar {
            display: flex !important; flex-direction: column;
            position: fixed !important; top: 0; left: 0; bottom: 0; height: 100% !important;
            width: 270px !important; max-width: 85vw; z-index: 1050 !important; overflow-y: auto;
            transform: translateX(-105%); transition: transform .25s ease; box-shadow: 0 0 26px rgba(0,0,0,.28);
        }
        body.sb-open .portal-sidebar { transform: translateX(0); }
        body.sb-open #sbBackdrop { display: block; }
        .portal-main { margin-left: 0 !important; width: 100% !important; max-width: 100% !important; padding-top: 70px !important; }
    }

    /* Large screens: the menu can be hidden with the "Hide menu" button */
    @media (min-width: 901px) {
        body.sb-hidden #sbToggle { display: flex; }
        body.sb-hidden .portal { display: block !important; }
        body.sb-hidden .portal-sidebar { display: none !important; }
        body.sb-hidden .portal-main { margin-left: 0 !important; width: 100% !important; max-width: 100% !important; padding-top: 70px !important; }
    }
</style>

<button type="button" id="sbToggle" aria-label="Open the menu" title="Menu"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#4A7A1E" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
<div id="sbBackdrop"></div>

<script>
(function () {
    // Back buttons: every link that starts with an arrow gets the larger style.
    document.querySelectorAll('a.pill-btn, a.btn').forEach(function (a) {
        if (a.textContent.trim().indexOf('←') === 0) { a.classList.add('back-btn'); }
    });

    var sidebar = document.querySelector('.portal-sidebar');
    if (!sidebar) { return; }

    var body = document.body;
    var toggle = document.getElementById('sbToggle');
    var backdrop = document.getElementById('sbBackdrop');
    var mq = window.matchMedia('(max-width: 900px)');
    var KEY = 'furrhouse-sidebar-hidden';

    function read() { try { return localStorage.getItem(KEY) === '1'; } catch (e) { return false; } }
    function save(v) { try { localStorage.setItem(KEY, v ? '1' : '0'); } catch (e) {} }

    function apply() {
        if (mq.matches) { body.classList.remove('sb-hidden'); }
        else { body.classList.remove('sb-open'); body.classList.toggle('sb-hidden', read()); }
    }

    // A "Hide menu" button at the top of the menu (it closes the drawer on small screens).
    var collapse = document.createElement('button');
    collapse.type = 'button';
    collapse.className = 'sb-collapse-btn';
    collapse.textContent = '« Hide menu';
    sidebar.insertBefore(collapse, sidebar.firstChild);

    collapse.addEventListener('click', function () {
        if (mq.matches) { body.classList.remove('sb-open'); }
        else { save(true); body.classList.add('sb-hidden'); }
    });

    toggle.addEventListener('click', function () {
        if (mq.matches) { body.classList.toggle('sb-open'); }
        else { save(false); body.classList.remove('sb-hidden'); }
    });

    backdrop.addEventListener('click', function () { body.classList.remove('sb-open'); });

    sidebar.addEventListener('click', function (e) {
        if (mq.matches && e.target.closest('a')) { body.classList.remove('sb-open'); }
    });

    if (mq.addEventListener) { mq.addEventListener('change', apply); } else { mq.addListener(apply); }
    apply();
})();

</script>
@include('partials.breed-dropdown')
@include('partials.password-toggle')
