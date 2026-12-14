<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0b1120">
    <title>@yield('title', 'AeroNova Access')</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('aeronova-favicon.svg') }}">
    <link rel="stylesheet" href="{{ asset('aeronova-logo.css') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            color-scheme: dark;
            --page: #0b1120;
            --panel: rgba(17, 24, 39, 0.85);
            --border: rgba(45, 212, 191, 0.25);
            --text: #f8fafc;
            --muted: #94a3b8;
            --teal: #2dd4bf;
            --cyan: #38bdf8;
            --red: #ef4444;
            --green: #10b981;
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            overflow-x: hidden;
            background: var(--page);
            color: var(--text);
            font-family: 'Poppins', sans-serif;
        }

        body::before,
        body::after {
            position: fixed;
            z-index: -1;
            width: 52vw;
            height: 52vw;
            border-radius: 50%;
            content: '';
            filter: blur(80px);
            pointer-events: none;
            animation: ambient-pulse 9s ease-in-out infinite alternate;
        }

        body::before {
            top: -25vw;
            left: -18vw;
            background: radial-gradient(circle, rgba(45, 212, 191, 0.15), transparent 68%);
        }

        body::after {
            right: -25vw;
            bottom: -32vw;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.12), transparent 68%);
            animation-delay: -4s;
        }

        button,
        input {
            font: inherit;
        }

        .auth-shell {
            display: grid;
            min-height: 100vh;
            grid-template-columns: minmax(0, 55fr) minmax(360px, 45fr);
        }

        .visual-panel {
            position: relative;
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            padding: clamp(28px, 5vw, 72px);
            border-right: 1px solid rgba(148, 163, 184, 0.1);
            background:
                radial-gradient(ellipse at 48% 50%, rgba(13, 40, 54, 0.38), transparent 52%),
                linear-gradient(145deg, rgba(17, 24, 39, 0.2), rgba(11, 17, 32, 0.45));
        }

        .visual-panel::before {
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(148, 163, 184, 0.025) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, 0.025) 1px, transparent 1px);
            background-size: 46px 46px;
            content: '';
            mask-image: linear-gradient(to bottom, transparent, #000 20%, #000 80%, transparent);
            pointer-events: none;
        }

        .visual-panel > * {
            position: relative;
            z-index: 1;
        }

        .brand-lockup {
            display: flex;
            align-items: center;
            gap: 13px;
        }

        .brand-mark {
            display: grid;
            width: 46px;
            height: 46px;
            flex: 0 0 46px;
            place-items: center;
            border: 1px solid rgba(45, 212, 191, 0.33);
            border-radius: 15px;
            background: linear-gradient(145deg, rgba(45, 212, 191, 0.15), rgba(56, 189, 248, 0.07));
            box-shadow: 0 0 30px rgba(45, 212, 191, 0.1), inset 0 1px rgba(255, 255, 255, 0.06);
            color: var(--teal);
        }

        .brand-mark svg {
            width: 25px;
            height: 25px;
        }

        .brand-name {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: 0.025em;
        }

        .brand-caption {
            margin: 3px 0 0;
            color: #64748b;
            font-size: 9px;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .visual-content {
            width: min(100%, 700px);
            margin: 30px auto;
        }

        .visual-heading {
            max-width: 510px;
            margin: 0 auto;
            text-align: center;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            margin: 0 0 13px;
            color: var(--teal);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.2em;
            text-transform: uppercase;
        }

        .eyebrow-dot,
        .signal-dot {
            position: relative;
            width: 7px;
            height: 7px;
            flex: 0 0 7px;
            border-radius: 50%;
            background: var(--teal);
            box-shadow: 0 0 12px rgba(45, 212, 191, 0.8);
        }

        .eyebrow-dot::after {
            position: absolute;
            inset: -4px;
            border: 1px solid rgba(45, 212, 191, 0.5);
            border-radius: 50%;
            animation: ping 2s ease-out infinite;
            content: '';
        }

        .visual-heading h1 {
            margin: 0;
            font-size: clamp(28px, 3.2vw, 45px);
            font-weight: 500;
            letter-spacing: -0.055em;
            line-height: 1.18;
        }

        .visual-heading h1 span {
            color: var(--teal);
        }

        .visual-heading > p:last-child {
            max-width: 440px;
            margin: 12px auto 0;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.9;
        }

        .visual-stage {
            position: relative;
            display: grid;
            width: min(100%, 450px);
            aspect-ratio: 1;
            place-items: center;
            margin: 7px auto;
            isolation: isolate;
        }

        .stage-glow {
            position: absolute;
            z-index: -2;
            width: 52%;
            height: 52%;
            border-radius: 50%;
            background: rgba(45, 212, 191, 0.18);
            filter: blur(58px);
            animation: core-glow 4.5s ease-in-out infinite alternate;
        }

        .orbit {
            position: absolute;
            border: 1px solid rgba(56, 189, 248, 0.14);
            border-radius: 50%;
            box-shadow: inset 0 0 24px rgba(56, 189, 248, 0.025), 0 0 24px rgba(56, 189, 248, 0.025);
        }

        .orbit-outer {
            width: 96%;
            height: 96%;
            border-style: dashed;
            animation: orbit-spin 44s linear infinite;
        }

        .orbit-middle {
            width: 80%;
            height: 80%;
            border-color: rgba(45, 212, 191, 0.22);
            animation: orbit-spin 32s linear infinite reverse;
        }

        .orbit-inner {
            width: 63%;
            height: 63%;
            border-style: dotted;
            border-color: rgba(56, 189, 248, 0.26);
            animation: orbit-spin 24s linear infinite;
        }

        .orbit-node {
            position: absolute;
            top: 50%;
            left: -4px;
            width: 8px;
            height: 8px;
            border: 2px solid #0b1120;
            border-radius: 50%;
            background: var(--cyan);
            box-shadow: 0 0 14px var(--cyan);
        }

        .orbit-middle .orbit-node {
            top: auto;
            right: 12%;
            bottom: 8%;
            left: auto;
            background: var(--teal);
            box-shadow: 0 0 14px var(--teal);
        }

        .turbine-art {
            position: relative;
            z-index: 1;
            width: 57%;
            overflow: visible;
            filter: drop-shadow(0 0 24px rgba(45, 212, 191, 0.16));
        }

        .turbine-blades {
            transform-origin: 210px 210px;
            animation: turbine-spin 18s linear infinite;
        }

        .airflow {
            position: absolute;
            z-index: -1;
            width: 132%;
            overflow: visible;
            pointer-events: none;
        }

        .airflow path {
            fill: none;
            stroke: url(#airflow-gradient);
            stroke-dasharray: 14 16;
            stroke-linecap: round;
            stroke-width: 1.4;
            animation: airflow-run 3.5s linear infinite;
        }

        .airflow path:nth-child(2) { animation-delay: -1.2s; opacity: 0.62; }
        .airflow path:nth-child(3) { animation-delay: -2.2s; opacity: 0.38; }

        .telemetry {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 9px;
            margin: 2px auto 0;
        }

        .telemetry-badge {
            display: inline-flex;
            min-height: 32px;
            align-items: center;
            gap: 8px;
            padding: 0 11px;
            border: 1px solid rgba(148, 163, 184, 0.12);
            border-radius: 7px;
            background: rgba(15, 23, 42, 0.6);
            color: #a7b5c9;
            font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
            font-size: 8px;
            letter-spacing: 0.035em;
            animation: badge-breathe 3s ease-in-out infinite;
        }

        .telemetry-badge:nth-child(2) { animation-delay: 0.7s; }
        .telemetry-badge:nth-child(3) { animation-delay: 1.4s; }

        .signal-dot {
            width: 5px;
            height: 5px;
            flex-basis: 5px;
            animation: signal-blink 1.8s ease-in-out infinite;
        }

        .telemetry-badge:nth-child(2) .signal-dot {
            background: #fbbf24;
            box-shadow: 0 0 10px rgba(251, 191, 36, 0.65);
        }

        .telemetry-badge:nth-child(3) .signal-dot {
            background: var(--cyan);
            box-shadow: 0 0 10px rgba(56, 189, 248, 0.65);
        }

        .visual-footer {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 20px;
            color: #64748b;
            font-size: 9px;
        }

        .visual-footer p {
            max-width: 380px;
            margin: 0;
            line-height: 1.8;
        }

        .visual-footer strong {
            color: #cbd5e1;
            font-weight: 500;
        }

        .footer-code {
            color: #526078;
            font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
            letter-spacing: 0.1em;
            white-space: nowrap;
        }

        .form-panel {
            display: grid;
            min-height: 100vh;
            place-items: center;
            padding: clamp(24px, 5vw, 72px);
        }

        .login-card {
            width: min(100%, 460px);
            padding: clamp(27px, 4vw, 45px);
            border: 1px solid var(--border);
            border-radius: 23px;
            background: var(--panel);
            box-shadow:
                0 28px 90px rgba(0, 0, 0, 0.35),
                inset 0 1px rgba(255, 255, 255, 0.045),
                0 0 55px rgba(45, 212, 191, 0.035);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .secure-mark {
            display: grid;
            width: 50px;
            height: 50px;
            place-items: center;
            margin-bottom: 25px;
            border: 1px solid rgba(45, 212, 191, 0.23);
            border-radius: 16px;
            background: linear-gradient(145deg, rgba(45, 212, 191, 0.13), rgba(56, 189, 248, 0.06));
            color: var(--teal);
            box-shadow: 0 0 28px rgba(45, 212, 191, 0.08);
        }

        .secure-mark svg { width: 25px; height: 25px; }

        .auth-home-nav {
            margin-bottom: 22px;
        }

        .auth-home-link {
            display: inline-flex;
            min-height: 36px;
            align-items: center;
            padding: 0 12px;
            border: 1px solid rgba(148, 163, 184, 0.18);
            border-radius: 10px;
            background: rgba(15, 23, 42, 0.58);
            color: #cbd5e1;
            font-size: 10px;
            font-weight: 500;
            text-decoration: none;
            transition: border-color 0.2s ease, background 0.2s ease, color 0.2s ease;
        }

        .auth-home-link:hover {
            border-color: rgba(45, 212, 191, 0.4);
            background: rgba(45, 212, 191, 0.07);
            color: #99f6e4;
        }

        .auth-home-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
            color: #f8fafc;
            text-decoration: none;
        }

        .auth-home-brand .secure-mark {
            flex: 0 0 auto;
            margin: 0;
        }

        .auth-home-brand-name {
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.04em;
        }

        .form-kicker {
            margin: 0 0 8px;
            color: var(--teal);
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.2em;
            text-transform: uppercase;
        }

        .login-title {
            margin: 0;
            font-size: clamp(25px, 3vw, 34px);
            font-weight: 600;
            letter-spacing: -0.045em;
        }

        .login-subtitle {
            margin: 9px 0 25px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.8;
        }

        .error-message,
        .success-message,
        .local-reset-note {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin: 0 0 19px;
            padding: 11px 13px;
            border: 1px solid rgba(239, 68, 68, 0.26);
            border-radius: 11px;
            background: rgba(239, 68, 68, 0.08);
            color: var(--red);
            font-size: 10px;
            line-height: 1.7;
        }

        .success-message {
            border-color: rgba(16, 185, 129, 0.25);
            background: rgba(16, 185, 129, 0.09);
            color: var(--green);
        }

        .local-reset-note {
            border-color: rgba(56, 189, 248, 0.2);
            background: rgba(56, 189, 248, 0.07);
            color: #bae6fd;
        }

        .error-message svg,
        .success-message svg,
        .local-reset-note svg {
            width: 16px;
            height: 16px;
            flex: 0 0 16px;
            margin-top: 1px;
        }

        .error-list {
            margin: 0;
            padding-left: 16px;
        }

        .field-error {
            margin: 7px 0 0;
            color: var(--red);
            font-size: 10px;
            line-height: 1.6;
        }

        .field { margin-bottom: 17px; }

        .field-label {
            display: block;
            margin: 0 0 8px;
            color: #cbd5e1;
            font-size: 10px;
            font-weight: 500;
        }

        .input-shell {
            display: flex;
            min-height: 53px;
            align-items: center;
            gap: 11px;
            padding: 0 13px;
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 11px;
            background: rgba(8, 15, 28, 0.62);
            transition: border-color 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
        }

        .input-shell:focus-within {
            border-color: rgba(45, 212, 191, 0.76);
            background: rgba(8, 15, 28, 0.9);
            box-shadow: 0 0 0 3px rgba(45, 212, 191, 0.11), 0 0 24px rgba(45, 212, 191, 0.07);
        }

        .input-icon {
            width: 17px;
            height: 17px;
            flex: 0 0 17px;
            color: #718198;
        }

        .input-shell:focus-within .input-icon { color: var(--teal); }

        .input-shell input {
            width: 100%;
            min-width: 0;
            height: 50px;
            padding: 0;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--text);
            font-size: 11px;
        }

        .input-shell input::placeholder { color: #526078; }

        .password-toggle {
            display: grid;
            width: 33px;
            height: 34px;
            flex: 0 0 33px;
            place-items: center;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: #718198;
            cursor: pointer;
            transition: color 0.2s ease, background 0.2s ease;
        }

        .password-toggle:hover,
        .password-toggle:focus-visible {
            outline: 0;
            background: rgba(45, 212, 191, 0.09);
            color: var(--teal);
        }

        .password-toggle svg { width: 17px; height: 17px; }
        .eye-closed { display: none; }
        .password-toggle[aria-pressed="true"] .eye-open { display: none; }
        .password-toggle[aria-pressed="true"] .eye-closed { display: block; }

        .submit-button {
            position: relative;
            display: flex;
            width: 100%;
            min-height: 53px;
            align-items: center;
            justify-content: center;
            gap: 10px;
            overflow: hidden;
            margin-top: 25px;
            padding: 0 18px;
            border: 1px solid rgba(94, 234, 212, 0.55);
            border-radius: 11px;
            background: linear-gradient(105deg, #2dd4bf, #38bdf8);
            color: #07131d;
            cursor: pointer;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.1em;
            box-shadow: 0 10px 30px rgba(45, 212, 191, 0.17);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
        }

        .submit-button::before {
            position: absolute;
            top: -50%;
            left: -65%;
            width: 38%;
            height: 200%;
            transform: rotate(24deg);
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.48), transparent);
            content: '';
            transition: left 0.65s ease;
        }

        .submit-button:hover {
            transform: translateY(-2px);
            filter: brightness(1.06);
            box-shadow: 0 14px 36px rgba(45, 212, 191, 0.25);
        }

        .submit-button:hover::before { left: 135%; }

        .submit-button:focus-visible {
            outline: 2px solid #e2e8f0;
            outline-offset: 4px;
        }

        .submit-button svg { width: 16px; height: 16px; }

        .auth-links {
            display: grid;
            gap: 0;
            margin-top: 15px;
            color: var(--muted);
            font-size: 10px;
            text-align: center;
        }

        .auth-links a {
            color: var(--teal);
            font-weight: 500;
            text-decoration: none;
            transition: color 0.2s ease, text-shadow 0.2s ease;
        }

        .auth-links a:hover {
            color: #99f6e4;
            text-shadow: 0 0 12px rgba(45, 212, 191, 0.4);
        }

        .auth-link-primary {
            padding: 0 0 13px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.12);
            text-align: left;
        }

        .auth-link-secondary { padding-top: 13px; }

        .form-note {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            margin: 19px 0 0;
            color: #64748b;
            font-size: 9px;
        }

        .form-note svg { width: 13px; height: 13px; color: #34d399; }

        .card-footer {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 26px;
            padding-top: 15px;
            border-top: 1px solid rgba(148, 163, 184, 0.1);
            color: #526078;
            font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
            font-size: 8px;
            letter-spacing: 0.04em;
        }

        .card-footer span:last-child { color: #718198; }

        @keyframes ambient-pulse {
            from { opacity: 0.65; transform: scale(0.94); }
            to { opacity: 1; transform: scale(1.08); }
        }

        @keyframes turbine-spin { to { transform: rotate(360deg); } }
        @keyframes orbit-spin { to { transform: rotate(360deg); } }
        @keyframes airflow-run { to { stroke-dashoffset: -60; } }

        @keyframes core-glow {
            from { opacity: 0.55; transform: scale(0.88); }
            to { opacity: 1; transform: scale(1.13); }
        }

        @keyframes badge-breathe {
            0%, 100% { border-color: rgba(148, 163, 184, 0.12); }
            50% { border-color: rgba(45, 212, 191, 0.25); }
        }

        @keyframes signal-blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.42; }
        }

        @keyframes ping {
            0% { transform: scale(0.7); opacity: 0.9; }
            100% { transform: scale(1.8); opacity: 0; }
        }

        @media (min-width: 761px) and (max-height: 860px) {
            .visual-panel { padding-top: 22px; padding-bottom: 22px; }
            .visual-content { margin-top: 18px; margin-bottom: 18px; }
            .visual-heading h1 { font-size: clamp(28px, 3vw, 36px); }
            .visual-heading > p:last-child { margin-top: 8px; }
            .visual-stage { width: min(100%, 320px); margin-top: 0; margin-bottom: 0; }
            .telemetry-badge { min-height: 28px; }
            .form-panel { padding: 20px 36px; }
            .login-card { padding: 24px 30px; }
            .secure-mark { width: 42px; height: 42px; margin-bottom: 15px; }
            .login-subtitle { margin-top: 7px; margin-bottom: 18px; }
            .field { margin-bottom: 14px; }
            .input-shell { min-height: 48px; }
            .input-shell input { height: 46px; }
            .submit-button { min-height: 48px; margin-top: 19px; }
            .form-note { margin-top: 13px; }
            .card-footer { margin-top: 20px; padding-top: 12px; }
        }

        @media (min-width: 761px) and (max-height: 600px) {
            .visual-panel { padding-top: 12px; padding-bottom: 12px; }
            .visual-content { margin-top: 8px; margin-bottom: 8px; }
            .visual-heading .eyebrow { margin-bottom: 7px; }
            .visual-heading h1 { font-size: 28px; }
            .visual-heading > p:last-child { margin-top: 6px; font-size: 10px; }
            .visual-stage { width: min(100%, 230px); }
            .telemetry { gap: 5px; }
            .telemetry-badge { min-height: 24px; padding-right: 7px; padding-left: 7px; font-size: 6px; }
            .visual-footer { font-size: 8px; }
            .form-panel { padding: 12px 28px; }
            .login-card { padding: 18px 24px; }
            .secure-mark { width: 36px; height: 36px; margin-bottom: 10px; }
            .secure-mark svg { width: 21px; height: 21px; }
            .login-subtitle { margin-bottom: 12px; }
            .field { margin-bottom: 10px; }
            .field-label { margin-bottom: 6px; }
            .input-shell { min-height: 44px; }
            .input-shell input { height: 42px; }
            .submit-button { min-height: 44px; margin-top: 12px; }
            .auth-links { margin-top: 9px; }
            .auth-link-primary { padding-bottom: 8px; }
            .auth-link-secondary { padding-top: 8px; }
            .form-note { margin-top: 8px; }
            .card-footer { margin-top: 12px; padding-top: 8px; }
        }

        @media (max-width: 900px) {
            .visual-panel { padding: 32px; }
            .telemetry-badge { font-size: 7px; }
        }

        @media (max-width: 760px) {
            .auth-shell { grid-template-columns: minmax(0, 1fr); }
            .visual-panel {
                min-height: 0;
                padding: 27px clamp(22px, 7vw, 48px) 25px;
                border-right: 0;
                border-bottom: 1px solid rgba(148, 163, 184, 0.1);
            }
            .visual-content { margin: 38px auto 27px; }
            .visual-heading h1 { font-size: clamp(28px, 7vw, 38px); }
            .visual-stage { width: min(82vw, 340px); margin: 4px auto; }
            .visual-footer { display: none; }
            .form-panel { min-height: auto; padding: 30px 20px 42px; }
            .login-card { width: min(100%, 470px); }
        }

        @media (max-width: 420px) {
            .visual-panel { padding: 22px 18px; }
            .visual-content { margin: 31px auto 20px; }
            .visual-stage { width: min(76vw, 290px); }
            .telemetry { gap: 6px; }
            .telemetry-badge { min-height: 28px; padding: 0 8px; font-size: 6.5px; }
            .form-panel { padding: 24px 15px 32px; }
            .login-card { padding: 26px 22px; }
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
</head>
<body>
    <main class="auth-shell">
        <section class="visual-panel" aria-label="AeroNova IoT system">
            <header class="brand-lockup">
                <span class="brand-mark" aria-hidden="true">
                    <x-aeronova-logo aria-hidden="true" />
                </span>
                <div>
                    <p class="brand-name">AeroNova IoT</p>
                    <p class="brand-caption">Sistem Kontrol Udara IoT - Team ZERO</p>
                </div>
            </header>

            <div class="visual-content">
                <div class="visual-heading">
                    <p class="eyebrow"><span class="eyebrow-dot"></span> Environmental Control Network</p>
                    <h1>Udara lebih baik,<br><span>dimulai dari sini.</span></h1>
                    <p>Kontrol cerdas dan pemantauan lingkungan dalam satu pusat kendali yang terhubung.</p>
                </div>

                <div class="visual-stage" aria-label="Ilustrasi turbin AeroNova berputar">
                    <span class="stage-glow" aria-hidden="true"></span>
                    <span class="orbit orbit-outer" aria-hidden="true"><span class="orbit-node"></span></span>
                    <span class="orbit orbit-middle" aria-hidden="true"><span class="orbit-node"></span></span>
                    <span class="orbit orbit-inner" aria-hidden="true"></span>
                    <svg class="airflow" viewBox="0 0 560 260" aria-hidden="true">
                        <defs>
                            <linearGradient id="airflow-gradient" x1="0" x2="1">
                                <stop offset="0" stop-color="#38bdf8" stop-opacity="0"/>
                                <stop offset="0.5" stop-color="#2dd4bf" stop-opacity="0.8"/>
                                <stop offset="1" stop-color="#38bdf8" stop-opacity="0"/>
                            </linearGradient>
                        </defs>
                        <path d="M10 92 C120 30 180 150 280 92 S440 30 550 92"/>
                        <path d="M10 130 C120 68 180 188 280 130 S440 68 550 130"/>
                        <path d="M10 168 C120 106 180 226 280 168 S440 106 550 168"/>
                    </svg>
                    <svg class="turbine-art" viewBox="0 0 420 420" role="img" aria-labelledby="turbine-title turbine-description">
                        <title id="turbine-title">Turbin udara AeroNova</title>
                        <desc id="turbine-description">Enam bilah kipas simetris berputar di dalam lingkaran radar bercahaya.</desc>
                        <defs>
                            <linearGradient id="turbine-gradient" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#99f6e4"/>
                                <stop offset="0.55" stop-color="#2dd4bf"/>
                                <stop offset="1" stop-color="#38bdf8"/>
                            </linearGradient>
                            <radialGradient id="turbine-core">
                                <stop offset="0" stop-color="#164e63"/>
                                <stop offset="0.75" stop-color="#0f2938"/>
                                <stop offset="1" stop-color="#0b1120"/>
                            </radialGradient>
                        </defs>
                        <circle cx="210" cy="210" r="171" fill="none" stroke="rgba(45,212,191,.12)" stroke-width="1"/>
                        <circle cx="210" cy="210" r="145" fill="none" stroke="rgba(56,189,248,.12)" stroke-dasharray="2 8" stroke-width="1"/>
                        <path d="M210 40v26M210 354v26M40 210h26M354 210h26" stroke="rgba(148,163,184,.34)" stroke-linecap="round" stroke-width="2"/>
                        <g class="turbine-blades">
                            <path d="M210 208 C184 184 160 151 168 120 C175 94 198 73 211 54 C226 81 240 107 235 135 C231 162 220 188 210 208Z" fill="url(#turbine-gradient)"/>
                            <path d="M210 208 C184 184 160 151 168 120 C175 94 198 73 211 54 C226 81 240 107 235 135 C231 162 220 188 210 208Z" fill="url(#turbine-gradient)" transform="rotate(60 210 210)"/>
                            <path d="M210 208 C184 184 160 151 168 120 C175 94 198 73 211 54 C226 81 240 107 235 135 C231 162 220 188 210 208Z" fill="url(#turbine-gradient)" transform="rotate(120 210 210)"/>
                            <path d="M210 208 C184 184 160 151 168 120 C175 94 198 73 211 54 C226 81 240 107 235 135 C231 162 220 188 210 208Z" fill="url(#turbine-gradient)" transform="rotate(180 210 210)"/>
                            <path d="M210 208 C184 184 160 151 168 120 C175 94 198 73 211 54 C226 81 240 107 235 135 C231 162 220 188 210 208Z" fill="url(#turbine-gradient)" transform="rotate(240 210 210)"/>
                            <path d="M210 208 C184 184 160 151 168 120 C175 94 198 73 211 54 C226 81 240 107 235 135 C231 162 220 188 210 208Z" fill="url(#turbine-gradient)" transform="rotate(300 210 210)"/>
                        </g>
                        <circle cx="210" cy="210" r="31" fill="url(#turbine-core)" stroke="rgba(94,234,212,.75)" stroke-width="2"/>
                        <circle cx="210" cy="210" r="8" fill="#99f6e4"/>
                        <circle cx="210" cy="210" r="16" fill="none" stroke="rgba(45,212,191,.5)" stroke-width="1"/>
                    </svg>
                </div>

                <div class="telemetry" aria-label="Status sistem">
                    <span class="telemetry-badge"><span class="signal-dot"></span>ESP32-S3 NODE: READY</span>
                    <span class="telemetry-badge"><span class="signal-dot"></span>AIRFLOW ENGINE: STANDBY</span>
                    <span class="telemetry-badge"><span class="signal-dot"></span>ENCRYPTION: TLS/SESSION ACTIVE</span>
                </div>
            </div>

            <footer class="visual-footer">
                <p><strong>“Smart Air Purification &amp; Real-Time Environmental Telemetry”</strong><br>by Team ZERO.</p>
                <span class="footer-code">AN / 01—ZERO</span>
            </footer>
        </section>

        <section class="form-panel" aria-label="Form autentikasi">
            <div class="login-card">
                @yield('auth-content')
                <p class="form-note">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 3 4.5 6v5.3c0 4.6 3.2 7.8 7.5 9.7 4.3-1.9 7.5-5.1 7.5-9.7V6L12 3Z"/>
                        <path d="m9 12 2 2 4-4"/>
                    </svg>
                    Koneksi terlindungi · Team ZERO
                </p>
                <div class="card-footer">
                    <span>AERONOVA / AUTH GATE</span>
                    <span>SESSION ENCRYPTED</span>
                </div>
            </div>
        </section>
    </main>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
            const passwordInput = document.getElementById(toggle.dataset.passwordToggle);
            if (!passwordInput) {
                return;
            }

            toggle.addEventListener('click', () => {
                const shouldShowPassword = passwordInput.type === 'password';

                passwordInput.type = shouldShowPassword ? 'text' : 'password';
                toggle.setAttribute('aria-pressed', String(shouldShowPassword));
                toggle.setAttribute(
                    'aria-label',
                    shouldShowPassword ? 'Sembunyikan password' : 'Tampilkan password',
                );
                toggle.title = shouldShowPassword ? 'Sembunyikan password' : 'Tampilkan password';
            });
        });

        document.querySelectorAll('[data-auth-form]').forEach((form) => {
            form.addEventListener('submit', () => {
                const submitButton = form.querySelector('[data-submit-button]');
                const submitLabel = submitButton?.querySelector('span');

                if (submitLabel) {
                    submitLabel.textContent = form.dataset.loadingText;
                }
                if (submitButton) {
                    submitButton.setAttribute('aria-busy', 'true');
                }
            });
        });
    </script>
</body>
</html>
