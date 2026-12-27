<x-layout :title="$clinic->name" class="desk" style="--color: {{ $clinic->color }}">
    @if (! $current && $waiting->isEmpty())
        <x-slot:head>
            <meta http-equiv="refresh" content="5"> {{-- nothing to do yet: look for a new patient --}}
        </x-slot:head>
    @endif

    <header class="desk-head">
        <p><strong>{{ $clinic->name }}</strong> {{ __('staff.room', ['room' => $employee->room]) }}</p>
        <x-languages :only="config('hospital.staff_languages')" />
        <form method="post" action="{{ route('logout') }}">
            @csrf
            {{ $employee->name }}
            <button>{{ __('staff.logout') }}</button>
        </form>
    </header>

    <main>
        <section class="now">
            @if ($current)
                <h1>{{ __('staff.with_you') }}</h1>
                <p class="number">{{ $current->label }}</p>
                <p>{{ __('staff.called_at', ['time' => $current->last_call_at->translatedFormat('g:i a')]) }}</p>

                <form class="small" method="post">
                    @csrf
                    <input type="hidden" name="current" value="{{ $current->code }}">
                    <button formaction="{{ route('desk.again') }}">{{ __('staff.again') }}</button>
                    <button formaction="{{ route('desk.no-show') }}">{{ __('staff.no_show') }}</button>
                </form>
            @else
                <h1>{{ __('staff.nobody_with_you') }}</h1>
            @endif

            <form method="post" action="{{ route('desk.next') }}">
                @csrf
                {{-- The number on this page: a double click sends it twice, and the second one is ignored --}}
                <input type="hidden" name="current" value="{{ $current?->code }}">

                @if ($waiting->isNotEmpty())
                    <button class="next">{{ __('staff.next') }} <b>{{ $waiting->first()->label }}</b></button>
                @elseif ($current)
                    <button class="next">{{ __('staff.finish') }}</button>
                @else
                    <button class="next" disabled>{{ __('staff.nobody_waiting') }}</button>
                @endif
            </form>
        </section>

        <aside>
            <dl>
                <div><dt>{{ __('staff.waiting') }}</dt><dd>{{ $waiting->count() }}</dd></div>
                <div><dt>{{ __('staff.done') }}</dt><dd>{{ $done }}</dd></div>
            </dl>

            <ol class="line-up">
                @foreach ($waiting->take(8) as $ticket)
                    <li><bdi>{{ $ticket->label }}</bdi> {{ trans_choice('staff.minutes', (int) $ticket->created_at->diffInMinutes()) }}</li>
                @endforeach
                @if ($waiting->count() > 8)
                    <li class="rest" dir="ltr">+{{ $waiting->count() - 8 }}</li>
                @endif
            </ol>

            <form class="open" method="post" action="{{ route('desk.toggle') }}">
                @csrf
                <input type="hidden" name="open" value="{{ $clinic->is_open ? 0 : 1 }}">
                {{ $clinic->is_open ? __('staff.open') : __('staff.closed') }}
                <button>{{ $clinic->is_open ? __('staff.close_it') : __('staff.open_it') }}</button>
            </form>
        </aside>
    </main>
</x-layout>
