@php($gradientId = 'aero-grad-'.\Illuminate\Support\Str::uuid())

<svg {{ $attributes->merge(['viewBox' => '0 0 64 64', 'fill' => 'none', 'xmlns' => 'http://www.w3.org/2000/svg', 'class' => 'aeronova-logo']) }}>
    <circle cx="32" cy="32" r="28" stroke="url(#{{ $gradientId }})" stroke-width="2.5" stroke-opacity="0.5"/>
    <g class="aeronova-logo__rotor">
        <g transform="translate(32, 32)">
            <path d="M0 -5 C4 -14, 12 -20, 7 -24 C2 -27, -5 -18, -3 -5 Z" fill="url(#{{ $gradientId }})" transform="rotate(0)"/>
            <path d="M0 -5 C4 -14, 12 -20, 7 -24 C2 -27, -5 -18, -3 -5 Z" fill="url(#{{ $gradientId }})" transform="rotate(120)"/>
            <path d="M0 -5 C4 -14, 12 -20, 7 -24 C2 -27, -5 -18, -3 -5 Z" fill="url(#{{ $gradientId }})" transform="rotate(240)"/>
        </g>
    </g>
    <circle cx="32" cy="32" r="5" fill="#0b1120" stroke="#2dd4bf" stroke-width="2.5"/>
    <circle cx="32" cy="32" r="2" fill="#38bdf8"/>
    <defs>
        <linearGradient id="{{ $gradientId }}" x1="8" y1="8" x2="56" y2="56" gradientUnits="userSpaceOnUse">
            <stop stop-color="#2dd4bf"/>
            <stop offset="1" stop-color="#38bdf8"/>
        </linearGradient>
    </defs>
</svg>
