<x-layout :title="__('demo.title')" script="demo" class="demo-page">
    <x-slot:head>
        {{-- The card that LinkedIn and WhatsApp show under the link --}}
        <meta property="og:title" content="{{ __('demo.title') }}">
        <meta property="og:description" content="{{ __('demo.about') }}">
        <meta property="og:image" content="{{ asset('demo-card.png') }}">
        <meta property="og:url" content="{{ route('demo') }}">
        <meta name="twitter:card" content="summary_large_image">
    </x-slot:head>

    <header>
        <div>
            <h1>{{ __('demo.title') }}</h1>
            <p>{{ __('demo.text') }}</p>
        </div>
        <nav>
            <a href="https://www.linkedin.com/in/sattam-alharbi">{{ __('demo.author') }}</a>
            <a href="https://github.com/stomy777888-source/smart-queue">{{ __('demo.code') }}</a>
            <x-languages :only="config('hospital.staff_languages')" />
        </nav>
    </header>

    <main>
        <section>
            <h2>{{ __('demo.phone') }}</h2>
            <div class="device phone"><iframe name="phone" title="{{ __('demo.phone') }}"></iframe></div>
            <form id="start" method="post" target="phone">@csrf</form>
        </section>

        <section>
            <h2><label for="employee">{{ __('demo.employee') }}</label></h2>
            <form method="post" action="{{ route('demo.employee') }}" target="desk">
                @csrf
                <select id="employee" name="employee" autocomplete="off">
                    @foreach ($employees as $employee)
                        <option value="{{ $employee->id }}" data-clinic="{{ $employee->clinic_id }}" data-color="{{ $employee->clinic->color ?? '#16222e' }}">
                            {{ $employee->clinic->name ?? __('staff.manager') }}
                        </option>
                    @endforeach
                </select>
            </form>
            <div class="device monitor"><iframe name="desk" title="{{ __('demo.employee') }}"></iframe></div>
        </section>

        <section>
            <h2>{{ __('demo.screen') }}</h2>
            <button id="sound" data-on="{{ __('demo.sound_on') }}">{{ __('ui.sound') }}</button>
            <div class="device television"><iframe name="screen" title="{{ __('demo.screen') }}" src="{{ route('screen') }}"></iframe></div>

            <aside>
                <div class="qr">{!! $qr !!}</div>
                <h2>{{ __('demo.own_phone') }}</h2>
                <p>{{ __('demo.own_phone_text') }}</p>
            </aside>
        </section>
    </main>
</x-layout>
