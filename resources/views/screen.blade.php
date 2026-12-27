{{-- Everyone reads this screen, so it is always in Arabic and English --}}
@php($text = fn (string $key, string $language) => __($key, locale: $language))

<x-layout :title="$text('ui.hospital', 'ar')" lang="ar" dir="rtl" @class(['screen', 'many' => $clinics->count() > 5]) style="--lines: {{ $clinics->count() }}">
    <x-slot:head>
        <meta http-equiv="refresh" content="5">
    </x-slot:head>

    @if ($latest)
        <section class="call" style="--color: {{ $latest->clinic->color }}">
            <p class="names">{{ $latest->clinic->nameIn('ar') }} <span lang="en" dir="ltr">{{ $latest->clinic->nameIn('en') }}</span></p>
            <p class="number">{{ $latest->label }}</p>
            <p class="to-door">
                <span>{{ $text('ui.room', 'ar') }} <small lang="en" dir="ltr">{{ $text('ui.room', 'en') }}</small></span>
                <b>{{ $latest->room }}</b>
            </p>
        </section>
    @else
        <section class="call idle">
            <p class="names">{{ $text('ui.poster_title', 'ar') }} <span lang="en" dir="ltr">{{ $text('ui.poster_title', 'en') }}</span></p>
            <div class="qr">{!! $qr !!}</div>
        </section>
    @endif

    <section class="board">
        <header>
            @foreach ($clinics as $line => $clinic)
                <i class="line" style="--line: {{ $line }}; --color: {{ $clinic->color }}"></i>
            @endforeach
            <p>{{ $text('ui.hospital', 'ar') }} <span lang="en" dir="ltr">{{ $text('ui.hospital', 'en') }}</span></p>
        </header>

        <ul>
            @foreach ($clinics as $row => $clinic)
                <li style="--color: {{ $clinic->color }}">
                    @foreach ($clinics->slice($row + 1) as $line => $next)
                        <i class="line" style="--line: {{ $line }}; --color: {{ $next->color }}"></i>
                    @endforeach
                    <i class="turn" style="--line: {{ $row }}"></i>

                    <p class="names">{{ $clinic->nameIn('ar') }} <span lang="en" dir="ltr">{{ $clinic->nameIn('en') }}</span></p>
                    <p class="rooms">
                        @foreach ($calls->get($clinic->id, []) as $ticket)
                            <span>{{ $ticket->label }} <b>{{ $ticket->room }}</b></span>
                        @endforeach
                    </p>
                </li>
            @endforeach
        </ul>
    </section>
</x-layout>
