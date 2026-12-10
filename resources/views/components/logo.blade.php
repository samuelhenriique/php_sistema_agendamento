@props(['class' => 'size-10'])
<img src="{{ asset('images/logo.jpg') }}" alt="{{ config('business.name') }}" width="640" height="640"
     {{ $attributes->merge(['class' => $class.' shrink-0 rounded-full bg-black object-cover ring-1 ring-white/10']) }}>
