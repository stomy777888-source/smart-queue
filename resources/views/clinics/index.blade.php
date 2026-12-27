<x-layout :title="__('ui.choose_clinic')" live="all" delay="1500" class="home" style="--lines: {{ $clinics->count() }}">
    <header class="home-head">
        {{-- The coloured lines on a hospital floor: each one leads to a clinic below --}}
        @foreach ($clinics as $line => $clinic)
            <i class="line" style="--line: {{ $line }}; --color: {{ $clinic->color }}"></i>
        @endforeach

        <div class="top">
            <span>{{ __('ui.hospital') }}</span>
            <x-languages />
        </div>
        <h1>{{ __('ui.choose_clinic') }}</h1>

        @if (session('notice'))
            <p class="notice" role="status">{{ session('notice') }}</p>
        @endif
    </header>

    <main>
        <ul class="clinics" id="clinics" data-live>
            @foreach ($clinics as $row => $clinic)
                <li style="--color: {{ $clinic->color }}">
                    @foreach ($clinics->slice($row + 1) as $line => $next)
                        <i class="line" style="--line: {{ $line }}; --color: {{ $next->color }}"></i>
                    @endforeach
                    <i class="turn" style="--line: {{ $row }}"></i>

                    @if ($mine->has($clinic->id))
                        <a class="clinic" href="{{ route('tickets.show', $mine[$clinic->id]) }}">
                            <strong>{{ $clinic->name }}</strong>
                            <small>{{ $clinic->location }}</small>
                            <span class="mine">{{ __('ui.your_number') }} <b>{{ $mine[$clinic->id]->label }}</b></span>
                        </a>
                    @else
                        <form method="post" action="{{ route('tickets.store', $clinic) }}">
                            @csrf
                            <button class="clinic" @disabled(! $clinic->is_open)>
                                <strong>{{ $clinic->name }}</strong>
                                <small>{{ $clinic->location }}</small>
                                @if ($clinic->is_open)
                                    <small>{{ trans_choice('ui.waiting', $clinic->waiting_count) }}</small>
                                    <span class="side">
                                        <span class="take">{{ __('ui.take') }}</span>
                                        @if (($minutes = $clinic->expectedWait($clinic->waiting_count)) !== null)
                                            <small>{{ trans_choice('ui.wait', $minutes) }}</small>
                                        @endif
                                    </span>
                                @else
                                    <span class="closed">{{ __('ui.closed') }}</span>
                                @endif
                            </button>
                        </form>
                    @endif
                </li>
            @endforeach
        </ul>
    </main>
</x-layout>
