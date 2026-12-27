<x-layout :title="__('ui.poster_title')" class="poster" style="--lines: {{ $colors->count() }}">
    <div class="screen-only">
        <p>{{ __('ui.same_wifi') }}</p>
        <button onclick="print()">{{ __('ui.print') }}</button>
    </div>

    {{-- Paper cannot change its language, so every language is on it. The first one is the largest. --}}
    <main class="sheet" dir="rtl">
        @foreach ($colors as $line => $color)
            <i class="bend" style="--line: {{ $line }}; --color: {{ $color }}"></i>
        @endforeach

        @foreach (array_keys(config('hospital.languages')) as $language)
            <section lang="{{ $language }}" dir="{{ __('ui.direction', locale: $language) }}">
                @if ($loop->first)
                    <p>{{ __('ui.hospital', locale: $language) }}</p>
                @endif
                <h2>{{ __('ui.poster_title', locale: $language) }}</h2>
                <p>{{ __('ui.poster_text', locale: $language) }}</p>
            </section>

            @if ($loop->first)
                <div class="qr">{!! $qr !!}</div>
                <p class="url" dir="ltr">{{ $url }}</p>
            @endif
        @endforeach
    </main>
</x-layout>
