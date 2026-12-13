@props(['class' => 'size-10'])
<img src="{{ asset('images/logo-128.webp') }}" alt="{{ config('business.name') }}" width="128" height="128"
     {{ $attributes->merge(['class' => $class.' shrink-0 rounded-full bg-black object-cover ring-1 ring-white/10']) }}>
