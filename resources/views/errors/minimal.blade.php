{{-- Laravel uses this one page for every error: 404, 419, 429, 500. The texts are in lang/ar.json, en.json and ur.json --}}
<x-layout :title="trim($__env->yieldContent('title'))" class="ticket problem">
    <main>
        <p class="number">@yield('code')</p>
        <h1 class="ahead">@yield('message')</h1>
        <a class="again" href="{{ url('/') }}">{{ __('ui.all_clinics') }}</a>
    </main>
</x-layout>
