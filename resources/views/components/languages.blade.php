{{-- The other languages, each one written in its own way so its readers can find it --}}
<nav class="languages">
    @foreach (config('hospital.languages') as $code => $name)
        @if ($code !== app()->getLocale())
            <a href="{{ route('language', $code) }}" lang="{{ $code }}">{{ $name }}</a>
        @endif
    @endforeach
</nav>
