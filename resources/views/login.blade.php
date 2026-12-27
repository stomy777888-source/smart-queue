<x-layout :title="__('staff.login')" class="login">
    <main>
        <div class="top">
            <span>{{ __('ui.hospital') }}</span>
            <x-languages :only="config('hospital.staff_languages')" />
        </div>
        <h1>{{ __('staff.login') }}</h1>

        <form method="post" action="{{ route('login') }}">
            @csrf
            @error('email')
                <p class="wrong" role="alert">{{ $message }}</p>
            @enderror

            <label for="email">{{ __('staff.email') }}</label>
            <input id="email" name="email" type="email" dir="ltr" value="{{ old('email') }}" autocomplete="username" required autofocus>

            <label for="password">{{ __('staff.password') }}</label>
            <input id="password" name="password" type="password" dir="ltr" autocomplete="current-password" required>

            <button>{{ __('staff.enter') }}</button>
        </form>

        @if ($demo->isNotEmpty())
            <section class="demo">
                <h2>{{ __('staff.demo') }}</h2>
                @foreach ($demo as $employee)
                    <form method="post" action="{{ route('login') }}" style="--color: {{ $employee->clinic->color ?? '#16222e' }}">
                        @csrf
                        <input type="hidden" name="email" value="{{ $employee->email }}">
                        <input type="hidden" name="password" value="password">
                        @if ($employee->isManager())
                            <button>{{ __('staff.manager') }} <span>{{ __('staff.statistics') }}</span></button>
                        @else
                            <button>{{ $employee->clinic->name }} <span>{{ __('staff.room', ['room' => $employee->room]) }}</span></button>
                        @endif
                    </form>
                @endforeach
            </section>
        @endif
    </main>
</x-layout>
