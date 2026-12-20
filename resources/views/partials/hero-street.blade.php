{{-- Decorative night street: three streetlights, one out, and the points a group would mark.
     Drawn by hand for this app; the animation lives in app.css and stops with prefers-reduced-motion. --}}
<div class="hero-art" aria-hidden="true">
    <svg viewBox="0 0 480 420" xmlns="http://www.w3.org/2000/svg" focusable="false">
        <defs>
            <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#0b0d14"/>
                <stop offset="1" stop-color="#1d2133"/>
            </linearGradient>
            <radialGradient id="glow" cx=".5" cy="0" r="1">
                <stop offset="0" stop-color="#f5c542" stop-opacity=".55"/>
                <stop offset=".7" stop-color="#f5c542" stop-opacity="0"/>
            </radialGradient>
        </defs>
        <rect width="480" height="420" rx="28" fill="url(#sky)"/>
        <circle cx="398" cy="70" r="26" fill="#eef0f5" opacity=".9"/>
        <circle cx="410" cy="62" r="24" fill="#141826"/>
        <g fill="#eef0f5" opacity=".55">
            <circle cx="60" cy="50" r="1.6"/><circle cx="130" cy="88" r="1.2"/><circle cx="220" cy="40" r="1.4"/>
            <circle cx="300" cy="96" r="1.1"/><circle cx="350" cy="150" r="1.3"/><circle cx="90" cy="130" r="1"/>
        </g>
        <g fill="#232838">
            <rect x="0" y="170" width="90" height="170"/><rect x="96" y="200" width="70" height="140"/>
            <rect x="330" y="185" width="70" height="155"/><rect x="404" y="150" width="76" height="190"/>
        </g>
        <g fill="#f5c542" opacity=".75">
            <rect x="18" y="196" width="12" height="16" rx="2"/><rect x="54" y="232" width="12" height="16" rx="2"/>
            <rect x="420" y="180" width="12" height="16" rx="2"/><rect x="350" y="250" width="12" height="16" rx="2"/>
        </g>
        <path d="M0 340h480v80H0z" fill="#161a26"/>
        <path d="M0 340h480" stroke="#2e3240" stroke-width="3"/>
        <path d="M30 382h60M150 382h60M270 382h60M390 382h60" stroke="#3a3f52" stroke-width="5" stroke-linecap="round"/>

        <g class="lamp">
            <path class="cone" d="M126 128 L70 340 H182 Z" fill="url(#glow)"/>
            <path d="M100 340V122a8 8 0 0 1 8-8h18" fill="none" stroke="#a3a8b8" stroke-width="6" stroke-linecap="round"/>
            <path d="M118 112h18l-3 10h-12z" fill="#a3a8b8"/>
            <ellipse class="bulb" cx="127" cy="125" rx="7" ry="3" fill="#f5c542"/>
        </g>
        <g class="lamp lamp-off">
            <path class="cone" d="M266 128 L210 340 H322 Z" fill="url(#glow)"/>
            <path d="M240 340V122a8 8 0 0 1 8-8h18" fill="none" stroke="#a3a8b8" stroke-width="6" stroke-linecap="round"/>
            <path d="M258 112h18l-3 10h-12z" fill="#a3a8b8"/>
            <ellipse class="bulb" cx="267" cy="125" rx="7" ry="3" fill="#f5c542"/>
        </g>
        <g class="lamp">
            <path class="cone" d="M406 128 L350 340 H462 Z" fill="url(#glow)"/>
            <path d="M380 340V122a8 8 0 0 1 8-8h18" fill="none" stroke="#a3a8b8" stroke-width="6" stroke-linecap="round"/>
            <path d="M398 112h18l-3 10h-12z" fill="#a3a8b8"/>
            <ellipse class="bulb" cx="407" cy="125" rx="7" ry="3" fill="#f5c542"/>
        </g>

        <g class="pin pin-1"><path d="M266 330s-14-13-14-24a14 14 0 0 1 28 0c0 11-14 24-14 24z" fill="#ff7a6b"/><circle cx="266" cy="306" r="5" fill="#161a26"/></g>
        <g class="pin pin-2"><path d="M180 330s-11-10-11-19a11 11 0 0 1 22 0c0 9-11 19-11 19z" fill="#f5c542"/><circle cx="180" cy="311" r="4" fill="#161a26"/></g>
        <g class="pin pin-3"><path d="M330 330s-11-10-11-19a11 11 0 0 1 22 0c0 9-11 19-11 19z" fill="#f5c542"/><circle cx="330" cy="311" r="4" fill="#161a26"/></g>
    </svg>
    <div class="request-chip">
        <span class="chip-label">Pedido pronto</span>
        <strong>Iluminação pública</strong>
        <span>1 poste apagado · 3 pontos marcados</span>
    </div>
</div>
