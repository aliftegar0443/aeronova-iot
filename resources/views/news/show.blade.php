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
    <title>{{ $newsEvent->title }} | AeroNova</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-width:320px;background:radial-gradient(ellipse at 75% -15%,rgba(45,212,191,.12),transparent 40%),#0b1120;color:#f8fafc;font-family:Poppins,ui-sans-serif,system-ui,sans-serif}a{color:inherit;text-decoration:none}.shell{width:min(900px,calc(100% - 36px));margin:auto}
        header{display:flex;align-items:center;justify-content:space-between;padding:24px 0;border-bottom:1px solid rgba(148,163,184,.12)}.brand{display:flex;align-items:center;gap:11px}.brand-mark{display:grid;width:42px;height:42px;place-items:center;border:1px solid rgba(45,212,191,.25);border-radius:13px;background:rgba(45,212,191,.08)}.brand-mark svg{width:32px;height:32px}.brand strong{display:block;font-size:14px}.brand small{display:block;margin-top:3px;color:#94a3b8;font-size:9px;letter-spacing:.13em;text-transform:uppercase}.back-link{color:#83e5d8;font-size:10px;font-weight:600}
        article{padding:48px 0 72px}.meta{display:flex;align-items:center;gap:12px;color:#94a3b8;font-size:10px}.badge{padding:5px 10px;border:1px solid rgba(45,212,191,.22);border-radius:99px;background:rgba(45,212,191,.08);color:#89eee1;font-weight:700}.meta time{font-size:10px}h1{margin:18px 0 10px;font-size:clamp(2rem,5vw,3.3rem);line-height:1.16;letter-spacing:-.05em}.author{color:#9aaabc;font-size:11px}.cover{display:block;width:100%;max-height:490px;margin:30px 0;border:1px solid rgba(148,163,184,.14);border-radius:18px;object-fit:cover}.content{color:#c6d1de;font-size:13px;line-height:1.9;overflow-wrap:anywhere}.content p{margin:0 0 1.15em}.content h1,.content h2,.content h3{margin:1.25em 0 .55em;color:#f8fafc;line-height:1.3}.content h1{font-size:1.8rem}.content h2{font-size:1.5rem}.content h3{font-size:1.2rem}.content ul,.content ol{margin:.5em 0 1.1em;padding-left:1.7em}.content li{padding-left:.2em}.content blockquote{margin:1.2em 0;padding:.3em 0 .3em 1em;border-left:3px solid #2dd4bf;color:#aab8c8}.content a{color:#5eead4;text-decoration:underline;text-underline-offset:3px}.content .ql-align-center{text-align:center}.content .ql-align-right{text-align:right}.content .ql-align-justify{text-align:justify}.empty-cover{display:grid;height:240px;place-items:center;margin:30px 0;border:1px solid rgba(148,163,184,.13);border-radius:18px;background:radial-gradient(circle,rgba(45,212,191,.14),transparent 60%),#111827}.empty-cover svg{width:84px;height:84px}
    </style>
</head>
<body>
<header class="shell">
    <a class="brand" href="{{ route('welcome') }}">
        <span class="brand-mark"><x-aeronova-logo aria-hidden="true" /></span>
        <span><strong>AeroNova</strong><small>IoT Air Intelligence</small></span>
    </a>
    <a class="back-link" href="{{ route('welcome') }}">← Kembali ke beranda</a>
</header>
<main class="shell">
    <article>
        <div class="meta">
            <span class="badge">{{ $newsEvent->category }}</span>
            <time datetime="{{ ($newsEvent->event_date ?? $newsEvent->created_at)->format('Y-m-d') }}">
                {{ ($newsEvent->event_date ?? $newsEvent->created_at)->format('d M Y') }}
            </time>
        </div>
        <h1>{{ $newsEvent->title }}</h1>
        <p class="author">Dipublikasikan oleh {{ $newsEvent->author->name }}</p>
        @if ($newsEvent->image_path)
            <img class="cover" src="{{ str_starts_with($newsEvent->image_path, 'uploads/') ? asset($newsEvent->image_path) : asset('storage/'.$newsEvent->image_path) }}" alt="{{ $newsEvent->title }}">
        @else
            <div class="empty-cover" aria-hidden="true"><x-aeronova-logo /></div>
        @endif
        <div class="content">{!! $newsEvent->content !!}</div>
    </article>
</main>
</body>
</html>
