{{--
    Logo oficial da forma de pagamento.
    Sempre sem fundo. tone: light (fundos claros, cores da marca) | dark (fundos escuros: Visa, Elo e Diners em branco).
    size: sm | md | lg. "card" é uma faixa girando com as bandeiras aceitas.
--}}
@props(['method', 'size' => 'md', 'tone' => 'light'])
@php
    $dark = $tone === 'dark';
    $box = ['sm' => 'h-7 gap-1.5', 'md' => 'h-10 gap-2', 'lg' => 'h-14 gap-2.5'][$size];
    $glyph = ['sm' => 'size-4', 'md' => 'size-5', 'lg' => 'size-8'][$size];
    $visa = ['sm' => 'h-2.5 w-auto', 'md' => 'h-3 w-auto', 'lg' => 'h-[18px] w-auto'][$size];
    $mark = ['sm' => 'h-4 w-auto', 'md' => 'h-5 w-auto', 'lg' => 'h-9 w-auto'][$size];
    $ink = $dark ? 'text-white' : 'text-[#1A1F71]';

    // Bandeiras da faixa: [nome, classes de tamanho]
    $brands = [
        ['visa', $visa.' '.$ink],
        ['mastercard', $mark],
        ['elo', $mark.' '.($dark ? 'text-white' : 'text-black')],
        ['hipercard', $mark],
        ['amex', $mark],
        ['diners', $mark.' '.($dark ? 'text-white' : 'text-[#004C97]')],
    ];
    $strip = ['sm' => 'w-20', 'md' => 'w-28', 'lg' => 'w-48'][$size];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center $box"]) }}
      title="{{ $method === 'card' ? 'Visa, Mastercard, Elo, Hipercard, American Express e Diners' : config("business.payment_methods.$method.label") }}">
    @switch($method)
        @case('pix')
            <x-brand name="pix" :class="$glyph.' text-[#32BCAD]'"/>
            <span class="font-display {{ $size === 'lg' ? 'text-2xl' : 'text-[0.95em]' }} font-bold tracking-tight text-[#32BCAD] lowercase">pix</span>
            @break
        @case('card')
            <span class="relative block h-full {{ $strip }} overflow-hidden [mask-image:linear-gradient(to_right,transparent,black_18%,black_82%,transparent)]">
                <span class="flex h-full w-max animate-marquee items-center [animation-duration:9s] motion-reduce:animate-none">
                    @foreach ([false, true] as $clone)
                        @foreach ($brands as [$name, $cls])
                            <span class="mr-4 flex shrink-0 items-center" @if ($clone) aria-hidden="true" @endif>
                                <x-brand :name="$name" :class="$cls"/>
                            </span>
                        @endforeach
                    @endforeach
                </span>
            </span>
            @break
        @case('cash')
            <x-brand name="cash" :class="$mark"/>
            @break
    @endswitch
</span>
