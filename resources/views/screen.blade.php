{{-- Everyone reads this screen, so it is always in Arabic and English --}}
@php($text = fn (string $key, string $language, array $with = []) => __($key, $with, $language))

<x-layout :title="$text('ui.hospital', 'ar')" live="all" script="screen" lang="ar" dir="rtl" class="tv">
    <div id="screen" data-live @class(['screen', 'many' => $clinics->count() > 5]) style="--lines: {{ $clinics->count() }}">
        {{-- One large panel for every patient who is called now. Only the newest is visible, and screen.js moves between them. --}}
        @forelse ($calls as $ticket)
            @php($words = ['letter' => $ticket->clinic->letter, 'number' => $ticket->number, 'room' => $ticket->room])
            <section
                class="call"
                style="--color: {{ $ticket->clinic->color }}"
                data-number="{{ $ticket->label }}"
                data-time="{{ $ticket->last_call_at->timestamp }}"
                data-ar="{{ $text('ui.announce', 'ar', $words) }}"
                data-en="{{ $text('ui.announce', 'en', $words) }}"
                @if (! $loop->first) hidden @endif
            >
                <p class="names">{{ $ticket->clinic->nameIn('ar') }} <span lang="en" dir="ltr">{{ $ticket->clinic->nameIn('en') }}</span></p>
                <p class="number">{{ $ticket->label }}</p>
                <p class="to-door">
                    <span>{{ $text('ui.room', 'ar') }} <small lang="en" dir="ltr">{{ $text('ui.room', 'en') }}</small></span>
                    <b>{{ $ticket->room }}</b>
                </p>
            </section>
        @empty
            <section class="call idle">
                <p class="names">{{ $text('ui.poster_title', 'ar') }} <span lang="en" dir="ltr">{{ $text('ui.poster_title', 'en') }}</span></p>
                <div class="qr">{!! $qr !!}</div>
            </section>
        @endforelse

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
                            @foreach ($calls->where('clinic_id', $clinic->id)->sortBy('room') as $ticket)
                                <span>{{ $ticket->label }} <b>{{ $ticket->room }}</b></span>
                            @endforeach
                        </p>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>

    <button class="sound">{{ $text('ui.sound', 'ar') }} <span lang="en" dir="ltr">{{ $text('ui.sound', 'en') }}</span></button>
    <p class="no-voice" hidden>{{ $text('ui.no_voice', 'ar') }}</p>
</x-layout>
