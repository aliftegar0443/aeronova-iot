<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1120">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AeroNova IoT')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('aeronova-favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('aeronova-logo.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            color-scheme: dark;
            --page: #0b1120;
            --card: #111827;
            --border: #1f2937;
            --muted: #94a3b8;
            --soft: #64748b;
            --text: #f8fafc;
            --teal: #2dd4bf;
            --cyan: #38bdf8;
            --green: #34d399;
            --red: #fb7185;
            --amber: #fbbf24;
        }

        * {
            box-sizing: border-box;
        }

        body {
            display: flex;
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            background:
                radial-gradient(ellipse at 75% -15%, rgba(45, 212, 191, 0.1), transparent 38%),
                radial-gradient(ellipse at 100% 70%, rgba(56, 189, 248, 0.06), transparent 35%),
                var(--page);
            color: var(--text);
            font-family: 'Poppins', sans-serif;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        button {
            font: inherit;
        }

        .sidebar {
            position: sticky;
            z-index: 30;
            top: 0;
            display: flex;
            width: 272px;
            height: 100vh;
            flex: 0 0 272px;
            flex-direction: column;
            overflow: hidden;
            padding: 28px 18px 20px;
            border-right: 1px solid rgba(148, 163, 184, 0.12);
            background: rgba(11, 17, 32, 0.88);
            backdrop-filter: blur(22px);
        }

        .sidebar-navigation {
            min-height: 0;
            flex: 1 1 auto;
            overflow-y: auto;
            padding-right: 4px;
            scrollbar-color: #334155 rgba(11, 17, 32, 0.45);
            scrollbar-width: thin;
        }

        .sidebar-navigation::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar-navigation::-webkit-scrollbar-track {
            border-radius: 999px;
            background: rgba(11, 17, 32, 0.45);
        }

        .sidebar-navigation::-webkit-scrollbar-thumb {
            border: 1px solid rgba(11, 17, 32, 0.45);
            border-radius: 999px;
            background: #334155;
        }

        .sidebar-navigation::-webkit-scrollbar-thumb:hover {
            background: #475569;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0 10px;
        }

        .brand-mark {
            display: grid;
            width: 44px;
            height: 44px;
            place-items: center;
            border: 1px solid rgba(45, 212, 191, 0.28);
            border-radius: 14px;
            background: linear-gradient(145deg, rgba(45, 212, 191, 0.18), rgba(56, 189, 248, 0.08));
            color: var(--teal);
            box-shadow: 0 0 28px rgba(45, 212, 191, 0.08);
        }

        .brand-mark svg {
            width: 32px;
            height: 32px;
        }

        .brand-name {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.02em;
        }

        .brand-caption {
            margin: 2px 0 0;
            color: var(--soft);
            font-size: 10px;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .server-status {
            display: flex;
            align-items: center;
            gap: 9px;
            margin: 30px 5px 26px;
            padding: 11px 13px;
            border: 1px solid rgba(52, 211, 153, 0.12);
            border-radius: 12px;
            background: rgba(52, 211, 153, 0.045);
            color: #a7f3d0;
            font-size: 11px;
            font-weight: 500;
        }

        .online-dot {
            position: relative;
            width: 8px;
            height: 8px;
            flex: 0 0 8px;
            border-radius: 50%;
            background: var(--green);
            box-shadow: 0 0 12px rgba(52, 211, 153, 0.8);
        }

        .online-dot::after {
            position: absolute;
            inset: -4px;
            border: 1px solid rgba(52, 211, 153, 0.55);
            border-radius: 50%;
            animation: pulse 1.8s ease-out infinite;
            content: '';
        }

        .online-dot.offline {
            background: var(--red);
            box-shadow: 0 0 12px rgba(251, 113, 133, 0.65);
        }

        .online-dot.offline::after {
            display: none;
        }

        @keyframes pulse {
            0% { transform: scale(0.7); opacity: 0.9; }
            100% { transform: scale(1.8); opacity: 0; }
        }

        .nav-label {
            margin: 0 12px 10px;
            color: #526078;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .nav-list {
            display: grid;
            gap: 6px;
        }

        .nav-link {
            display: flex;
            min-height: 48px;
            align-items: center;
            gap: 13px;
            padding: 0 13px;
            border: 1px solid transparent;
            border-radius: 12px;
            color: #94a3b8;
            font-size: 12px;
            font-weight: 500;
            transition: color 0.2s ease, background 0.2s ease, border-color 0.2s ease;
        }

        .nav-link svg {
            width: 18px;
            height: 18px;
            flex: 0 0 18px;
        }

        .nav-link:hover {
            border-color: rgba(148, 163, 184, 0.08);
            background: rgba(255, 255, 255, 0.035);
            color: var(--text);
        }

        .nav-link.active {
            border-color: rgba(45, 212, 191, 0.17);
            background: linear-gradient(100deg, rgba(45, 212, 191, 0.14), rgba(45, 212, 191, 0.035));
            color: #99f6e4;
            box-shadow: inset 3px 0 0 var(--teal);
        }

        .sidebar-bottom {
            display: grid;
            flex: 0 0 auto;
            gap: 13px;
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .user-card {
            padding: 13px;
            border: 1px solid rgba(148, 163, 184, 0.1);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.025);
        }

        .user-caption {
            margin: 0 0 4px;
            color: var(--soft);
            font-size: 9px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .user-name {
            display: block;
            overflow: hidden;
            margin: 0;
            color: var(--text);
            font-size: 12px;
            font-weight: 600;
            text-overflow: ellipsis;
            white-space: nowrap;
            transition: color 0.2s ease;
        }

        .user-name:hover {
            color: var(--teal);
        }

        .logout-button {
            display: flex;
            width: 100%;
            min-height: 44px;
            align-items: center;
            gap: 11px;
            padding: 0 13px;
            border: 1px solid rgba(251, 113, 133, 0.17);
            border-radius: 11px;
            background: rgba(251, 113, 133, 0.045);
            color: #fda4af;
            cursor: pointer;
            font-size: 12px;
            text-align: left;
            transition: background 0.2s ease, border-color 0.2s ease;
        }

        .logout-button:hover {
            border-color: rgba(251, 113, 133, 0.4);
            background: rgba(251, 113, 133, 0.1);
        }

        .logout-button svg {
            width: 17px;
            height: 17px;
        }

        .app-shell {
            min-height: 100vh;
            min-width: 0;
            flex: 1 1 auto;
        }

        .main-panel {
            width: min(100%, 1580px);
            margin: 0 auto;
            padding: 28px clamp(22px, 4vw, 58px) 40px;
        }

        .topbar {
            display: flex;
            min-height: 44px;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin-bottom: 34px;
        }

        .mobile-menu-button {
            display: none;
            width: 42px;
            height: 42px;
            place-items: center;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: rgba(17, 24, 39, 0.8);
            color: var(--text);
            cursor: pointer;
        }

        .mobile-menu-button svg {
            width: 19px;
            height: 19px;
        }

        .topbar-meta {
            display: flex;
            align-items: center;
            gap: 16px;
            margin-left: auto;
            color: var(--muted);
            font-size: 11px;
        }

        .topbar-clock {
            color: #cbd5e1;
            font-variant-numeric: tabular-nums;
            font-weight: 600;
        }

        .page-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 25px;
        }

        .eyebrow {
            margin: 0 0 8px;
            color: var(--teal);
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 0.18em;
            text-transform: uppercase;
        }

        .page-title {
            margin: 0;
            font-size: clamp(24px, 3vw, 34px);
            font-weight: 600;
            letter-spacing: -0.04em;
            line-height: 1.2;
        }

        .page-subtitle {
            max-width: 650px;
            margin: 9px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.8;
        }

        .live-note {
            flex: 0 0 auto;
            color: var(--soft);
            font-size: 10px;
        }

        .glass-panel {
            border: 1px solid rgba(148, 163, 184, 0.12);
            border-radius: 20px;
            background: linear-gradient(145deg, rgba(17, 24, 39, 0.88), rgba(17, 24, 39, 0.63));
            box-shadow: 0 18px 50px rgba(0, 0, 0, 0.16);
            backdrop-filter: blur(16px);
        }

        .hero-banner {
            position: relative;
            display: flex;
            min-height: 270px;
            align-items: center;
            justify-content: space-between;
            gap: 32px;
            overflow: hidden;
            padding: clamp(28px, 5vw, 54px);
            border: 1px solid rgba(45, 212, 191, 0.17);
            border-radius: 24px;
            background:
                radial-gradient(circle at 85% 20%, rgba(56, 189, 248, 0.16), transparent 28%),
                radial-gradient(circle at 75% 100%, rgba(45, 212, 191, 0.13), transparent 35%),
                linear-gradient(115deg, rgba(17, 24, 39, 0.98), rgba(15, 32, 45, 0.9));
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.035);
        }

        .hero-banner::after {
            position: absolute;
            top: -90px;
            right: 12%;
            width: 260px;
            height: 260px;
            border: 1px solid rgba(45, 212, 191, 0.11);
            border-radius: 50%;
            box-shadow: 0 0 0 35px rgba(45, 212, 191, 0.025), 0 0 0 72px rgba(56, 189, 248, 0.02);
            content: '';
            pointer-events: none;
        }

        .hero-copy,
        .hero-status-stack {
            position: relative;
            z-index: 1;
        }

        .hero-status-stack {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 12px;
        }

        .hero-copy {
            max-width: 650px;
        }

        .hero-copy .eyebrow {
            display: flex;
            align-items: center;
            gap: 9px;
        }

        .hero-title {
            margin: 0;
            font-size: clamp(28px, 4vw, 43px);
            font-weight: 600;
            letter-spacing: -0.05em;
            line-height: 1.22;
        }

        .hero-title span {
            color: var(--teal);
        }

        .hero-copy p:last-child {
            max-width: 510px;
            margin: 13px 0 0;
            color: #a6b3c5;
            font-size: 12px;
            line-height: 1.8;
        }

        .hero-clock-card {
            min-width: 195px;
            padding: 21px 23px;
            border: 1px solid rgba(148, 163, 184, 0.15);
            border-radius: 17px;
            background: rgba(8, 15, 28, 0.5);
            text-align: center;
            backdrop-filter: blur(14px);
        }

        .hero-clock-label {
            margin: 0 0 8px;
            color: var(--muted);
            font-size: 9px;
            letter-spacing: 0.16em;
            text-transform: uppercase;
        }

        .hero-clock {
            color: #e2e8f0;
            font-size: 28px;
            font-weight: 600;
            font-variant-numeric: tabular-nums;
            letter-spacing: 0.04em;
        }

        .device-connection-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            border: 1px solid transparent;
            font-size: 8px;
            font-weight: 600;
            letter-spacing: 0.04em;
        }

        .device-connection-badge.is-online {
            border-color: #2dd4bf;
            background: rgba(45, 212, 191, 0.1);
            color: #a7f3d0;
        }

        .device-connection-badge.is-offline {
            border-color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
            color: #fecaca;
        }

        .device-connection-dot {
            position: relative;
            width: 7px;
            height: 7px;
            flex: 0 0 7px;
            border-radius: 50%;
            background: #ef4444;
        }

        .device-connection-badge.is-online .device-connection-dot {
            background: #2dd4bf;
            box-shadow: 0 0 9px rgba(45, 212, 191, 0.75);
        }

        .device-connection-badge.is-online .device-connection-dot::after {
            position: absolute;
            inset: -3px;
            border: 1px solid rgba(45, 212, 191, 0.7);
            border-radius: 50%;
            animation: device-status-pulse 1.5s ease-out infinite;
            content: '';
        }

        .hero-device-status {
            justify-content: center;
            width: fit-content;
            max-width: 100%;
            margin: 0;
            padding: 9px 10px;
            border-radius: 999px;
            white-space: nowrap;
        }

        .device-status-card {
            position: relative;
            padding-right: 112px;
        }

        .device-status-badge {
            position: absolute;
            top: 16px;
            right: 16px;
            padding: 6px 8px;
            border-radius: 999px;
            white-space: nowrap;
        }

        @keyframes device-status-pulse {
            0% { transform: scale(0.65); opacity: 0.95; }
            100% { transform: scale(1.7); opacity: 0; }
        }

        .health-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-top: 20px;
        }

        .health-card {
            display: flex;
            min-height: 124px;
            align-items: center;
            gap: 17px;
            padding: 22px;
        }

        .health-icon {
            display: grid;
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            place-items: center;
            border-radius: 15px;
            background: rgba(45, 212, 191, 0.1);
            color: var(--teal);
        }

        .health-icon.cyan {
            background: rgba(56, 189, 248, 0.1);
            color: var(--cyan);
        }

        .health-icon svg {
            width: 23px;
            height: 23px;
        }

        .health-card h2 {
            margin: 0 0 5px;
            color: var(--muted);
            font-size: 10px;
            font-weight: 500;
        }

        .health-value {
            margin: 0;
            font-size: 17px;
            font-weight: 600;
        }

        .health-detail {
            margin: 4px 0 0;
            color: var(--soft);
            font-size: 10px;
        }

        .ml-classification-grid {
            grid-template-columns: minmax(0, 1fr);
        }

        .ml-classification-card > div {
            width: 100%;
            min-width: 0;
        }

        .ml-classification-badges {
            display: flex;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 9px;
        }

        .ml-classification-badge {
            display: inline-flex;
            align-items: center;
            padding: 5px 9px;
            border: 1px solid rgba(45, 212, 191, 0.24);
            border-radius: 999px;
            background: rgba(45, 212, 191, 0.08);
            color: #99f6e4;
            font-size: 9px;
            font-weight: 600;
        }

        .ml-classification-badge.confidence {
            border-color: rgba(56, 189, 248, 0.24);
            background: rgba(56, 189, 248, 0.08);
            color: #bae6fd;
        }

        .health-card.alert .health-icon {
            background: rgba(251, 113, 133, 0.12);
            color: var(--red);
        }

        .health-card.alert .health-value {
            color: var(--red);
        }

        .section-heading {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin: 35px 0 15px;
        }

        .section-heading h2 {
            margin: 0;
            font-size: 16px;
            font-weight: 600;
        }

        .section-heading p {
            margin: 5px 0 0;
            color: var(--soft);
            font-size: 10px;
        }

        .shortcut-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .shortcut-card {
            position: relative;
            display: flex;
            min-height: 190px;
            flex-direction: column;
            align-items: flex-start;
            overflow: hidden;
            padding: 23px;
            border: 1px solid rgba(148, 163, 184, 0.12);
            border-radius: 18px;
            background: linear-gradient(145deg, rgba(17, 24, 39, 0.9), rgba(17, 24, 39, 0.65));
            transition: transform 0.22s ease, border-color 0.22s ease, box-shadow 0.22s ease;
        }

        .shortcut-card:hover {
            transform: translateY(-4px);
            border-color: rgba(45, 212, 191, 0.36);
            box-shadow: 0 15px 40px rgba(45, 212, 191, 0.08);
        }

        .shortcut-icon {
            display: grid;
            width: 43px;
            height: 43px;
            place-items: center;
            margin-bottom: auto;
            border: 1px solid rgba(45, 212, 191, 0.15);
            border-radius: 14px;
            background: rgba(45, 212, 191, 0.09);
            color: var(--teal);
        }

        .shortcut-icon svg {
            width: 21px;
            height: 21px;
        }

        .shortcut-card h3 {
            margin: 20px 0 5px;
            font-size: 13px;
            font-weight: 600;
        }

        .shortcut-card p {
            margin: 0;
            color: var(--muted);
            font-size: 10px;
            line-height: 1.7;
        }

        .shortcut-arrow {
            position: absolute;
            right: 21px;
            bottom: 21px;
            color: var(--cyan);
            font-size: 18px;
        }

        .sensor-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 15px;
        }

        .sensor-card {
            min-height: 205px;
            padding: 22px;
            transition: border-color 0.2s ease, transform 0.2s ease;
        }

        .sensor-card:hover {
            transform: translateY(-2px);
            border-color: rgba(56, 189, 248, 0.25);
        }

        .sensor-card.alert {
            border-color: rgba(251, 113, 133, 0.4);
            box-shadow: 0 12px 36px rgba(251, 113, 133, 0.05);
        }

        .sensor-topline {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        .sensor-icon {
            display: grid;
            width: 40px;
            height: 40px;
            place-items: center;
            border-radius: 13px;
            background: rgba(56, 189, 248, 0.09);
            color: var(--cyan);
        }

        .sensor-icon.teal {
            background: rgba(45, 212, 191, 0.09);
            color: var(--teal);
        }

        .sensor-icon.amber {
            background: rgba(251, 191, 36, 0.09);
            color: var(--amber);
        }

        .sensor-icon svg {
            width: 20px;
            height: 20px;
        }

        .sensor-live {
            display: flex;
            align-items: center;
            gap: 6px;
            color: var(--soft);
            font-size: 9px;
        }

        .sensor-live.is-online {
            color: #2dd4bf;
        }

        .sensor-live.is-offline {
            color: #ef4444;
        }

        .sensor-live > span:first-child {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--green);
        }

        .sensor-live.is-online > span:first-child {
            background: #2dd4bf;
        }

        .sensor-live.is-offline > span:first-child {
            background: #ef4444;
        }

        .sensor-label {
            margin: 22px 0 4px;
            color: var(--muted);
            font-size: 10px;
        }

        .sensor-value {
            margin: 0;
            font-size: clamp(25px, 3vw, 34px);
            font-weight: 600;
            letter-spacing: -0.04em;
            line-height: 1.3;
        }

        .sensor-value small {
            color: #a5b4c7;
            font-size: 12px;
            font-weight: 500;
            letter-spacing: 0;
        }

        .sensor-status {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 12px;
            color: var(--green);
            font-size: 10px;
            font-weight: 500;
        }

        .sensor-status::before {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            content: '';
        }

        .sensor-status.warn {
            color: var(--amber);
        }

        .sensor-status.danger {
            color: var(--red);
        }

        .sensor-status.info {
            color: var(--cyan);
        }

        .data-note {
            min-height: 18px;
            margin: 14px 0 0;
            color: var(--soft);
            font-size: 10px;
        }

        .control-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(280px, 0.9fr);
            gap: 16px;
        }

        .fan-panel {
            display: grid;
            min-height: 360px;
            place-items: center;
            padding: 30px;
            text-align: center;
        }

        .fan-visual {
            display: grid;
            width: 168px;
            height: 168px;
            place-items: center;
            margin: 4px auto 18px;
            border: 1px solid rgba(56, 189, 248, 0.18);
            border-radius: 50%;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.13), rgba(45, 212, 191, 0.035) 62%, transparent 64%);
            box-shadow: 0 0 0 14px rgba(56, 189, 248, 0.025), 0 0 55px rgba(56, 189, 248, 0.06);
        }

        .fan-visual svg {
            width: 88px;
            height: 88px;
            color: var(--cyan);
            transition: color 0.3s ease;
        }

        .fan-visual.is-on svg {
            animation: fan-spin 1.2s linear infinite;
            color: var(--teal);
        }

        @keyframes fan-spin {
            to { transform: rotate(360deg); }
        }

        .fan-state-label {
            margin: 0;
            color: var(--muted);
            font-size: 10px;
        }

        .fan-state {
            margin: 5px 0 0;
            font-size: 23px;
            font-weight: 600;
        }

        .relay-button {
            min-width: 235px;
            min-height: 48px;
            margin-top: 21px;
            padding: 0 22px;
            border: 1px solid rgba(45, 212, 191, 0.3);
            border-radius: 13px;
            background: linear-gradient(100deg, rgba(45, 212, 191, 0.95), rgba(56, 189, 248, 0.88));
            color: #07131d;
            cursor: pointer;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.04em;
            box-shadow: 0 10px 28px rgba(45, 212, 191, 0.12);
            transition: transform 0.2s ease, filter 0.2s ease;
        }

        .relay-button:hover:not(:disabled) {
            transform: translateY(-2px);
            filter: brightness(1.08);
        }

        .relay-button:disabled {
            cursor: wait;
            opacity: 0.65;
        }

        .mode-panel {
            display: flex;
            min-height: 360px;
            flex-direction: column;
            justify-content: space-between;
            padding: 27px;
        }

        .panel-kicker {
            margin: 0;
            color: var(--muted);
            font-size: 10px;
        }

        .mode-value {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 14px 0 0;
            font-size: 18px;
            font-weight: 600;
        }

        .mode-value::before {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--cyan);
            box-shadow: 0 0 12px rgba(56, 189, 248, 0.5);
            content: '';
        }

        .mode-description {
            margin: 8px 0 0;
            color: var(--soft);
            font-size: 10px;
            line-height: 1.7;
        }

        .mode-divider {
            height: 1px;
            margin: 24px 0;
            border: 0;
            background: rgba(148, 163, 184, 0.12);
        }

        .control-stat {
            display: flex;
            justify-content: space-between;
            gap: 16px;
            padding: 11px 0;
            border-bottom: 1px solid rgba(148, 163, 184, 0.08);
            color: var(--muted);
            font-size: 10px;
        }

        .control-stat strong {
            color: #e2e8f0;
            font-weight: 500;
        }

        .history-panel {
            margin-top: 17px;
            padding: 23px;
        }

        .history-panel h2 {
            margin: 0;
            font-size: 14px;
            font-weight: 600;
        }

        .history-panel > p {
            margin: 5px 0 16px;
            color: var(--soft);
            font-size: 10px;
        }

        .history-list {
            display: grid;
        }

        .history-row {
            display: grid;
            grid-template-columns: minmax(130px, 0.7fr) minmax(0, 1.4fr) minmax(100px, 0.6fr);
            align-items: center;
            gap: 12px;
            padding: 13px 0;
            border-top: 1px solid rgba(148, 163, 184, 0.09);
            color: var(--muted);
            font-size: 10px;
        }

        .history-state {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            color: #a7f3d0;
        }

        .history-state.off {
            color: #fda4af;
        }

        .history-state::before {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: currentColor;
            content: '';
        }

        .history-empty {
            padding: 22px 0 5px;
            color: var(--soft);
            font-size: 10px;
        }

        .analytics-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
        }

        .chart-panel {
            padding: 24px;
        }

        .chart-heading {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 20px;
        }

        .chart-heading h2 {
            margin: 0;
            font-size: 15px;
            font-weight: 600;
        }

        .chart-heading p {
            margin: 6px 0 0;
            color: var(--soft);
            font-size: 10px;
        }

        .chart-legend {
            display: flex;
            gap: 16px;
            color: var(--muted);
            font-size: 9px;
        }

        .chart-legend span {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .legend-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #f43f5e;
        }

        .legend-dot.cyan {
            background: var(--cyan);
        }

        .legend-dot.amber {
            background: #f59e0b;
        }

        .chart-container {
            position: relative;
            width: 100%;
            height: 390px;
        }

        .analytics-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
        }

        .analytic-stat {
            padding: 22px;
        }

        .analytic-stat span {
            color: var(--muted);
            font-size: 10px;
        }

        .analytic-stat strong {
            display: block;
            margin-top: 10px;
            font-size: 25px;
            font-weight: 600;
        }

        .analytic-stat strong small {
            color: var(--muted);
            font-size: 11px;
            font-weight: 500;
        }

        .footer-note {
            margin-top: 35px;
            color: #526078;
            font-size: 9px;
            text-align: center;
        }

        .sidebar-overlay {
            position: fixed;
            z-index: 20;
            inset: 0;
            display: none;
            background: rgba(2, 6, 23, 0.72);
            backdrop-filter: blur(3px);
        }

        @media (max-width: 1180px) {
            .sensor-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .shortcut-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 850px) {
            .sidebar {
                position: fixed;
                top: 0;
                left: 0;
                width: 260px;
                height: 100vh;
                flex-basis: 260px;
                transform: translateX(-101%);
                transition: transform 0.25s ease;
            }

            .app-shell {
                margin-left: 0;
            }

            .main-panel {
                padding: 19px 22px 34px;
            }

            .mobile-menu-button {
                display: grid;
            }

            body.sidebar-open .sidebar {
                transform: translateX(0);
            }

            body.sidebar-open .sidebar-overlay {
                display: block;
            }

            .control-grid {
                grid-template-columns: minmax(0, 1fr) minmax(250px, 0.85fr);
            }
        }

        @media (max-width: 640px) {
            .main-panel {
                padding: 14px 15px 28px;
            }

            .topbar {
                margin-bottom: 25px;
            }

            .topbar-meta {
                gap: 9px;
                font-size: 9px;
            }

            .topbar-meta > span:first-child {
                display: none;
            }

            .page-heading {
                align-items: flex-start;
                flex-direction: column;
                gap: 8px;
            }

            .hero-banner {
                min-height: auto;
                align-items: flex-start;
                flex-direction: column;
                gap: 23px;
                padding: 27px 23px;
            }

            .hero-status-stack {
                width: 100%;
                align-items: stretch;
            }

            .hero-clock-card {
                display: flex;
                width: 100%;
                min-width: 0;
                align-items: center;
                justify-content: space-between;
                padding: 13px 16px;
                text-align: left;
            }

            .hero-clock-label {
                margin: 0;
            }

            .hero-clock {
                font-size: 20px;
            }

            .hero-device-status {
                justify-content: center;
                width: 100%;
                white-space: nowrap;
            }

            .health-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 11px;
            }

            .health-card {
                min-height: 100px;
                padding: 17px;
            }

            .device-status-badge {
                top: 12px;
                right: 12px;
            }

            .shortcut-grid {
                grid-template-columns: minmax(0, 1fr);
            }

            .shortcut-card {
                min-height: 155px;
            }

            .sensor-grid {
                gap: 10px;
            }

            .sensor-card {
                min-height: 180px;
                padding: 16px;
            }

            .sensor-value {
                font-size: 26px;
            }

            .control-grid {
                grid-template-columns: minmax(0, 1fr);
            }

            .fan-panel {
                min-height: 320px;
            }

            .mode-panel {
                min-height: 270px;
            }

            .chart-panel {
                padding: 17px;
            }

            .chart-heading {
                flex-direction: column;
            }

            .chart-container {
                height: 290px;
            }

            .analytics-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .history-row {
                grid-template-columns: 1fr auto;
            }

            .history-row span:nth-child(2) {
                grid-column: 1 / -1;
                grid-row: 2;
            }
        }

        @media (max-width: 390px) {
            .sensor-grid,
            .analytics-stats {
                grid-template-columns: minmax(0, 1fr);
            }

            .sensor-card {
                min-height: 165px;
            }

            .chart-legend {
                gap: 10px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="sidebar-overlay" id="sidebar-overlay"></div>
    <aside class="sidebar" id="app-sidebar" aria-label="Navigasi utama">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark" aria-hidden="true">
                <x-aeronova-logo class="w-8 h-8" aria-hidden="true" />
            </span>
            <span>
                <span class="brand-name">AeroNova IoT</span>
                <span class="brand-caption">Air Intelligence</span>
            </span>
        </a>

        <div class="server-status">
            <span class="online-dot" id="server-indicator"></span>
            <span id="server-status-text">Server Online</span>
        </div>

        <div class="sidebar-navigation">
            <p class="nav-label">Workspace</p>
            <nav class="nav-list">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/></svg>
                    <span>Overview / Welcome</span>
                </a>
                <a class="nav-link {{ request()->routeIs('monitoring') ? 'active' : '' }}" href="{{ route('monitoring') }}" @if (request()->routeIs('monitoring')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l3-8 4 16 3-8h4"/></svg>
                    <span>Live Monitoring</span>
                </a>
                <a class="nav-link {{ request()->routeIs('control') ? 'active' : '' }}" href="{{ route('control') }}" @if (request()->routeIs('control')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-1.7 2.9-.2-.1a1.7 1.7 0 0 0-1.9.3l-.1.1h-3.4l-.1-.2a1.7 1.7 0 0 0-1.6-1l-.2.1-2.9-1.7.1-.2a1.7 1.7 0 0 0-.3-1.9l-.1-.1v-3.4l.2-.1a1.7 1.7 0 0 0 1-1.6l-.1-.2 1.7-2.9.2.1a1.7 1.7 0 0 0 1.9-.3l.1-.1h3.4l.1.2a1.7 1.7 0 0 0 1.6 1l.2-.1 2.9 1.7-.1.2a1.7 1.7 0 0 0 .3 1.9l.1.1z"/></svg>
                    <span>Kendali Perangkat</span>
                </a>
                <a class="nav-link {{ request()->routeIs('analytics') ? 'active' : '' }}" href="{{ route('analytics') }}" @if (request()->routeIs('analytics')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-5 5"/></svg>
                    <span>Grafik &amp; Analitik</span>
                </a>
                <a class="nav-link {{ request()->routeIs('schedule*') ? 'active' : '' }}" href="{{ route('schedule') }}" @if (request()->routeIs('schedule*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2M8 2v3M16 2v3"/></svg>
                    <span>Penjadwalan</span>
                </a>
                <a class="nav-link {{ request()->routeIs('profile') ? 'active' : '' }}" href="{{ route('profile') }}" @if (request()->routeIs('profile')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 20c.7-3.5 3.1-5.3 7-5.3s6.3 1.8 7 5.3"/></svg>
                    <span>Profil Akun</span>
                </a>
                <a class="nav-link {{ request()->routeIs('ai-assistant*') ? 'active' : '' }}" href="{{ route('ai-assistant') }}" @if (request()->routeIs('ai-assistant*')) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="7" width="16" height="13" rx="4"/><path d="M12 3v4M9 13h.01M15 13h.01M9 17h6M2 12h2M20 12h2"/></svg>
                    <span>AeroNova AI</span>
                </a>
            </nav>

            @if (auth()->user()->isAdmin())
                <p class="nav-label" style="margin-top: 24px;">ADMIN PANEL</p>
                <nav class="nav-list" aria-label="Admin panel">
                    <a class="nav-link {{ request()->routeIs('admin.news.*') ? 'active' : '' }}" href="{{ route('admin.news.index') }}" @if (request()->routeIs('admin.news.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5h16v14H4z"/><path d="M8 9h8M8 13h8M8 17h4"/></svg>
                        <span>Kelola Berita &amp; Event</span>
                    </a>
                    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="8" r="3"/><path d="M3 20c.6-3.4 2.6-5 6-5s5.4 1.6 6 5M17 8h4M19 6v4"/></svg>
                        <span>Pantau Pengguna</span>
                    </a>
                </nav>
            @endif
        </div>

        <div class="sidebar-bottom">
            <div class="user-card">
                <p class="user-caption">Signed in as</p>
                <a class="user-name" href="{{ route('profile') }}">{{ auth()->user()->name }}</a>
            </div>
            <form method="POST" action="{{ route('logout') }}" data-clear-aeronova-chat>
                @csrf
                <button class="logout-button" type="submit">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/></svg>
                    <span>Logout</span>
                </button>
            </form>
        </div>
    </aside>

    <div class="app-shell">
        <div class="main-panel">
            <header class="topbar">
                <button class="mobile-menu-button" id="menu-toggle" type="button" aria-label="Buka navigasi" aria-controls="app-sidebar" aria-expanded="false">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="topbar-meta">
                    <span>Projek IoT Real-time System · Team ZERO</span>
                    <span class="topbar-clock" id="header-clock">--:--:--</span>
                </div>
            </header>

            <main id="main-content">
                @yield('content')
            </main>

            <footer class="footer-note">AeroNova IoT · Air Intelligence Platform</footer>
        </div>
    </div>

    <script>
        (() => {
            const MAX_POINTS = 7;
            const getElement = (id) => document.getElementById(id);
            const initialLogsElement = getElement('analytics-initial-logs');
            const initialLogs = initialLogsElement
                ? JSON.parse(initialLogsElement.textContent || '[]')
                : [];
            const hasSensorTargets = [
                'home-air-health',
                'monitor-gas-value',
                'control-fan-status',
                'analytics-temperature-chart',
                'analytics-humidity-chart',
                'analytics-gas-chart',
            ].some((id) => getElement(id) !== null);
            const temperatureChartElement = getElement('analytics-temperature-chart');
            const humidityChartElement = getElement('analytics-humidity-chart');
            const gasChartElement = getElement('analytics-gas-chart');
            let temperatureChart = null;
            let humidityChart = null;
            let gasChart = null;
            let gasProjectionDataset = null;
            let gasProjectionPointCount = 0;
            let latestGasForecast = null;
            let fanIsOn = false;
            let isLoadingAirClassification = false;
            let lastMlClassificationLogId = null;
            let isLoadingMlForecast = false;
            let sessionTemperatureMin = null;
            let sessionTemperatureMax = null;
            let sessionHumidityMin = null;
            let sessionHumidityMax = null;
            let sessionGasMin = null;
            let sessionGasMax = null;
            const sampleTimeFormatter = new Intl.DateTimeFormat('en-GB', {
                timeZone: 'Asia/Jakarta',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false,
            });
            const formatSampleTime = (timestamp) => {
                const date = timestamp instanceof Date ? timestamp : new Date(timestamp);

                return Number.isNaN(date.getTime())
                    ? '--:--:--'
                    : sampleTimeFormatter.format(date);
            };
            const trimChartToWindow = (chart) => {
                while (chart.data.labels.length > MAX_POINTS) {
                    chart.data.labels.shift();
                    chart.data.datasets.forEach((dataset) => {
                        dataset.data.shift();
                        dataset.durations?.shift();
                    });
                }
            };

            const createAnalyticsChart = (element, label, color, backgroundColor, unit, axisOptions = {}, valuePrecision = 1) => {
                if (!element || !window.Chart) {
                    return null;
                }

                return new window.Chart(element, {
                    type: 'line',
                    data: {
                        labels: [],
                        datasets: [
                            {
                                label,
                                data: [],
                                borderColor: color,
                                backgroundColor,
                                pointRadius: 2,
                                pointHoverRadius: 5,
                                tension: 0.38,
                                fill: true,
                            },
                        ],
                    },
                    options: {
                        maintainAspectRatio: false,
                        animation: false,
                        interaction: { intersect: false, mode: 'index' },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: '#111827',
                                borderColor: '#1f2937',
                                borderWidth: 1,
                                titleColor: '#e2e8f0',
                                bodyColor: '#cbd5e1',
                                padding: 12,
                                callbacks: {
                                    label: (context) => {
                                        const duration = Number(context.dataset.durations?.[context.dataIndex]);
                                        const durationLabel = Number.isFinite(duration) && duration > 0
                                            ? ` · durasi ${duration} dtk`
                                            : '';

                                        return `${context.dataset.label}: ${Number(context.parsed.y).toFixed(valuePrecision)} ${unit}${durationLabel}`;
                                    },
                                },
                            },
                        },
                        scales: {
                            x: {
                                ticks: { color: '#64748b', maxTicksLimit: 7, maxRotation: 0, autoSkip: true },
                                grid: { color: 'rgba(148, 163, 184, 0.07)' },
                            },
                            y: {
                                beginAtZero: false,
                                grace: '10%',
                                ticks: {
                                    color,
                                    callback: (value) => `${Number(value).toFixed(valuePrecision)} ${unit}`,
                                },
                                grid: { color: 'rgba(148, 163, 184, 0.08)' },
                                ...axisOptions,
                            },
                        },
                    },
                });
            };

            temperatureChart = createAnalyticsChart(
                temperatureChartElement,
                'Suhu (°C)',
                '#f43f5e',
                'rgba(244, 63, 94, 0.1)',
                '°C',
            );
            humidityChart = createAnalyticsChart(
                humidityChartElement,
                'Kelembaban (%)',
                '#38bdf8',
                'rgba(56, 189, 248, 0.09)',
                '%',
                { min: 0, max: 100, grace: 0 },
            );
            gasChart = createAnalyticsChart(
                gasChartElement,
                'Polusi udara',
                '#f59e0b',
                (context) => {
                    const { chart, chartArea } = context;
                    if (!chartArea) {
                        return 'rgba(245, 158, 11, 0.12)';
                    }

                    const gradient = chart.ctx.createLinearGradient(0, chartArea.bottom, 0, chartArea.top);
                    gradient.addColorStop(0, 'rgba(245, 158, 11, 0.02)');
                    gradient.addColorStop(1, 'rgba(245, 158, 11, 0.32)');

                    return gradient;
                },
                'ppm',
                {},
                0,
            );

            const formatNumber = (value) => {
                const number = Number(value);
                return Number.isFinite(number)
                    ? new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(number)
                    : '--';
            };

            const setText = (id, value) => {
                const element = getElement(id);
                if (element) {
                    element.textContent = value;
                }
            };

            const loadAirClassification = async (sensorLogId) => {
                if (
                    !getElement('ml-classification-category')
                    || isLoadingAirClassification
                    || sensorLogId === lastMlClassificationLogId
                ) {
                    return;
                }

                isLoadingAirClassification = true;

                try {
                    const response = await fetch(@json(route('ml.classification')), {
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error(`ML classification API returned ${response.status}`);
                    }

                    const classification = await response.json();
                    const sourceNote = classification.source === 'fallback'
                        ? ' · Analisis rule-based cadangan'
                        : '';

                    setText('ml-classification-category', classification.status_kategori);
                    setText(
                        'ml-classification-score',
                        `Skor kesehatan: ${formatNumber(classification.skor_kesehatan)}/100`,
                    );
                    setText(
                        'ml-classification-confidence',
                        `Keyakinan model: ${Math.round(Number(classification.confidence) * 100)}%`,
                    );
                    setText('ml-classification-reason', `${classification.alasan_singkat}${sourceNote}`);
                    lastMlClassificationLogId = sensorLogId;
                } catch (error) {
                    setText('ml-classification-category', 'Analisis sementara tidak tersedia');
                    setText('ml-classification-score', 'Skor kesehatan: --/100');
                    setText('ml-classification-confidence', 'Keyakinan model: --%');
                    setText('ml-classification-reason', 'Klasifikasi akan dicoba kembali pada pembacaan berikutnya.');
                    console.error('Pembaruan klasifikasi kualitas udara gagal.', error);
                } finally {
                    isLoadingAirClassification = false;
                }
            };

            const clearGasProjection = () => {
                if (!gasChart || gasProjectionPointCount === 0) {
                    return;
                }

                gasChart.data.labels.splice(-gasProjectionPointCount);
                gasChart.data.datasets.forEach((dataset) => {
                    dataset.data.splice(-gasProjectionPointCount);
                });
                gasProjectionPointCount = 0;
            };

            const updateGasProjection = (forecast) => {
                if (!gasChart) {
                    return;
                }

                latestGasForecast = forecast;
                clearGasProjection();
                if (!gasProjectionDataset) {
                    gasProjectionDataset = {
                        label: 'Proyeksi AI',
                        data: [],
                        borderColor: '#38bdf8',
                        backgroundColor: 'transparent',
                        borderDash: [7, 5],
                        borderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        pointBackgroundColor: '#38bdf8',
                        tension: 0,
                        fill: false,
                    };
                    gasChart.data.datasets.push(gasProjectionDataset);
                }

                const actualValues = gasChart.data.datasets[0].data;
                gasProjectionDataset.data = Array(gasChart.data.labels.length).fill(null);
                const lastActualValue = actualValues[actualValues.length - 1];
                if (Number.isFinite(lastActualValue)) {
                    gasProjectionDataset.data[gasProjectionDataset.data.length - 1] = lastActualValue;
                }

                gasChart.data.labels.push('+15 menit', '+30 menit');
                gasChart.data.datasets.forEach((dataset) => {
                    dataset.data.push(
                        dataset === gasProjectionDataset ? Number(forecast.prediksi_15_menit) : null,
                        dataset === gasProjectionDataset ? Number(forecast.prediksi_30_menit) : null,
                    );
                });
                gasProjectionPointCount = 2;
                trimChartToWindow(gasChart);
                gasChart.update('none');
            };

            const refreshMlForecast = async () => {
                if (!getElement('analytics-ml-forecast-trend') || isLoadingMlForecast) {
                    return;
                }

                isLoadingMlForecast = true;

                try {
                    const response = await fetch(@json(route('ml.forecast')), {
                        headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) {
                        throw new Error(`ML forecast API returned ${response.status}`);
                    }

                    const forecast = await response.json();
                    const sourceNote = forecast.source === 'fallback'
                        ? ' · Prediksi rule-based cadangan'
                        : '';

                    setText('analytics-ml-forecast-trend', `Tren ${forecast.tren}${sourceNote}`);
                    setText(
                        'analytics-ml-forecast-values',
                        `+15 menit: ${formatNumber(forecast.prediksi_15_menit)} ppm · +30 menit: ${formatNumber(forecast.prediksi_30_menit)} ppm`,
                    );
                    setText('analytics-ml-forecast-warning', forecast.rekomendasi_dini);
                    updateGasProjection(forecast);
                } catch (error) {
                    setText('analytics-ml-forecast-trend', 'Prediksi sementara tidak tersedia');
                    setText('analytics-ml-forecast-values', 'Menunggu data prediksi berikutnya.');
                    setText('analytics-ml-forecast-warning', 'Prediksi akan dicoba kembali secara otomatis.');
                    latestGasForecast = null;
                    clearGasProjection();
                    console.error('Pembaruan prediksi polusi gagal.', error);
                } finally {
                    isLoadingMlForecast = false;
                }
            };

            const setStatus = (id, text, tone) => {
                const element = getElement(id);
                if (element) {
                    element.textContent = text;
                    element.classList.remove('warn', 'danger', 'info');
                    if (tone) {
                        element.classList.add(tone);
                    }
                }
            };

            const updateSensorConnectionStatus = (isOnline, lastSeen = null) => {
                document.querySelectorAll('.sensor-connection-status').forEach((badge) => {
                    badge.classList.toggle('is-online', isOnline);
                    badge.classList.toggle('is-offline', !isOnline);

                    const label = badge.querySelector('.sensor-live-label');
                    if (label) {
                        label.textContent = isOnline ? 'LIVE' : 'OFFLINE';
                    }
                });

                const status = getElement('monitoring-data-status');
                if (!status) {
                    return;
                }

                if (isOnline) {
                    const time = new Date().toLocaleTimeString('id-ID', {
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                    }).replace(/\./g, ':');
                    status.textContent = `Data diperbarui ${time}`;
                    return;
                }

                status.textContent = lastSeen
                    ? `Data diperbarui ${lastSeen} (Data Terakhir)`
                    : 'Data sensor belum tersedia (Data Terakhir)';
            };

            const updateClock = () => {
                const now = new Date();
                const time = now.toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                }).replace(/\./g, ':');

                setText('header-clock', time);
                setText('hero-clock', time);

                const greeting = getElement('greeting-prefix');
                if (greeting) {
                    const hour = now.getHours();
                    const period = hour < 11 ? 'Pagi' : hour < 18 ? 'Siang' : 'Malam';
                    greeting.textContent = `Selamat ${period},`;
                }
            };

            const setServerStatus = (online) => {
                const indicator = getElement('server-indicator');
                const label = getElement('server-status-text');

                if (indicator) {
                    indicator.classList.toggle('offline', !online);
                }
                if (label) {
                    label.textContent = online ? 'Server Online' : 'Server Tidak Terjangkau';
                }
            };

            const updateFanDisplay = (isOn) => {
                fanIsOn = isOn;
                const fanIcon = getElement('control-fan-icon');
                const controlButton = getElement('relay-toggle');

                if (fanIcon) {
                    fanIcon.classList.toggle('is-on', isOn);
                }
                setText('home-fan-status', isOn ? 'Kipas Menyala' : 'Kipas Mati');
                setText('control-fan-status', isOn ? 'Menyala' : 'Mati');

                if (controlButton) {
                    controlButton.textContent = isOn ? 'MATIKAN KIPAS' : 'HIDUPKAN KIPAS';
                    controlButton.classList.toggle('turn-off', isOn);
                }
            };

            const renderHistory = (logs) => {
                const historyList = getElement('control-history');
                if (!historyList) {
                    return;
                }

                historyList.replaceChildren();
                const entries = Array.isArray(logs) ? logs.slice(0, 5) : [];

                if (entries.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'history-empty';
                    empty.textContent = 'Belum ada riwayat perubahan kipas.';
                    historyList.append(empty);
                    return;
                }

                entries.forEach((entry) => {
                    const row = document.createElement('div');
                    row.className = 'history-row';

                    const state = document.createElement('span');
                    state.className = `history-state${Number(entry.relay_status) === 1 ? '' : ' off'}`;
                    state.textContent = Number(entry.relay_status) === 1 ? 'Kipas Menyala' : 'Kipas Mati';

                    const details = document.createElement('span');
                    details.textContent = `Suhu ${formatNumber(entry.temperature)}°C · Kelembaban ${formatNumber(entry.humidity)}% · Udara ${formatNumber(entry.gas_level)}`;

                    const timestamp = document.createElement('time');
                    const date = new Date(entry.created_at);
                    timestamp.textContent = Number.isNaN(date.getTime())
                        ? '--:--:--'
                        : date.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });

                    row.append(state, details, timestamp);
                    historyList.append(row);
                });
            };

            const updateCharts = (temperature, humidity, gas, readings) => {
                if (readings.hasTemperature) {
                    sessionTemperatureMin = sessionTemperatureMin === null
                        ? temperature
                        : Math.min(sessionTemperatureMin, temperature);
                    sessionTemperatureMax = sessionTemperatureMax === null
                        ? temperature
                        : Math.max(sessionTemperatureMax, temperature);
                    setText('session-temp-min', formatNumber(sessionTemperatureMin));
                    setText('session-temp-max', formatNumber(sessionTemperatureMax));
                }
                if (readings.hasHumidity) {
                    sessionHumidityMin = sessionHumidityMin === null
                        ? humidity
                        : Math.min(sessionHumidityMin, humidity);
                    sessionHumidityMax = sessionHumidityMax === null
                        ? humidity
                        : Math.max(sessionHumidityMax, humidity);
                    setText('session-humidity-min', formatNumber(sessionHumidityMin));
                    setText('session-humidity-max', formatNumber(sessionHumidityMax));
                }
                if (readings.hasGas) {
                    sessionGasMin = sessionGasMin === null
                        ? gas
                        : Math.min(sessionGasMin, gas);
                    sessionGasMax = sessionGasMax === null
                        ? gas
                        : Math.max(sessionGasMax, gas);
                    setText('session-gas-min', formatNumber(sessionGasMin));
                    setText('session-gas-max', formatNumber(sessionGasMax));
                }

                const sampleTime = formatSampleTime(readings.timestamp ?? new Date());
                const duration = Number.isFinite(Number(readings.duration))
                    ? Math.max(0, Number(readings.duration))
                    : 0;

                [
                    [temperatureChart, readings.hasTemperature ? Number.parseFloat(temperature.toFixed(1)) : null],
                    [humidityChart, readings.hasHumidity ? Number.parseFloat(humidity.toFixed(0)) : null],
                    [gasChart, readings.hasGas ? Number.parseFloat(gas.toFixed(0)) : null],
                ].forEach(([chart, value]) => {
                    if (!chart || !Number.isFinite(value)) {
                        return;
                    }

                    if (chart === gasChart) {
                        clearGasProjection();
                    }

                    chart.data.labels.push(sampleTime);
                    chart.data.datasets.forEach((dataset, index) => {
                        dataset.data.push(index === 0 ? value : null);
                        dataset.durations ??= [];
                        dataset.durations.push(index === 0 ? duration : null);
                    });
                    trimChartToWindow(chart);

                    if (chart === gasChart && latestGasForecast) {
                        updateGasProjection(latestGasForecast);
                    } else {
                        chart.update('none');
                    }
                });
            };

            const initializeCharts = () => {
                if (!temperatureChart || !humidityChart || !gasChart || initialLogs.length === 0) {
                    return;
                }

                const samples = initialLogs.map((log) => {
                    const temperature = Number(log.temperature);
                    const humidity = Number(log.humidity);
                    const rawGas = log.gas_level ?? log.gas ?? log.mq2 ?? log.g;
                    const gas = Number(rawGas);
                    const intervalEnd = log.waktu_selesai ?? log.created_at;

                    if (log.temperature === null
                        || log.temperature === undefined
                        || log.humidity === null
                        || log.humidity === undefined
                        || !Number.isFinite(temperature)
                        || !Number.isFinite(humidity)
                        || !intervalEnd) {
                        return null;
                    }

                    return {
                        time: formatSampleTime(intervalEnd),
                        temperature: Number.parseFloat(temperature.toFixed(1)),
                        humidity: Number.parseFloat(humidity.toFixed(0)),
                        gas: rawGas !== null && rawGas !== undefined && Number.isFinite(gas)
                            ? Number.parseFloat(gas.toFixed(0))
                            : null,
                        duration: Math.max(0, Number(log.durasi_detik) || 0),
                    };
                }).filter((sample) => sample !== null).slice(-MAX_POINTS);

                if (samples.length === 0) {
                    return;
                }

                const labels = samples.map((sample) => sample.time);
                const temperatures = samples.map((sample) => sample.temperature);
                const humidities = samples.map((sample) => sample.humidity);
                const gasReadings = samples
                    .map((sample) => sample.gas)
                    .filter((value) => Number.isFinite(value));

                temperatureChart.data.labels = [...labels];
                temperatureChart.data.datasets[0].data = temperatures;
                temperatureChart.data.datasets[0].durations = samples.map((sample) => sample.duration);
                humidityChart.data.labels = [...labels];
                humidityChart.data.datasets[0].data = humidities;
                humidityChart.data.datasets[0].durations = samples.map((sample) => sample.duration);
                gasChart.data.labels = [...labels];
                gasChart.data.datasets[0].data = samples.map((sample) => sample.gas);
                gasChart.data.datasets[0].durations = samples.map((sample) => sample.duration);

                sessionTemperatureMin = Math.min(...temperatures);
                sessionTemperatureMax = Math.max(...temperatures);
                sessionHumidityMin = Math.min(...humidities);
                sessionHumidityMax = Math.max(...humidities);
                if (gasReadings.length > 0) {
                    sessionGasMin = Math.min(...gasReadings);
                    sessionGasMax = Math.max(...gasReadings);
                }

                setText('session-temp-min', formatNumber(sessionTemperatureMin));
                setText('session-temp-max', formatNumber(sessionTemperatureMax));
                setText('session-humidity-min', formatNumber(sessionHumidityMin));
                setText('session-humidity-max', formatNumber(sessionHumidityMax));
                if (sessionGasMin !== null && sessionGasMax !== null) {
                    setText('session-gas-min', formatNumber(sessionGasMin));
                    setText('session-gas-max', formatNumber(sessionGasMax));
                }

                temperatureChart.update('none');
                humidityChart.update('none');
                gasChart.update('none');
            };

            initializeCharts();

            const updateDashboard = (data) => {
                const rawGas = data.gas_level ?? data.g ?? data.gas ?? data.mq2;
                const gas = Number(rawGas);
                const temperature = Number(data.t);
                const humidity = Number(data.h);
                const distance = Number(data.d);
                const hasGas = rawGas !== null && rawGas !== undefined && Number.isFinite(gas);
                const hasTemperature = data.t !== null && data.t !== undefined && Number.isFinite(temperature);
                const hasHumidity = data.h !== null && data.h !== undefined && Number.isFinite(humidity);
                const hasDistance = data.d !== null && data.d !== undefined;
                const airAlert = hasGas && gas > 1500;

                if (hasGas) {
                    setText('home-gas-value', `${formatNumber(gas)} ppm`);
                    setText('monitor-gas-value', formatNumber(gas));
                }
                if (hasTemperature) {
                    setText('home-temperature-value', `${formatNumber(temperature)} °C`);
                    setText('monitor-temperature-value', formatNumber(temperature));
                }
                if (hasHumidity) {
                    setText('home-humidity-value', `${formatNumber(humidity)}%`);
                    setText('monitor-humidity-value', formatNumber(humidity));
                }
                if (hasDistance) {
                    setText('home-distance-value', `${formatNumber(distance)} cm`);
                    setText('monitor-distance-value', formatNumber(distance));
                }

                const healthCard = getElement('home-air-health');
                if (healthCard) {
                    healthCard.classList.toggle('alert', airAlert);
                }
                setText('home-air-status', hasGas ? (airAlert ? 'Waspada Asap' : 'Aman') : 'Menunggu data');
                setText('home-air-detail', hasGas ? `Polusi udara ${formatNumber(gas)} ppm` : 'Menunggu data sensor');
                setStatus(
                    'monitor-gas-status',
                    hasGas ? (airAlert ? 'Waspada Asap' : 'Aman') : 'Menunggu data',
                    hasGas && airAlert ? 'danger' : '',
                );

                if (hasTemperature) {
                    const temperatureStatus = temperature < 24
                        ? ['Dingin', 'info']
                        : temperature <= 30
                            ? ['Normal', '']
                            : ['Panas', 'danger'];
                    setStatus('monitor-temperature-status', temperatureStatus[0], temperatureStatus[1]);
                }

                if (hasHumidity) {
                    const humidityStatus = humidity < 40
                        ? ['Kering', 'warn']
                        : humidity <= 70
                            ? ['Normal', '']
                            : ['Lembap', 'info'];
                    setStatus('monitor-humidity-status', humidityStatus[0], humidityStatus[1]);
                }

                if (hasDistance) {
                    const distanceAlert = distance > 0 && distance <= 2;
                    setStatus('monitor-distance-status', distanceAlert ? 'Bahaya' : 'Aman', distanceAlert ? 'danger' : '');
                }

                updateFanDisplay(Number(data.r) === 1);
                updateHomeDeviceStatus(data);
                renderHistory(data.logs);
                const currentLogId = data.id ?? data.lv ?? data.latest?.id;
                if (
                    currentLogId !== null
                    && currentLogId !== undefined
                    && (hasTemperature || hasHumidity || hasGas)
                ) {
                    loadAirClassification(currentLogId);
                }
                if (data.is_online === true
                    && currentLogId !== null
                    && currentLogId !== undefined
                    && (hasTemperature || hasHumidity || hasGas)) {
                    updateCharts(temperature, humidity, gas, {
                        hasTemperature,
                        hasHumidity,
                        hasGas,
                        timestamp: data.waktu_selesai ?? data.latest?.waktu_selesai ?? data.last_seen_at,
                        duration: data.durasi_detik ?? data.latest?.durasi_detik,
                    });
                }

                updateSensorConnectionStatus(data.is_online === true, data.last_seen);

                const time = new Date().toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                }).replace(/\./g, ':');
                ['home-data-status', 'control-data-status', 'analytics-data-status']
                    .forEach((id) => setText(id, `Data diperbarui ${time}`));
            };

            const updateHomeDeviceStatus = (data) => {
                const isOnline = data.is_online === true;
                const deviceName = typeof data.device_name === 'string' && data.device_name.trim() !== ''
                    ? data.device_name.trim()
                    : 'Air Purifier AeroNova v1';

                ['hero-device-status', 'home-device-card-status'].forEach((id) => {
                    const badge = getElement(id);
                    if (badge) {
                        badge.classList.toggle('is-online', isOnline);
                        badge.classList.toggle('is-offline', !isOnline);
                    }
                });

                setText(
                    'hero-device-status-text',
                    isOnline ? `ALAT ONLINE (${deviceName})` : 'ALAT OFFLINE (Terputus)',
                );
                setText('home-device-card-status-text', isOnline ? 'ONLINE' : 'OFFLINE');
                setText(
                    'home-device-detail',
                    isOnline ? 'Status diperbarui langsung dari sensor.' : 'Menunggu koneksi ESP32-S3...',
                );
            };

            const loadSensorData = async () => {
                if (!hasSensorTargets) {
                    return;
                }

                try {
                    const sensorResponse = await fetch('/api/sensor/latest', {
                        headers: {
                            Accept: 'application/json',
                            'X-API-KEY': @json(auth()->user()->device_api_key),
                        },
                    });
                    if (!sensorResponse.ok) {
                        throw new Error('Dashboard API request failed.');
                    }

                    const sensorData = await sensorResponse.json();
                    updateDashboard(sensorData);
                    setServerStatus(true);
                } catch (error) {
                    setServerStatus(false);
                    updateHomeDeviceStatus({ is_online: false });
                    updateSensorConnectionStatus(false);
                    ['home-data-status', 'control-data-status', 'analytics-data-status']
                        .forEach((id) => setText(id, 'Gagal memuat data sensor. Coba lagi sebentar.'));
                }
            };

            updateClock();
            refreshMlForecast();
            window.setInterval(updateClock, 1000);
            window.setInterval(refreshMlForecast, 10000);
            if (hasSensorTargets) {
                loadSensorData();
                window.setInterval(loadSensorData, 2000);
            }

            const toggleButton = getElement('relay-toggle');
            if (toggleButton) {
                toggleButton.addEventListener('click', async () => {
                    const nextState = !fanIsOn;
                    const feedback = getElement('control-command-feedback');
                    toggleButton.disabled = true;
                    if (feedback) {
                        feedback.textContent = 'Mengirim perintah ke perangkat...';
                    }

                    try {
                        const response = await fetch('/api/relay/toggle', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                Accept: 'application/json',
                                'X-API-KEY': @json(auth()->user()->device_api_key),
                            },
                            body: JSON.stringify({ state: nextState }),
                        });
                        if (!response.ok) {
                            throw new Error(`Relay API returned ${response.status}`);
                        }

                        const result = await response.json();
                        if (!result.success) {
                            throw new Error('Relay API did not accept the command.');
                        }

                        updateFanDisplay(result.command === 'ON');
                        if (feedback) {
                            feedback.textContent = `Perintah ${result.command} berhasil dikirim.`;
                        }
                    } catch (error) {
                        if (feedback) {
                            feedback.textContent = 'Perintah gagal dikirim. Periksa koneksi server.';
                        }
                    } finally {
                        toggleButton.disabled = false;
                    }
                });
            }

            const menuToggle = getElement('menu-toggle');
            const sidebar = getElement('app-sidebar');
            const sidebarOverlay = getElement('sidebar-overlay');
            const closeSidebar = () => {
                document.body.classList.remove('sidebar-open');
                if (menuToggle) {
                    menuToggle.setAttribute('aria-expanded', 'false');
                }
            };

            if (menuToggle && sidebar && sidebarOverlay) {
                menuToggle.addEventListener('click', () => {
                    const isOpen = document.body.classList.toggle('sidebar-open');
                    menuToggle.setAttribute('aria-expanded', String(isOpen));
                });

                sidebarOverlay.addEventListener('click', closeSidebar);
                sidebar.querySelectorAll('.nav-link').forEach((link) => {
                    link.addEventListener('click', closeSidebar);
                });
            }
        })();
    </script>
    <script>
        (() => {
            document.querySelectorAll('[data-clear-aeronova-chat]').forEach((logoutForm) => {
                logoutForm.addEventListener('submit', () => {
                    try {
                        sessionStorage.removeItem('aeronova_chat_history');
                    } catch (error) {
                        console.warn('Riwayat chat AeroNova tidak dapat dihapus saat logout.', error);
                    }
                });
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>
