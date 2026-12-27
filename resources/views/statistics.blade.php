@php
    use Carbon\Carbon;

    $hourName = fn (int $hour) => Carbon::createFromTime($hour)->translatedFormat('g a');
    $dayName = fn (int $weekday) => Carbon::now()->startOfWeek(Carbon::SUNDAY)->addDays($weekday)->translatedFormat('l');
@endphp

<x-layout :title="__('staff.statistics')" class="statistics">
    <header class="desk-head">
        <p><strong>{{ __('staff.statistics') }}</strong> {{ __('ui.hospital') }}</p>
        <x-languages :only="config('hospital.staff_languages')" />
        <form method="post" action="{{ route('logout') }}">
            @csrf
            {{ auth()->user()->name }}
            <button>{{ __('staff.logout') }}</button>
        </form>
    </header>

    <main>
        <nav class="periods">
            @foreach ($periods as $period)
                <a href="{{ route('statistics', ['days' => $period]) }}" @if ($period === $days) aria-current="page" @endif>{{ __("staff.last.{$period}") }}</a>
            @endforeach
            @if (config('hospital.demo'))
                <span>{{ __('staff.made_up') }}</span>
            @endif
        </nav>

        @if ($wait === null)
            <p class="nothing">{{ __('staff.nothing') }}</p>
        @else
            <section class="figures">
                <div class="hero">
                    <h2>{{ __('staff.average_wait') }}</h2>
                    <p><b>{{ round($wait) }}</b> {{ trans_choice('staff.minute', round($wait)) }}</p>
                    @if ($waitBefore !== null)
                        @php($change = (int) (round($wait) - round($waitBefore)))
                        <small>{{ trans_choice($change > 0 ? 'staff.more' : 'staff.less', abs($change)) }}</small>
                    @endif
                </div>
                <div>
                    <h2>{{ __('staff.served') }}</h2>
                    <p><b>{{ number_format($endings['done']) }}</b></p>
                </div>
            </section>

            {{-- When is it crowded? One colour, darker for more patients --}}
            <section class="crowded">
                <h2>{{ __('staff.crowded') }}</h2>
                @foreach ($arrivals as $weekday => $row)
                    @if (($peak = $row->search($most)) !== false)
                        <p>{{ __('staff.busiest', [
                            'day' => $dayName($weekday),
                            'from' => $hourName($peak),
                            'to' => $hourName($peak + 1),
                            'patients' => trans_choice('staff.patients', round($most)),
                        ]) }}</p>
                        @break
                    @endif
                @endforeach

                <div class="scroll">
                    <table>
                        <thead>
                            <tr>
                                <td></td>
                                @foreach ($hours as $hour)
                                    <th scope="col">{{ $hourName($hour) }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($arrivals as $weekday => $row)
                                <tr>
                                    <th scope="row">{{ $dayName($weekday) }}</th>
                                    @foreach ($hours as $hour)
                                        @php($patients = $row[$hour] ?? 0)
                                        <td
                                            @class(['dark' => $patients > $most * .8, 'peak' => $patients === $most])
                                            style="--heat: {{ round($patients / $most, 2) }}"
                                            data-tip="{{ $dayName($weekday) }} {{ $hourName($hour) }}: {{ trans_choice('staff.patients', round($patients)) }}"
                                        ><span>{{ round($patients) }}</span></td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="key">
                    <span>{{ __('staff.quiet') }}</span> <i></i> <span>{{ __('staff.busy') }}</span>
                    <label><input type="checkbox"> {{ __('staff.show_numbers') }}</label>
                </div>
            </section>

            {{-- The clinics' lines again: a longer line is a longer wait --}}
            <section class="waits">
                <h2>{{ __('staff.wait_by_clinic') }}</h2>
                <ul>
                    @foreach ($clinics as $clinic)
                        <li style="--color: {{ $clinic->color }}; --length: {{ round($waits[$clinic->id] / $waits->max(), 3) }}">
                            <span>{{ $clinic->name }}</span>
                            <i></i>
                            <b>{{ round($waits[$clinic->id]) }} {{ trans_choice('staff.minute', round($waits[$clinic->id])) }}</b>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section class="endings">
                <h2>{{ __('staff.endings') }}</h2>
                <div class="whole" aria-hidden="true">
                    @foreach ($endings->filter() as $status => $total)
                        @php($share = $total / $endings->sum() * 100)
                        <i class="{{ $status }}" style="flex-grow: {{ $total }}" data-tip="{{ __("staff.ended.{$status}") }}: {{ number_format($total) }}">{{ $share >= 6 ? round($share).'%' : '' }}</i>
                    @endforeach
                </div>
                <ul>
                    @foreach ($endings as $status => $total)
                        <li class="{{ $status }}">{{ __("staff.ended.{$status}") }} <b>{{ number_format($total) }}</b></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </main>
</x-layout>
