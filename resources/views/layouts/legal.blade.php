<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') · Furrhouse Veterinary Clinic</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --leaf:#6FA828; --leaf-dark:#4A7A1E; --leaf-pale:#EAF4DE; --line:#E3DFD0; --ink:#2B2A26; --muted:#6b675e; }
        * { box-sizing: border-box; }
        body { margin:0; background:#FAF8F3; color:var(--ink); font-family:'Segoe UI', Arial, sans-serif; line-height:1.65; }
        .lg-top { background:#fff; border-bottom:1px solid var(--line); }
        .lg-top-inner { max-width:900px; margin:0 auto; padding:12px 20px; display:flex; align-items:center; gap:14px; flex-wrap:wrap; }
        .lg-top img { height:44px; width:auto; border-radius:8px; }
        .lg-brand { font-family:'Fredoka', sans-serif; font-weight:600; color:var(--leaf-dark); font-size:1.1rem; }
        .lg-nav { margin-left:auto; display:flex; gap:8px; flex-wrap:wrap; }
        .lg-nav a { padding:8px 16px; border-radius:999px; text-decoration:none; font-weight:600; font-size:0.88rem; color:var(--leaf-dark); background:var(--leaf-pale); }
        .lg-nav a.on { background:var(--leaf); color:#fff; }
        .lg-wrap { max-width:900px; margin:26px auto 60px; padding:0 20px; }
        .lg-card { background:#fff; border:1px solid var(--line); border-radius:18px; padding:34px 38px; }
        h1 { font-family:'Fredoka', sans-serif; color:var(--leaf-dark); font-size:2rem; margin:0 0 4px; }
        h2 { font-family:'Fredoka', sans-serif; color:var(--leaf-dark); font-size:1.2rem; margin:30px 0 6px; padding-top:6px; scroll-margin-top:12px; }
        h3 { font-size:0.98rem; margin:16px 0 4px; }
        p, li { font-size:0.95rem; }
        ul { padding-left:22px; margin:6px 0 10px; }
        li { margin:3px 0; }
        .lg-meta { color:var(--muted); font-size:0.86rem; margin:0 0 18px; }
        .lg-short { background:var(--leaf-pale); border:1px solid #CFE3B5; border-radius:12px; padding:14px 18px; margin:14px 0 20px; }
        .lg-short strong.t { font-family:'Fredoka', sans-serif; color:var(--leaf-dark); }
        .lg-toc { background:#FAF8F3; border:1px solid var(--line); border-radius:12px; padding:12px 18px; margin:0 0 8px; columns:2; column-gap:30px; }
        .lg-toc a { display:block; color:var(--leaf-dark); text-decoration:none; font-size:0.88rem; padding:2px 0; }
        .lg-toc a:hover { text-decoration:underline; }
        table.lg-table { width:100%; border-collapse:collapse; margin:8px 0 12px; font-size:0.88rem; }
        .lg-table th, .lg-table td { border:1px solid var(--line); padding:8px 10px; text-align:left; vertical-align:top; }
        .lg-table th { background:var(--leaf-pale); }
        .lg-note { color:var(--muted); font-size:0.85rem; }
        .lg-foot { text-align:center; color:var(--muted); font-size:0.84rem; margin-top:22px; }
        .lg-foot a { color:var(--leaf-dark); font-weight:600; }
        @media (max-width:640px) { .lg-card { padding:22px 18px; } .lg-toc { columns:1; } }
        @media print { .lg-top, .lg-foot { display:none; } .lg-card { border:0; padding:0; } body { background:#fff; } }
    </style>
</head>
<body>
    <div class="lg-top">
        <div class="lg-top-inner">
            <img src="{{ asset('images/furrhouse-logo.jpeg') }}" alt="Furrhouse Veterinary Clinic">
            <span class="lg-brand">Furrhouse Veterinary Clinic</span>
            <nav class="lg-nav">
                <a href="{{ route('legal.terms') }}" class="{{ request()->routeIs('legal.terms') ? 'on' : '' }}">Terms of Service</a>
                <a href="{{ route('legal.privacy') }}" class="{{ request()->routeIs('legal.privacy') ? 'on' : '' }}">Privacy Policy</a>
            </nav>
        </div>
    </div>

    <main class="lg-wrap">
        <div class="lg-card">
            @yield('content')
        </div>
        <p class="lg-foot">
            <a href="{{ route('login') }}">← Back to Furrhouse</a>
        </p>
    </main>
</body>
</html>
