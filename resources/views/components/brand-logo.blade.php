@props(['variant' => 'sidebar', 'class' => ''])

@php
    $config = match ($variant) {
        'welcome', 'auth' => ['symbol' => 64, 'text' => '2rem'],
        'sidebar' => ['symbol' => 40, 'text' => '1.375rem'],
        'mobile' => ['symbol' => 32, 'text' => '1.25rem'],
        default => ['symbol' => 40, 'text' => '1.25rem'],
    };
@endphp

<span class="inline-flex items-center {{ $class }}" style="gap: 12px;">
    <img src="{{ asset('media/brand/start-emotion-symbol.png') }}"
         alt=""
         width="1319"
         height="1192"
         loading="eager"
         decoding="async"
         style="width: {{ $config['symbol'] }}px; height: auto; flex: 0 0 auto;">
    <span class="font-sans font-semibold text-white leading-none tracking-tight" style="font-size: {{ $config['text'] }};">
        Start-Emotion
    </span>
</span>