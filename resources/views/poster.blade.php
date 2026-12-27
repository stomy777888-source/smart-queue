<x-layout :title="__('ui.poster_title')" class="poster" style="--lines: {{ $colors->count() }}">
    <div class="screen-only">
        <p>{{ __('ui.same_wifi') }}</p>
        <button onclick="print()">{{ __('ui.print') }}</button>
    </div>

    <main class="sheet">
        @foreach ($colors as $line => $color)
            <i class="bend" style="--line: {{ $line }}; --color: {{ $color }}"></i>
        @endforeach

        <p class="hospital">{{ config('hospital.name') }}</p>
        <h1>{{ __('ui.poster_title') }}</h1>

        <div class="qr">{!! $qr !!}</div>
        <p class="url" dir="ltr">{{ $url }}</p>

        <ol>
            @foreach (__('ui.poster_steps') as $step)
                <li>{{ $step }}</li>
            @endforeach
        </ol>
    </main>
</x-layout>
