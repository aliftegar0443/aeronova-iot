<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1120">
    <meta name="description" content="AeroNova IoT Air Intelligence - pemantauan kualitas udara dan otomasi perangkat dalam satu platform.">
    <link rel="icon" type="image/svg+xml" href="{{ asset('aeronova-favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('aeronova-logo.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <title>AeroNova | IoT Air Intelligence</title>
    <style>
        :root{color-scheme:dark;--page:#0b1120;--card:#111827;--border:#243247;--muted:#94a3b8;--text:#f8fafc;--teal:#2dd4bf;--cyan:#38bdf8}
        *{box-sizing:border-box}body{margin:0;min-width:320px;background:radial-gradient(ellipse at 75% -10%,rgba(45,212,191,.14),transparent 40%),radial-gradient(ellipse at 0 70%,rgba(56,189,248,.07),transparent 35%),var(--page);color:var(--text);font-family:Poppins,ui-sans-serif,system-ui,sans-serif}
        a{color:inherit;text-decoration:none}.shell{width:min(1160px,calc(100% - 44px));margin:auto}.topbar{height:88px;display:flex;align-items:center;justify-content:space-between;gap:22px;border-bottom:1px solid rgba(148,163,184,.12)}
        .brand{display:flex;align-items:center;gap:12px}.brand-mark{display:grid;width:44px;height:44px;place-items:center;border:1px solid rgba(45,212,191,.28);border-radius:14px;background:linear-gradient(145deg,rgba(45,212,191,.18),rgba(56,189,248,.08))}.brand-mark svg{width:34px;height:34px}.brand strong{display:block;font-size:15px;letter-spacing:.02em}.brand small{display:block;margin-top:3px;color:var(--muted);font-size:9px;letter-spacing:.17em;text-transform:uppercase}
        .nav-actions{display:flex;align-items:center;gap:10px}.button{display:inline-flex;min-height:42px;align-items:center;justify-content:center;padding:0 16px;border:1px solid var(--border);border-radius:11px;color:#dbeafe;font-size:12px;font-weight:600;transition:.2s}.button:hover{border-color:rgba(45,212,191,.55);transform:translateY(-1px)}.button-primary{border-color:transparent;background:linear-gradient(110deg,var(--teal),var(--cyan));color:#07141b}
        .hero{position:relative;display:grid;grid-template-columns:1.15fr .85fr;align-items:center;gap:60px;padding:96px 0 88px}.hero:after{position:absolute;z-index:-1;right:4%;top:18%;width:310px;height:310px;border:1px solid rgba(45,212,191,.12);border-radius:50%;box-shadow:0 0 0 32px rgba(45,212,191,.025),0 0 0 72px rgba(56,189,248,.025);content:""}
        .eyebrow{display:flex;align-items:center;gap:9px;color:#79e6d9;font-size:10px;font-weight:700;letter-spacing:.19em;text-transform:uppercase}.eyebrow span{width:7px;height:7px;border-radius:50%;background:var(--teal);box-shadow:0 0 13px var(--teal)}h1,h2,h3,p{margin:0}.hero h1{max-width:680px;margin-top:22px;font-size:clamp(2.7rem,6vw,5rem);line-height:1.08;letter-spacing:-.065em}.hero h1 em{color:var(--teal);font-style:normal}.hero-copy>p{max-width:575px;margin-top:22px;color:#9eafbf;font-size:14px;line-height:1.9}.hero-actions{display:flex;flex-wrap:wrap;gap:11px;margin-top:30px}
        .device-panel{padding:26px;border:1px solid rgba(148,163,184,.14);border-radius:24px;background:linear-gradient(145deg,rgba(21,36,49,.92),rgba(12,21,34,.9));box-shadow:0 30px 90px rgba(0,0,0,.26)}.device-panel-head{display:flex;align-items:center;justify-content:space-between;color:#a6b6c4;font-size:11px}.device-online{display:flex;align-items:center;gap:7px;color:#9ae6c1;font-size:10px}.device-online:before{width:7px;height:7px;border-radius:50%;background:#34d399;content:""}
        .device-illustration{display:grid;height:190px;place-items:center;margin:20px 0;border:1px solid rgba(45,212,191,.12);border-radius:18px;background:radial-gradient(circle,rgba(45,212,191,.11),transparent 66%),#0c1722}.device-illustration svg{width:120px;height:120px;filter:drop-shadow(0 0 24px rgba(45,212,191,.3))}.device-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px}.device-stat{padding:13px;border:1px solid rgba(148,163,184,.1);border-radius:12px;background:rgba(255,255,255,.025)}.device-stat span{display:block;color:var(--muted);font-size:9px}.device-stat strong{display:block;margin-top:7px;color:#e2f5f4;font-size:13px}
        .features{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;padding:0 0 78px}.feature{padding:23px;border:1px solid rgba(148,163,184,.12);border-radius:17px;background:rgba(17,24,39,.7)}.feature-icon{display:grid;width:38px;height:38px;place-items:center;border-radius:12px;background:rgba(45,212,191,.1);color:var(--teal);font-size:18px}.feature h2{margin-top:19px;font-size:14px}.feature p{margin-top:8px;color:var(--muted);font-size:11px;line-height:1.8}
        .news-section{padding:66px 0 78px;border-top:1px solid rgba(148,163,184,.1)}.section-head{display:flex;align-items:end;justify-content:space-between;gap:20px;margin-bottom:24px}.section-head h2{margin-top:10px;font-size:clamp(1.5rem,3vw,2.1rem);letter-spacing:-.04em}.section-head p:last-child{color:var(--muted);font-size:11px}
        .news-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.news-card{overflow:hidden;border:1px solid rgba(148,163,184,.13);border-radius:17px;background:rgba(17,24,39,.8);transition:border-color .2s,transform .2s}.news-card:hover{transform:translateY(-3px);border-color:rgba(45,212,191,.42)}.news-card-image{display:block;width:100%;height:174px;object-fit:cover;background:#142332}.news-card-placeholder{display:grid;place-items:center;background:radial-gradient(circle,rgba(45,212,191,.16),transparent 62%),#142332}.news-card-placeholder svg{width:68px;height:68px}.news-card-body{padding:17px}.news-card-meta{display:flex;align-items:center;justify-content:space-between;gap:10px;color:var(--muted);font-size:9px}.news-badge{padding:5px 9px;border:1px solid rgba(45,212,191,.22);border-radius:999px;background:rgba(45,212,191,.08);color:#89eee1;font-size:9px;font-weight:700}.news-card h3{margin-top:14px;font-size:14px;line-height:1.5}.news-card-body>p{min-height:40px;margin-top:8px;color:var(--muted);font-size:10px;line-height:1.8}.news-card-link{display:block;margin-top:15px;color:#74e0d3;font-size:10px;font-weight:600}.news-empty{grid-column:1/-1;padding:26px;border:1px dashed var(--border);border-radius:14px;color:var(--muted);font-size:12px;text-align:center}
        footer{padding:24px 0;border-top:1px solid rgba(148,163,184,.1);color:#6e8092;font-size:10px}.footer-inner{display:flex;justify-content:space-between;gap:15px}
        @media(max-width:800px){.hero{grid-template-columns:1fr;gap:40px;padding:68px 0}.device-panel{max-width:540px}.features{grid-template-columns:1fr 1fr}.news-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:560px){.shell{width:min(100% - 28px,1160px)}.topbar{height:auto;min-height:74px;flex-wrap:wrap;padding:14px 0}.nav-actions{width:100%;justify-content:space-between}.nav-actions .button{flex:1;padding:0 8px;font-size:10px}.hero{padding:55px 0}.features,.news-grid{grid-template-columns:1fr}.section-head{align-items:flex-start;flex-direction:column}.footer-inner{flex-direction:column}}
    </style>
</head>
<body>
<header class="shell topbar">
    <a class="brand" href="{{ route('welcome') }}" aria-label="AeroNova beranda">
        <span class="brand-mark"><x-aeronova-logo aria-hidden="true" /></span>
        <span><strong>AeroNova</strong><small>IoT Air Intelligence</small></span>
    </a>
    <nav class="nav-actions" aria-label="Navigasi publik">
        <a class="button" href="{{ route('trial') }}">Mode Trial</a>
        @auth
            <a class="button" href="{{ route('dashboard') }}">Dashboard</a>
        @else
            <a class="button" href="{{ route('login') }}">Login</a>
            <a class="button button-primary" href="{{ route('register') }}">Daftar Akun</a>
        @endauth
    </nav>
</header>

<main>
    <section class="shell hero">
        <div class="hero-copy">
            <p class="eyebrow"><span></span> Air Intelligence · Team ZERO</p>
            <h1>Udara lebih baik,<br><em>hidup lebih cerdas.</em></h1>
            <p>AeroNova menghubungkan sensor dan perangkat IoT untuk membantu Anda memahami kualitas udara, memantau kondisi lingkungan secara real-time, serta mengelola perangkat dari satu pusat kendali.</p>
            <div class="hero-actions">
                <a class="button button-primary" href="{{ route('trial') }}">Jelajahi Mode Trial <span aria-hidden="true">↗</span></a>
                @guest
                    <a class="button" href="{{ route('register') }}">Mulai dengan AeroNova</a>
                @endguest
            </div>
        </div>
        <aside class="device-panel" aria-label="Ringkasan kemampuan AeroNova">
            <div class="device-panel-head"><span>AERONOVA · COMMAND CENTER</span><span class="device-online">Sistem pintar</span></div>
            <div class="device-illustration"><x-aeronova-logo aria-hidden="true" /></div>
            <div class="device-stats">
                <div class="device-stat"><span>Kualitas udara</span><strong>Real-time</strong></div>
                <div class="device-stat"><span>Sensor pintar</span><strong>Terintegrasi</strong></div>
                <div class="device-stat"><span>Kontrol kipas</span><strong>Otomatis</strong></div>
            </div>
        </aside>
    </section>

    <section class="shell features" aria-label="Fitur AeroNova">
        <article class="feature"><span class="feature-icon" aria-hidden="true">⌁</span><h2>Pemantauan Terpadu</h2><p>Kenali suhu, kelembapan, gas, dan kondisi perangkat dalam satu tampilan.</p></article>
        <article class="feature"><span class="feature-icon" aria-hidden="true">◉</span><h2>Otomasi Responsif</h2><p>Atur kendali kipas dan jadwal agar sistem merespons kebutuhan lingkungan.</p></article>
        <article class="feature"><span class="feature-icon" aria-hidden="true">✦</span><h2>Insight Lebih Cerdas</h2><p>Gunakan grafik dan AeroNova AI untuk memahami pola kualitas udara.</p></article>
    </section>

    <section class="news-section">
        <div class="shell">
            <div class="section-head">
                <div><p class="eyebrow"><span></span> Kabar terbaru</p><h2>Berita &amp; Event AeroNova</h2></div>
                <p>Pembaruan dan kegiatan terbaru dari Team ZERO.</p>
            </div>
            @include('news.cards', ['newsEvents' => $newsEvents])
        </div>
    </section>
</main>

<footer><div class="shell footer-inner"><span>AeroNova IoT · Air Intelligence Platform</span><span>Projek IoT Real-time System · Team ZERO</span></div></footer>
</body>
</html>
