<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $page->title }} · {{ config('assetmanagement.app_title') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="background:var(--bg)">
    <main style="max-width:52rem;margin:0 auto;padding:2rem 1.25rem">
        <div class="card">
            <div class="card-header"><h1 style="font-size:1.25rem;margin:0">{{ $page->title }}</h1></div>
            <div class="card-body">
                {{-- Inhalt wurde beim Speichern gefiltert (App\Support\HtmlSanitizer). --}}
                <div class="legal-text">{!! $page->content !!}</div>
            </div>
        </div>

        <p class="mt">
            @foreach ($otherPages as $other)
                <a href="{{ $other->url() }}">{{ $other->title }}</a> ·
            @endforeach
            <a href="{{ route('login') }}">{{ __('legal.to_login') }}</a>
        </p>
    </main>
</body>
</html>
