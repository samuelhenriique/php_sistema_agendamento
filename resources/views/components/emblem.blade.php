{{--
    Logo animada: a pistola esguicha água, a politriz gira e a espuma solta bolhas.
    As camadas (public/images/emblema) saem da logo-emblema.webp: a pistola e a politriz foram recortadas
    do fundo para poderem se mexer. Coordenadas do SVG no tamanho original (580 x 580).
--}}
@php
    $uid = 'emblem-'.\Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6)); // ids únicos: a logo pode aparecer mais de uma vez na página
    // [x, y, raio, atraso em s, duração em s, deriva lateral em px]
    $bubbles = [
        [214, 150, 7, 0.0, 4.2, -10], [262, 128, 5, 1.3, 3.6, 8], [318, 112, 8, 2.4, 4.8, -6],
        [372, 124, 5, 0.7, 3.9, 12], [420, 146, 6, 3.1, 4.4, -8], [296, 160, 4, 1.9, 3.2, 6],
        [78, 372, 6, 0.4, 4.0, -8], [150, 370, 4, 2.2, 3.4, 10], [232, 368, 7, 1.1, 4.6, -12],
        [290, 372, 5, 3.4, 3.8, 6], [372, 370, 6, 0.9, 4.1, -6], [428, 372, 4, 2.7, 3.5, 8],
    ];
    // Jatos da pistola: [x final, y final, atraso]
    $jets = [[226, 136, 0], [232, 156, 0.18], [222, 176, 0.36], [206, 192, 0.12], [236, 146, 0.27]];
@endphp
<div {{ $attributes->merge(['class' => 'emblem relative']) }}>
    <img src="{{ asset('images/emblema/base.webp') }}" alt="{{ config('business.name') }}" width="580" height="580" class="size-full">
    <img src="{{ asset('images/emblema/politriz.webp') }}" alt="" width="580" height="580" class="emblem-polisher absolute inset-0 size-full">
    <img src="{{ asset('images/emblema/pistola.webp') }}" alt="" width="580" height="580" class="emblem-gun absolute inset-0 size-full">

    <svg viewBox="0 0 580 580" class="pointer-events-none absolute inset-0 size-full overflow-visible" aria-hidden="true">
        <defs>
            <radialGradient id="{{ $uid }}-bubble" cx="50%" cy="50%" r="50%">
                <stop offset="55%" stop-color="#fff" stop-opacity="0.08"/>
                <stop offset="88%" stop-color="#cfe6ff" stop-opacity="0.55"/>
                <stop offset="100%" stop-color="#fff" stop-opacity="0.9"/>
            </radialGradient>
            <linearGradient id="{{ $uid }}-jet" x1="0" x2="1">
                <stop offset="0%" stop-color="#e0f2ff" stop-opacity="0.95"/>
                <stop offset="100%" stop-color="#7cc4ff" stop-opacity="0"/>
            </linearGradient>
            <linearGradient id="{{ $uid }}-glint" x1="0" x2="1">
                <stop offset="0%" stop-color="#fff" stop-opacity="0"/>
                <stop offset="50%" stop-color="#fff" stop-opacity="0.55"/>
                <stop offset="100%" stop-color="#fff" stop-opacity="0"/>
            </linearGradient>
            <clipPath id="{{ $uid }}-pad"><ellipse cx="484" cy="378" rx="34" ry="15"/></clipPath>
        </defs>

        {{-- Jato de água saindo do bico da pistola --}}
        <g class="emblem-spray">
            @foreach ($jets as [$x, $y, $delay])
                <line x1="152" y1="142" x2="{{ $x }}" y2="{{ $y }}" stroke="url(#{{ $uid }}-jet)" stroke-width="2.2" stroke-linecap="round"
                      stroke-dasharray="10 26" class="emblem-jet" style="animation-delay: {{ $delay }}s"/>
            @endforeach
            @foreach ([[0, 214, 150], [0.35, 222, 170], [0.7, 206, 186], [1.05, 228, 140]] as [$delay, $x, $y])
                <circle cx="152" cy="142" r="2" fill="#dff1ff" class="emblem-drop"
                        style="--dx: {{ $x - 152 }}px; --dy: {{ $y - 142 }}px; animation-delay: {{ $delay }}s"/>
            @endforeach
        </g>

        {{-- Brilho girando no disco da politriz --}}
        <g clip-path="url(#{{ $uid }}-pad)">
            <rect x="420" y="360" width="26" height="40" fill="url(#{{ $uid }}-glint)" class="emblem-pad-glint"/>
        </g>

        {{-- Bolhas subindo da espuma --}}
        @foreach ($bubbles as [$x, $y, $r, $delay, $duration, $drift])
            <g class="emblem-bubble" style="--drift: {{ $drift }}px; animation-delay: {{ $delay }}s; animation-duration: {{ $duration }}s">
                <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}" fill="url(#{{ $uid }}-bubble)" stroke="#fff" stroke-opacity="0.7" stroke-width="0.8"/>
                <circle cx="{{ $x - $r * 0.35 }}" cy="{{ $y - $r * 0.4 }}" r="{{ max(1, $r * 0.25) }}" fill="#fff" fill-opacity="0.9"/>
            </g>
        @endforeach
    </svg>
</div>
