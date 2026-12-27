@php($clinic = $ticket->clinic)

<x-layout :title="__('ui.ticket_title', ['number' => $ticket->label])" @class(['ticket', 'over' => ! $ticket->isWaiting()]) style="--color: {{ $clinic->color }}">
    <header class="ticket-head">
        <a href="{{ route('home') }}">{{ __('ui.all_clinics') }}</a>
        <span>{{ config('hospital.name') }}</span>
    </header>

    <main>
        <p class="where"><strong>{{ $clinic->name }}</strong> {{ $clinic->location }}</p>
        <h1 class="number">{{ $ticket->label }}</h1>

        @if ($ticket->isWaiting())
            {{-- The queue as a line: the patient on the right, the clinic's door on the left --}}
            <div class="path" aria-hidden="true">
                <span class="me">{{ __('ui.you') }}</span>
                @for ($i = 0; $i < min($ahead, 8); $i++)
                    <i class="person"></i>
                @endfor
                @if ($ahead > 8)
                    <span class="more">+{{ $ahead - 8 }}</span>
                @endif
                <svg class="door" viewBox="0 0 24 32"><path d="M2 31V3a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v28M0 31h24"/><circle cx="7" cy="17" r="1.6"/></svg>
            </div>

            <p class="ahead">{{ trans_choice('ui.ahead', $ahead) }}</p>
            <p class="time">{{ __('ui.taken_at', ['time' => $ticket->created_at->translatedFormat('g:i a')]) }}</p>

            <details class="cancel">
                <summary>{{ __('ui.cancel_question') }}</summary>
                <form method="post" action="{{ route('tickets.destroy', $ticket) }}">
                    @csrf
                    @method('delete')
                    <p>{{ __('ui.cancel_warning') }}</p>
                    <button>{{ __('ui.cancel') }}</button>
                </form>
            </details>
        @else
            <p class="ahead">{{ __('ui.over_title') }}</p>
            <p class="time">{{ __('ui.over_text') }}</p>
            <a class="again" href="{{ route('home') }}">{{ __('ui.take') }}</a>
        @endif
    </main>
</x-layout>
