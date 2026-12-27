@props(['title', 'live' => null, 'delay' => 0, 'script' => null])

{{-- live: the clinic this page follows, or "all". delay: up to how many milliseconds it may wait before it asks for news. --}}

<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ __('ui.direction') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ __('ui.hospital') }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    @if ($live)
        <meta name="live" content="{{ json_encode(['key' => config('broadcasting.connections.reverb.key')] + config('reverb.browser')) }}">
        @if (config('broadcasting.default') === 'reverb')
            <script defer src="{{ asset('js/pusher.min.js') }}"></script>
        @endif
        <script type="module" src="{{ asset('js/live.js') }}"></script>
    @endif
    @if ($script)
        <script type="module" src="{{ asset("js/{$script}.js") }}"></script>
    @endif
    {{ $head ?? '' }}
</head>
<body {{ $attributes }} @if ($live) data-clinics="{{ $live }}" data-delay="{{ $delay }}" @endif>
    {{ $slot }}
</body>
</html>
