<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1120">
    <link rel="icon" type="image/svg+xml" href="{{ asset('aeronova-favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('aeronova-logo.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>Mode Trial | AeroNova</title>
    <style>
        :root{color-scheme:dark;--page:#0b1120;--card:#111827;--border:#243247;--muted:#94a3b8;--text:#f8fafc;--teal:#2dd4bf;--cyan:#38bdf8}
        *{box-sizing:border-box}body{margin:0;min-width:320px;background:radial-gradient(ellipse at 80% -15%,rgba(45,212,191,.12),transparent 40%),var(--page);color:var(--text);font-family:Poppins,ui-sans-serif,system-ui,sans-serif}a{color:inherit;text-decoration:none}.shell{width:min(1120px,calc(100% - 40px));margin:auto}
        .trial-banner{padding:13px 20px;border-bottom:1px solid rgba(251,191,36,.2);background:rgba(120,76,15,.2);color:#fcd983;font-size:11px;line-height:1.7;text-align:center}.trial-banner a{color:#fff;font-weight:700;text-decoration:underline;text-underline-offset:3px}
        header{display:flex;align-items:center;justify-content:space-between;gap:18px;padding:24px 0;border-bottom:1px solid rgba(148,163,184,.12)}.brand{display:flex;align-items:center;gap:11px}.brand-mark{display:grid;width:42px;height:42px;place-items:center;border:1px solid rgba(45,212,191,.25);border-radius:13px;background:rgba(45,212,191,.08)}.brand-mark svg{width:32px;height:32px}.brand strong{display:block;font-size:14px}.brand small{display:block;margin-top:3px;color:var(--muted);font-size:9px;letter-spacing:.13em;text-transform:uppercase}.actions{display:flex;gap:9px}.button{display:inline-flex;min-height:39px;align-items:center;justify-content:center;padding:0 14px;border:1px solid var(--border);border-radius:10px;color:#dbeafe;font-size:10px;font-weight:600}.button.primary{border-color:transparent;background:linear-gradient(110deg,var(--teal),var(--cyan));color:#07141b}
        main{padding:48px 0 70px}.eyebrow{color:#79e6d9;font-size:9px;font-weight:700;letter-spacing:.17em;text-transform:uppercase}.intro{display:flex;align-items:end;justify-content:space-between;gap:18px;margin-bottom:23px}.intro h1{margin-top:10px;font-size:clamp(1.8rem,4vw,2.7rem);letter-spacing:-.05em}.intro p{max-width:510px;margin-top:9px;color:var(--muted);font-size:11px;line-height:1.8}.status{padding:9px 13px;border:1px solid rgba(251,113,133,.18);border-radius:999px;color:#fda4af;font-size:9px;white-space:nowrap}.status.online{border-color:rgba(52,211,153,.2);color:#86efac}
        .sensor-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:13px}.sensor-card{padding:18px;border:1px solid rgba(148,163,184,.13);border-radius:15px;background:linear-gradient(145deg,rgba(17,24,39,.94),rgba(15,27,40,.8))}.sensor-card span{color:var(--muted);font-size:10px}.sensor-card strong{display:block;margin-top:12px;font-size:24px;letter-spacing:-.04em}.sensor-card small{margin-left:4px;color:#8da0b2;font-size:10px;font-weight:400}.updated{margin-top:12px;color:#74869b;font-size:9px}
        .explain-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:24px}.explain-card{padding:22px;border:1px solid rgba(148,163,184,.12);border-radius:16px;background:rgba(17,24,39,.72)}.explain-card h2{font-size:14px}.explain-card p{margin-top:9px;color:var(--muted);font-size:10px;line-height:1.9}
        .news-section{margin-top:55px}.section-head{display:flex;align-items:end;justify-content:space-between;gap:16px;margin-bottom:20px}.section-head h2{margin-top:8px;font-size:20px}.section-head>p{color:var(--muted);font-size:10px}.news-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.news-card{overflow:hidden;border:1px solid rgba(148,163,184,.13);border-radius:15px;background:rgba(17,24,39,.82);transition:.2s}.news-card:hover{transform:translateY(-3px);border-color:rgba(45,212,191,.42)}.news-card-image{display:block;width:100%;height:150px;object-fit:cover;background:#142332}.news-card-placeholder{display:grid;place-items:center;background:radial-gradient(circle,rgba(45,212,191,.16),transparent 62%),#142332}.news-card-placeholder svg{width:60px;height:60px}.news-card-body{padding:15px}.news-card-meta{display:flex;justify-content:space-between;gap:8px;color:var(--muted);font-size:9px}.news-badge{padding:4px 8px;border:1px solid rgba(45,212,191,.22);border-radius:99px;background:rgba(45,212,191,.08);color:#89eee1;font-weight:700}.news-card h3{margin-top:12px;font-size:13px}.news-card-body>p{margin-top:8px;color:var(--muted);font-size:10px;line-height:1.7}.news-card-link{display:block;margin-top:13px;color:#74e0d3;font-size:10px}.news-empty{grid-column:1/-1;color:var(--muted);font-size:11px}
        @media(max-width:720px){.sensor-grid{grid-template-columns:repeat(2,1fr)}.news-grid{grid-template-columns:1fr 1fr}.intro{align-items:flex-start;flex-direction:column}.explain-grid{grid-template-columns:1fr}}@media(max-width:500px){.shell{width:calc(100% - 28px)}header{align-items:flex-start;flex-direction:column}.actions{width:100%}.actions .button{flex:1}.sensor-card strong{font-size:20px}.news-grid{grid-template-columns:1fr}.section-head{align-items:flex-start;flex-direction:column}}
    </style>
</head>
<body>
<aside class="trial-banner" role="note">Anda sedang berada di Mode Trial (Pratinjau). Silakan <a href="{{ route('login') }}">Login</a> atau <a href="{{ route('register') }}">Daftar Akun</a> untuk mengendalikan kipas, mengatur jadwal, dan menggunakan AeroNova AI.</aside>
<header class="shell">
    <a class="brand" href="{{ route('welcome') }}">
        <span class="brand-mark"><x-aeronova-logo aria-hidden="true" /></span>
        <span><strong>AeroNova</strong><small>Mode Pratinjau</small></span>
    </a>
    <nav class="actions" aria-label="Navigasi trial">
        <a class="button" href="{{ route('welcome') }}">Beranda</a>
        <a class="button" href="{{ route('login') }}">Login</a>
        <a class="button primary" href="{{ route('register') }}">Daftar Akun</a>
    </nav>
</header>

<main class="shell">
    <section class="intro">
        <div>
            <p class="eyebrow">Pratinjau baca-saja</p>
            <h1>Kondisi udara AeroNova</h1>
            <p>Pantau ringkasan pembacaan sensor terbaru. Mode trial hanya menampilkan data dan tidak menyediakan kendali perangkat.</p>
        </div>
        <span class="status {{ $isOnline ? 'online' : '' }}" id="trial-status">{{ $isOnline ? '● PERANGKAT ONLINE' : '● PERANGKAT OFFLINE' }}</span>
    </section>

    <section class="sensor-grid" aria-label="Pratinjau sensor terkini">
        <article class="sensor-card"><span>Suhu</span><strong id="trial-temperature">{{ $latestSensorLog?->temperature ?? '--' }}<small>°C</small></strong></article>
        <article class="sensor-card"><span>Kelembapan</span><strong id="trial-humidity">{{ $latestSensorLog?->humidity ?? '--' }}<small>%</small></strong></article>
        <article class="sensor-card"><span>Level gas</span><strong id="trial-gas">{{ $latestSensorLog?->gas_level ?? '--' }}<small>ADC</small></strong></article>
        <article class="sensor-card"><span>Jarak Pandang</span><strong id="trial-distance">{{ $latestSensorLog?->distance ?? '--' }}<small>cm</small></strong></article>
    </section>
    <p class="updated" id="trial-updated">Pembaruan terakhir: {{ $lastSeenAt?->format('d M Y, H:i:s') ?? 'Belum ada data sensor' }}</p>

    <section class="explain-grid" aria-label="Cara kerja alat">
        <article class="explain-card"><h2>Bagaimana AeroNova bekerja?</h2><p>Sensor pada perangkat membaca suhu, kelembapan, gas/asap, dan jarak pandang. Data dikirim ke server AeroNova untuk ditampilkan dan dipantau.</p></article>
        <article class="explain-card"><h2>Siap menggunakan fitur lengkap?</h2><p>Masuk atau buat akun untuk mengendalikan kipas, membuat jadwal otomatis, melihat analitik, serta menggunakan asisten AeroNova AI.</p></article>
    </section>

    <section class="news-section">
        <div class="section-head"><div><p class="eyebrow">Pembaruan terbaru</p><h2>Berita &amp; Event</h2></div><p>Informasi terbaru dari Admin AeroNova.</p></div>
        @include('news.cards', ['newsEvents' => $newsEvents])
    </section>
</main>

<script>
    const trialDeviceApiKey = @json(auth()->user()?->device_api_key);

    async function refreshTrialReadings() {
        if (!trialDeviceApiKey) {
            return;
        }

        try {
            const response = await fetch('/api/sensors/latest', {
                headers: {
                    Accept: 'application/json',
                    'X-API-KEY': trialDeviceApiKey,
                },
            });
            if (!response.ok) {
                throw new Error('Pembacaan sensor tidak dapat dimuat.');
            }

            const data = await response.json();
            const readings = {
                'trial-temperature': [data.t, '°C'],
                'trial-humidity': [data.h, '%'],
                'trial-gas': [data.gas_level, 'ADC'],
                'trial-distance': [data.d, 'cm'],
            };

            for (const [id, [value, unit]] of Object.entries(readings)) {
                if (value !== null && value !== undefined) {
                    document.getElementById(id).replaceChildren(
                        document.createTextNode(value),
                        Object.assign(document.createElement('small'), { textContent: unit }),
                    );
                }
            }

            const status = document.getElementById('trial-status');
            status.classList.toggle('online', Boolean(data.is_online));
            status.textContent = data.is_online ? '● PERANGKAT ONLINE' : '● PERANGKAT OFFLINE';
            document.getElementById('trial-updated').textContent = `Pembaruan terakhir: ${data.last_seen ?? 'Belum ada data sensor'}`;
        } catch (error) {
            document.getElementById('trial-status').textContent = '● DATA TIDAK TERSEDIA';
        }
    }

    refreshTrialReadings();
    window.setInterval(refreshTrialReadings, 5000);
</script>
</body>
</html>
