<?php
// src/partials/circuit.php
// Ilustración decorativa de circuito impreso con pistas animadas (stroke-dashoffset). Estática.
?>
<svg class="circuit-art" viewBox="0 0 420 320" fill="none" aria-hidden="true" focusable="false">
    <defs>
        <linearGradient id="tl-trace-grad" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" class="stop-accent"/>
            <stop offset="1" class="stop-accent-2"/>
        </linearGradient>
        <radialGradient id="tl-core-glow" cx=".5" cy=".5" r=".5">
            <stop offset="0" class="stop-accent" stop-opacity=".55"/>
            <stop offset="1" class="stop-accent" stop-opacity="0"/>
        </radialGradient>
    </defs>

    <circle cx="210" cy="160" r="120" fill="url(#tl-core-glow)" class="circuit-art__glow"/>

    <!-- Pistas base -->
    <g class="circuit-art__base" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M20 60h80l30 30h40"/>
        <path d="M20 160h120"/>
        <path d="M20 260h70l40-40h40"/>
        <path d="M400 70h-70l-30 30h-30"/>
        <path d="M400 160H280"/>
        <path d="M400 250h-60l-30-30h-40"/>
        <path d="M180 20v50l10 10v20"/>
        <path d="M240 20v40l-10 10v30"/>
        <path d="M180 300v-50l10-10v-20"/>
        <path d="M240 300v-40l-10-10v-30"/>
    </g>

    <!-- Pistas con flujo -->
    <g class="circuit-art__flow" stroke="url(#tl-trace-grad)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
        <path class="trace" d="M20 60h80l30 30h40"/>
        <path class="trace trace--slow" d="M20 160h120"/>
        <path class="trace trace--alt" d="M20 260h70l40-40h40"/>
        <path class="trace trace--alt" d="M400 70h-70l-30 30h-30"/>
        <path class="trace" d="M400 160H280"/>
        <path class="trace trace--slow" d="M400 250h-60l-30-30h-40"/>
        <path class="trace trace--alt" d="M180 20v50l10 10v20"/>
        <path class="trace" d="M240 300v-40l-10-10v-30"/>
    </g>

    <!-- Pads -->
    <g class="circuit-art__pads" stroke="url(#tl-trace-grad)" stroke-width="2.4">
        <circle cx="20" cy="60" r="6"/><circle cx="20" cy="160" r="6"/><circle cx="20" cy="260" r="6"/>
        <circle cx="400" cy="70" r="6"/><circle cx="400" cy="160" r="6"/><circle cx="400" cy="250" r="6"/>
        <circle cx="180" cy="20" r="6"/><circle cx="240" cy="20" r="6"/>
        <circle cx="180" cy="300" r="6"/><circle cx="240" cy="300" r="6"/>
    </g>

    <!-- Chip central -->
    <g class="circuit-art__chip">
        <g stroke="currentColor" stroke-width="3" stroke-linecap="round">
            <path d="M185 100v-8M200 100v-8M215 100v-8M230 100v-8M185 220v8M200 220v8M215 220v8M230 220v8M150 135h-8M150 150h-8M150 165h-8M150 180h-8M270 135h8M270 150h8M270 165h8M270 180h8"/>
        </g>
        <rect x="150" y="100" width="120" height="120" rx="16" class="circuit-art__body" stroke="url(#tl-trace-grad)" stroke-width="3"/>
        <rect x="178" y="128" width="64" height="64" rx="8" fill="none" stroke="currentColor" stroke-opacity=".5" stroke-width="2"/>
        <circle class="circuit-art__core" cx="210" cy="160" r="12" fill="url(#tl-trace-grad)"/>
    </g>
</svg>
