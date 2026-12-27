@props(['only' => null])

{{-- The other languages, each one written in its own way so its readers can find it --}}
<nav class="languages">
    @foreach (Arr::only(config('hospital.languages'), $only ?? array_keys(config('hospital.languages'))) as $code => $name)
        @if ($code !== app()->getLocale())
            <a href="{{ route('language', $code) }}" lang="{{ $code }}">{{ $name }}</a>
        @endif
    @endforeach
</nav>
