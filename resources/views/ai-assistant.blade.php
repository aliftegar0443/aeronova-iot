@extends('layouts.app')

@section('title', 'AeroNova AI Assistant · AeroNova IoT')

@push('styles')
    <style>
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .ai-page {
            display: grid;
            gap: 20px;
        }

        .ai-telemetry {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            overflow: hidden;
            border: 1px solid rgba(45, 212, 191, 0.15);
            border-radius: 18px;
            background:
                radial-gradient(circle at 8% 0%, rgba(45, 212, 191, 0.08), transparent 34%),
                linear-gradient(140deg, rgba(17, 24, 39, 0.95), rgba(15, 23, 42, 0.84));
        }

        .ai-telemetry-item {
            min-width: 0;
            padding: 18px 20px;
        }

        .ai-telemetry-item + .ai-telemetry-item {
            border-left: 1px solid rgba(148, 163, 184, 0.1);
        }

        .ai-telemetry-label {
            display: block;
            margin-bottom: 8px;
            color: #8290a5;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 0.14em;
            text-transform: uppercase;
        }

        .ai-telemetry-value {
            color: #e2e8f0;
            font-size: clamp(16px, 2vw, 21px);
            font-variant-numeric: tabular-nums;
            font-weight: 600;
            letter-spacing: -0.035em;
        }

        .ai-telemetry-value small {
            color: #8c9aad;
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 0;
        }

        .ai-telemetry-value.fan-on {
            color: var(--teal);
        }

        .ai-telemetry-value.fan-off {
            color: #cbd5e1;
        }

        .ai-telemetry-footer {
            grid-column: 1 / -1;
            padding: 9px 20px;
            border-top: 1px solid rgba(148, 163, 184, 0.09);
            color: #718096;
            font-size: 9px;
        }

        .ai-chat-panel {
            display: flex;
            min-height: min(660px, calc(100vh - 260px));
            flex-direction: column;
            overflow: hidden;
        }

        .ai-chat-header {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 20px 24px;
            border-bottom: 1px solid rgba(148, 163, 184, 0.1);
        }

        .ai-avatar {
            display: grid;
            width: 42px;
            height: 42px;
            flex: 0 0 42px;
            place-items: center;
            border: 1px solid rgba(45, 212, 191, 0.23);
            border-radius: 14px;
            background: linear-gradient(145deg, rgba(45, 212, 191, 0.17), rgba(56, 189, 248, 0.08));
            color: var(--teal);
            box-shadow: 0 0 24px rgba(45, 212, 191, 0.08);
        }

        .ai-avatar svg {
            width: 22px;
            height: 22px;
        }

        .ai-chat-heading {
            min-width: 0;
        }

        .ai-chat-heading h2 {
            margin: 0;
            font-size: 13px;
            font-weight: 600;
        }

        .ai-chat-heading p {
            margin: 4px 0 0;
            color: var(--soft);
            font-size: 10px;
        }

        .ai-engine-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 7px 10px;
            border: 1px solid rgba(52, 211, 153, 0.15);
            border-radius: 999px;
            background: rgba(52, 211, 153, 0.045);
            color: #a7f3d0;
            font-size: 9px;
            white-space: nowrap;
        }

        .ai-chat-actions {
            display: flex;
            align-items: center;
            gap: 9px;
            margin-left: auto;
        }

        .ai-clear-button {
            padding: 7px 9px;
            border: 1px solid rgba(148, 163, 184, 0.16);
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.65);
            color: #a7b3c5;
            cursor: pointer;
            font-size: 9px;
            white-space: nowrap;
            transition: border-color 0.2s ease, color 0.2s ease, opacity 0.2s ease;
        }

        .ai-clear-button:hover,
        .ai-clear-button:focus-visible {
            border-color: rgba(45, 212, 191, 0.35);
            color: #99f6e4;
            outline: none;
        }

        .ai-clear-button:disabled {
            cursor: wait;
            opacity: 0.5;
        }

        .ai-engine-badge span {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--green);
            box-shadow: 0 0 10px rgba(52, 211, 153, 0.75);
        }

        .ai-messages {
            display: flex;
            min-height: 220px;
            flex: 1;
            flex-direction: column;
            gap: 15px;
            overflow-y: auto;
            padding: 24px clamp(16px, 4vw, 34px);
            scrollbar-color: #334155 transparent;
            scrollbar-width: thin;
        }

        .ai-message-row {
            display: flex;
            max-width: min(820px, 88%);
            align-items: flex-end;
            gap: 10px;
        }

        .ai-message-row.user {
            align-self: flex-end;
        }

        .ai-message-row.assistant {
            align-self: flex-start;
        }

        .ai-message-icon {
            display: grid;
            width: 28px;
            height: 28px;
            flex: 0 0 28px;
            place-items: center;
            border: 1px solid rgba(45, 212, 191, 0.15);
            border-radius: 10px;
            background: rgba(45, 212, 191, 0.07);
            color: var(--teal);
        }

        .ai-message-icon svg {
            width: 15px;
            height: 15px;
        }

        .ai-loading-icon {
            animation: ai-loading-pulse 1.2s ease-in-out infinite;
        }

        @keyframes ai-loading-pulse {
            0%, 100% { transform: scale(0.94) rotate(0deg); }
            50% { transform: scale(1.08) rotate(180deg); }
        }

        .ai-message-bubble {
            padding: 12px 15px;
            border: 1px solid rgba(148, 163, 184, 0.1);
            border-radius: 15px 15px 15px 4px;
            background: rgba(15, 23, 42, 0.85);
            color: #cbd5e1;
            font-size: 11px;
            line-height: 1.8;
            overflow-wrap: anywhere;
            white-space: pre-wrap;
        }

        .ai-message-row.user .ai-message-bubble {
            border-color: rgba(45, 212, 191, 0.2);
            border-radius: 15px 15px 4px 15px;
            background: linear-gradient(135deg, rgba(13, 148, 136, 0.27), rgba(15, 118, 110, 0.16));
            color: #e6fffb;
        }

        .ai-composer-area {
            padding: 0 clamp(16px, 4vw, 34px) 20px;
        }

        .ai-quick-prompts {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 14px;
        }

        .ai-prompt-chip {
            padding: 8px 11px;
            border: 1px solid rgba(148, 163, 184, 0.14);
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.65);
            color: #a7b3c5;
            cursor: pointer;
            font-size: 9px;
            transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
        }

        .ai-prompt-chip:hover,
        .ai-prompt-chip:focus-visible {
            border-color: rgba(45, 212, 191, 0.35);
            background: rgba(45, 212, 191, 0.07);
            color: #99f6e4;
            outline: none;
        }

        .ai-composer {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 7px 8px 7px 15px;
            border: 1px solid rgba(45, 212, 191, 0.17);
            border-radius: 15px;
            background: rgba(8, 15, 28, 0.78);
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .ai-composer:focus-within {
            border-color: rgba(45, 212, 191, 0.55);
            box-shadow: 0 0 0 3px rgba(45, 212, 191, 0.07);
        }

        .ai-composer textarea {
            width: 100%;
            min-height: 40px;
            max-height: 110px;
            resize: vertical;
            border: 0;
            outline: 0;
            background: transparent;
            color: var(--text);
            font: inherit;
            font-size: 11px;
            line-height: 1.6;
        }

        .ai-composer textarea::placeholder {
            color: #64748b;
        }

        .ai-send-button {
            display: flex;
            min-width: 76px;
            height: 42px;
            flex: 0 0 auto;
            align-items: center;
            justify-content: center;
            gap: 7px;
            place-items: center;
            padding: 0 11px;
            border: 1px solid rgba(45, 212, 191, 0.26);
            border-radius: 12px;
            background: linear-gradient(145deg, #2dd4bf, #14b8a6);
            color: #042f2e;
            cursor: pointer;
            transition: transform 0.2s ease, box-shadow 0.2s ease, opacity 0.2s ease;
        }

        .ai-send-button:hover {
            transform: translateY(-1px);
            box-shadow: 0 0 22px rgba(45, 212, 191, 0.22);
        }

        .ai-send-button:disabled {
            cursor: wait;
            opacity: 0.55;
            transform: none;
        }

        .ai-send-button svg {
            width: 18px;
            height: 18px;
        }

        .ai-send-label {
            font-size: 10px;
            font-weight: 600;
        }

        .ai-chat-note {
            margin: 9px 2px 0;
            color: #64748b;
            font-size: 9px;
        }

        @media (max-width: 760px) {
            .ai-telemetry {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .ai-telemetry-item:nth-child(3) {
                border-left: 0;
                border-top: 1px solid rgba(148, 163, 184, 0.1);
            }

            .ai-telemetry-item:nth-child(4) {
                border-top: 1px solid rgba(148, 163, 184, 0.1);
            }

            .ai-chat-panel {
                min-height: 540px;
            }

            .ai-message-row {
                max-width: 96%;
            }
        }

        @media (max-width: 480px) {
            .ai-engine-badge {
                padding: 6px 8px;
                font-size: 8px;
            }

            .ai-chat-actions {
                gap: 5px;
            }

            .ai-clear-button {
                padding: 6px 7px;
                font-size: 8px;
            }

            .ai-chat-header {
                flex-wrap: wrap;
                padding: 16px;
            }

            .ai-chat-actions {
                flex: 1 1 100%;
                justify-content: flex-end;
                margin-left: 0;
            }

            .ai-quick-prompts {
                gap: 6px;
            }

            .ai-prompt-chip {
                font-size: 8px;
            }
        }
    </style>
@endpush

@section('content')
    <div class="ai-page">
        <header class="page-heading">
            <div>
                <p class="eyebrow">Environmental intelligence</p>
                <h1 class="page-title">AeroNova AI Assistant</h1>
                <p class="page-subtitle">Asisten telemetri Team ZERO untuk membantu membaca kondisi ruangan dan perangkat AeroNova v1.</p>
            </div>
            <p class="live-note" id="ai-telemetry-status">Memuat telemetri...</p>
        </header>

        <section class="ai-telemetry" aria-label="Ringkasan telemetri yang dibaca AeroNova AI">
            <div class="ai-telemetry-item">
                <span class="ai-telemetry-label">Suhu</span>
                <strong class="ai-telemetry-value"><span id="ai-temperature">{{ $telemetry['temperature'] ?? '--' }}</span> <small>°C</small></strong>
            </div>
            <div class="ai-telemetry-item">
                <span class="ai-telemetry-label">Kelembaban</span>
                <strong class="ai-telemetry-value"><span id="ai-humidity">{{ $telemetry['humidity'] ?? '--' }}</span><small>%</small></strong>
            </div>
            <div class="ai-telemetry-item">
                <span class="ai-telemetry-label">Gas MQ-2</span>
                <strong class="ai-telemetry-value"><span id="ai-gas">{{ $telemetry['gas_level'] ?? '--' }}</span> <small>ppm</small></strong>
            </div>
            <div class="ai-telemetry-item">
                <span class="ai-telemetry-label">Status Kipas</span>
                <strong class="ai-telemetry-value {{ $telemetry['fan_status'] === 'ON' ? 'fan-on' : 'fan-off' }}" id="ai-fan">{{ $telemetry['fan_status'] }}</strong>
            </div>
            <div class="ai-telemetry-footer">
                Ambang bahaya MQ-2: &gt; 1500 ppm · Data terakhir: <span id="ai-updated">{{ $telemetry['last_updated'] }}</span> · <span id="ai-distance">Jarak pandang {{ $telemetry['distance'] ?? '--' }} cm</span>
            </div>
        </section>

        <section class="ai-chat-panel glass-panel" aria-label="Percakapan AeroNova AI">
            <header class="ai-chat-header">
                <span class="ai-avatar" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="7" width="16" height="13" rx="4"/><path d="M12 3v4M9 13h.01M15 13h.01M9 17h6"/></svg>
                </span>
                <div class="ai-chat-heading">
                    <h2>AeroNova AI</h2>
                    <p>Analisis telemetri Air Purifier AeroNova v1</p>
                </div>
                <div class="ai-chat-actions">
                    <button class="ai-clear-button" id="ai-clear-chat" type="button">Bersihkan Chat</button>
                    <span class="ai-engine-badge"><span></span> SIAP MEMBANTU</span>
                </div>
            </header>

            <div class="ai-messages" id="ai-messages" role="log" aria-live="polite" aria-relevant="additions"></div>

            <div class="ai-composer-area">
                <div class="ai-quick-prompts" aria-label="Pertanyaan cepat">
                    <button class="ai-prompt-chip" type="button" data-prompt="Bagaimana kualitas udara ruangan saat ini?">Kualitas udara saat ini?</button>
                    <button class="ai-prompt-chip" type="button" data-prompt="Apakah udara di sekitar alat tergolong sehat?">Udara tergolong sehat?</button>
                    <button class="ai-prompt-chip" type="button" data-prompt="Jelaskan spesifikasi &amp; cara kerja AeroNova v1">Spesifikasi &amp; cara kerja</button>
                    <button class="ai-prompt-chip" type="button" data-prompt="Kapan kipas menyala secara otomatis?">Kapan kipas otomatis menyala?</button>
                </div>
                <form class="ai-composer" id="ai-chat-form">
                    <label class="sr-only" for="ai-message-input">Tulis pertanyaan untuk AeroNova AI</label>
                    <textarea id="ai-message-input" name="message" rows="1" maxlength="2000" placeholder="Tanyakan kondisi udara atau perangkat..." required></textarea>
                    <button class="ai-send-button" id="ai-send-button" type="submit" aria-label="Kirim pertanyaan" aria-busy="false">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m22 2-7 20-4-9-9-4 20-7z"/><path d="M22 2 11 13"/></svg>
                        <span class="ai-send-label" id="ai-send-label">Kirim</span>
                    </button>
                </form>
                <p class="ai-chat-note">AI memberikan informasi umum berdasarkan sensor; MQ-2 bukan alat ukur medis atau sertifikasi kualitas udara.</p>
            </div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const messages = document.getElementById('ai-messages');
            const form = document.getElementById('ai-chat-form');
            const input = document.getElementById('ai-message-input');
            const sendButton = document.getElementById('ai-send-button');
            const sendLabel = document.getElementById('ai-send-label');
            const clearButton = document.getElementById('ai-clear-chat');
            const sendIcon = sendButton?.querySelector('svg');
            const chatHistoryKey = 'aeronova_chat_history';
            const greeting = 'Halo! Saya AeroNova AI. Saya siap membantu menjawab pertanyaan tentang kenyamanan udara di rumah maupun obrolan ringan. Apa yang ingin Anda ketahui?';

            const loadConversationHistory = () => {
                try {
                    const savedHistory = JSON.parse(sessionStorage.getItem(chatHistoryKey) || '[]');

                    return Array.isArray(savedHistory)
                        ? savedHistory.filter((message) => message
                            && ['user', 'assistant'].includes(message.role)
                            && typeof message.content === 'string')
                        : [];
                } catch (error) {
                    console.warn('Riwayat chat AeroNova tidak dapat dibaca.', error);
                    return [];
                }
            };

            const conversationHistory = loadConversationHistory();

            const persistConversationHistory = () => {
                try {
                    sessionStorage.setItem(chatHistoryKey, JSON.stringify(conversationHistory));
                } catch (error) {
                    console.warn('Riwayat chat AeroNova tidak dapat disimpan.', error);
                }
            };

            const scrollToLatestMessage = () => {
                if (messages) {
                    messages.scrollTop = messages.scrollHeight;
                }
            };

            const createMessage = (content, sender) => {
                const row = document.createElement('div');
                row.className = `ai-message-row ${sender}`;

                if (sender === 'assistant') {
                    const icon = document.createElement('span');
                    icon.className = 'ai-message-icon';
                    icon.setAttribute('aria-hidden', 'true');
                    icon.textContent = 'AI';
                    row.appendChild(icon);
                }

                const bubble = document.createElement('div');
                bubble.className = 'ai-message-bubble';
                bubble.textContent = content;
                row.appendChild(bubble);
                return row;
            };

            const createLoadingMessage = () => {
                const row = document.createElement('div');
                row.className = 'ai-message-row assistant';

                const icon = document.createElement('span');
                icon.className = 'ai-message-icon ai-loading-icon';
                icon.setAttribute('aria-hidden', 'true');
                icon.textContent = 'AI';
                row.appendChild(icon);

                const status = document.createElement('div');
                status.className = 'ai-message-bubble';
                status.setAttribute('role', 'status');
                status.setAttribute('aria-live', 'polite');
                row.appendChild(status);

                return { row, status };
            };

            const appendMessage = (content, sender) => {
                if (!messages) {
                    return;
                }

                messages.appendChild(createMessage(content, sender));
                scrollToLatestMessage();
            };

            const renderConversationHistory = () => {
                if (!messages) {
                    return;
                }

                messages.replaceChildren();

                if (conversationHistory.length === 0) {
                    appendMessage(greeting, 'assistant');
                } else {
                    conversationHistory.forEach(({ role, content }) => appendMessage(content, role));
                }

                scrollToLatestMessage();
            };

            const clearConversationHistory = () => {
                conversationHistory.length = 0;
                messages?.replaceChildren();

                try {
                    sessionStorage.removeItem(chatHistoryKey);
                } catch (error) {
                    console.warn('Riwayat chat AeroNova tidak dapat dihapus.', error);
                }

                appendMessage(greeting, 'assistant');
            };

            renderConversationHistory();

            clearButton?.addEventListener('click', clearConversationHistory);

            const sendMessage = (message) => {
                const trimmedMessage = message.trim();
                if (!trimmedMessage || !form || !input || !sendButton || !sendLabel || !messages) {
                    return;
                }

                conversationHistory.push({ role: 'user', content: trimmedMessage });
                persistConversationHistory();
                appendMessage(trimmedMessage, 'user');
                input.value = '';
                input.disabled = true;
                sendButton.disabled = true;
                if (clearButton) {
                    clearButton.disabled = true;
                }
                sendButton.setAttribute('aria-busy', 'true');
                sendButton.setAttribute('aria-label', 'Mengirim pesan');
                sendLabel.textContent = '...';
                if (sendIcon) {
                    sendIcon.hidden = true;
                }

                const loadingMessage = createLoadingMessage();
                messages.appendChild(loadingMessage.row);
                const requestStartedAt = performance.now();
                let loadingTimer = null;

                const updateLoadingStatus = () => {
                    const elapsedSeconds = (performance.now() - requestStartedAt) / 1000;
                    const elapsedLabel = `${elapsedSeconds.toFixed(1)}s`;
                    let status = 'Membaca telemetri sensor AeroNova...';

                    if (elapsedSeconds >= 2 && elapsedSeconds <= 5) {
                        status = 'Menganalisis kondisi udara & menyusun jawaban...';
                    } else if (elapsedSeconds > 5) {
                        status = 'Sedikit lagi, sedang merangkum analisis AI...';
                    }

                    loadingMessage.status.textContent = `${status} (${elapsedLabel})`;
                };

                const removeLoadingMessage = () => {
                    if (loadingTimer !== null) {
                        window.clearInterval(loadingTimer);
                        loadingTimer = null;
                    }

                    loadingMessage.row.remove();
                };

                updateLoadingStatus();
                loadingTimer = window.setInterval(updateLoadingStatus, 100);
                scrollToLatestMessage();

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

                fetch(@json(route('ai-assistant.chat')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken || '',
                    },
                    body: JSON.stringify({
                        message: trimmedMessage,
                        history: conversationHistory.slice(0, -1).slice(-6),
                    }),
                })
                    .then(async (response) => {
                        let payload;
                        try {
                            payload = await response.json();
                        } catch {
                            throw new Error('Balasan AI tidak dapat dibaca. Coba kirim pertanyaan sekali lagi.');
                        }

                        if (!response.ok || typeof payload.reply !== 'string') {
                            throw new Error(response.status === 422
                                ? 'Pesan tidak valid. Tulis pertanyaan maksimal 2000 karakter.'
                                : 'Maaf, AeroNova AI belum bisa membalas. Silakan coba lagi sebentar.');
                        }

                        return payload;
                    })
                    .then((payload) => {
                        removeLoadingMessage();
                        conversationHistory.push({ role: 'assistant', content: payload.reply });
                        persistConversationHistory();
                        appendMessage(payload.reply, 'assistant');
                    })
                    .catch((error) => {
                        removeLoadingMessage();
                        const message = error instanceof TypeError
                            ? 'Maaf, koneksi ke AeroNova AI sedang terganggu. Periksa jaringan lalu coba lagi.'
                            : (error instanceof Error ? error.message : 'Maaf, terjadi kendala. Silakan coba lagi.');
                        appendMessage(message, 'assistant');
                    })
                    .finally(() => {
                        removeLoadingMessage();
                        input.disabled = false;
                        sendButton.disabled = false;
                        if (clearButton) {
                            clearButton.disabled = false;
                        }
                        sendButton.setAttribute('aria-busy', 'false');
                        sendButton.setAttribute('aria-label', 'Kirim pertanyaan');
                        sendLabel.textContent = 'Kirim';
                        if (sendIcon) {
                            sendIcon.hidden = false;
                        }
                        input.focus();
                        scrollToLatestMessage();
                    });
            };

            if (form && input && sendButton && sendLabel && messages) {
                form.addEventListener('submit', (event) => {
                    event.preventDefault();
                    sendMessage(input.value);
                });

                input.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' && !event.shiftKey) {
                        event.preventDefault();
                        form.requestSubmit();
                    }
                });

                document.querySelectorAll('.ai-prompt-chip').forEach((chip) => {
                    chip.addEventListener('click', () => {
                        if (!sendButton.disabled) {
                            sendMessage(chip.dataset.prompt || '');
                        }
                    });
                });
            }

            const temperature = document.getElementById('ai-temperature');
            const humidity = document.getElementById('ai-humidity');
            const gas = document.getElementById('ai-gas');
            const fan = document.getElementById('ai-fan');
            const distance = document.getElementById('ai-distance');
            const updated = document.getElementById('ai-updated');
            const telemetryStatus = document.getElementById('ai-telemetry-status');

            if (temperature && humidity && gas && fan && distance && updated && telemetryStatus) {
                const formatNumber = (value) => value !== null && value !== undefined && value !== '' && Number.isFinite(Number(value))
                    ? Number(value).toLocaleString('id-ID')
                    : '--';

                const refreshTelemetry = async () => {
                    try {
                        const response = await fetch('/api/sensor/latest', {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (!response.ok) {
                            throw new Error('Telemetri tidak tersedia.');
                        }

                        const data = await response.json();
                        if (!data.lv) {
                            temperature.textContent = '--';
                            humidity.textContent = '--';
                            gas.textContent = '--';
                            fan.textContent = 'Belum ada data';
                            fan.className = 'ai-telemetry-value fan-off';
                            distance.textContent = 'Jarak pandang -- cm';
                            updated.textContent = 'Belum ada data';
                            telemetryStatus.textContent = 'Menunggu data ESP32-S3...';
                            return;
                        }

                        temperature.textContent = formatNumber(data.t);
                        humidity.textContent = formatNumber(data.h);
                        gas.textContent = formatNumber(data.g);
                        fan.textContent = Number(data.r) ? 'ON' : 'OFF';
                        fan.className = `ai-telemetry-value ${Number(data.r) ? 'fan-on' : 'fan-off'}`;
                        distance.textContent = `Jarak pandang ${formatNumber(data.d)} cm`;
                        updated.textContent = data.latest?.created_at
                            ? new Date(data.latest.created_at).toLocaleTimeString('id-ID')
                            : 'Baru saja';
                        telemetryStatus.textContent = 'Telemetri aktif · diperbarui setiap 1,5 detik';
                    } catch {
                        telemetryStatus.textContent = 'Telemetri belum dapat dimuat';
                    }
                };

                refreshTelemetry();
                window.setInterval(refreshTelemetry, 1500);
            }
        })();
    </script>
@endpush
