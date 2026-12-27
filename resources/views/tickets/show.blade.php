@php($clinic = $ticket->clinic)

<x-layout
    :title="$ticket->isCalled() ? __('ui.your_turn') : __('ui.ticket_title', ['number' => $ticket->label])"
    :live="$clinic->id"
    delay="800"
    script="ticket"
    @class([
        'ticket',
        'called' => $ticket->isCalled(),
        'over' => ! $ticket->isWaiting() && ! $ticket->isCalled(),
        'done' => $ticket->status === App\Enums\TicketStatus::Done,
    ])
    style="--color: {{ $clinic->color }}"
>
    <header class="ticket-head">
        <a href="{{ route('home') }}">{{ __('ui.all_clinics') }}</a>
        <x-languages />
    </header>

    <main id="ticket" data-live @if ($ticket->isCalled()) data-call="{{ $ticket->last_call_at->timestamp }}" @endif>
        <p class="where"><strong>{{ $clinic->name }}</strong> {{ $clinic->location }}</p>
        <h1 class="number">{{ $ticket->label }}</h1>

        @if ($ticket->isWaiting())
            {{-- The queue as a line: the patient, the people before them, then the clinic's door --}}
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
            @if (($minutes = $clinic->expectedWait($ahead)) !== null)
                <p class="expected">{{ __('ui.expected', ['time' => trans_choice('ui.wait', $minutes)]) }}</p>
            @endif
            <p class="time">{{ __('ui.taken_at', ['time' => $ticket->created_at->translatedFormat('g:i a')]) }}</p>

            <button class="alert" data-on="{{ __('ui.alert_on') }}">{{ __('ui.alert') }}</button>

            <details class="cancel">
                <summary>{{ __('ui.cancel_question') }}</summary>
                <form method="post" action="{{ route('tickets.destroy', $ticket) }}">
                    @csrf
                    @method('delete')
                    <p>{{ __('ui.cancel_warning') }}</p>
                    <button>{{ __('ui.cancel') }}</button>
                </form>
            </details>
        @elseif ($ticket->isCalled())
            <p class="ahead">{{ __('ui.your_turn') }}</p>
            <p class="go"><span>{{ __('ui.room') }}</span> <b>{{ $ticket->room }}</b></p>
        @else
            @php($reason = in_array($ticket->status->value, ['done', 'no_show']) ? $ticket->status->value : 'over')
            <p class="ahead">{{ __("ui.{$reason}_title") }}</p>
            <p class="time">{{ __("ui.{$reason}_text") }}</p>
            <a class="again" href="{{ route('home') }}">{{ __('ui.take') }}</a>
        @endif
    </main>
</x-layout>
