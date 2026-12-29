<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', __('label.index_title')) · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="background:#fff">
    <main class="print-page">
        <h1 class="visually-hidden no-print">@yield('title', __('label.index_title'))</h1>
        <div class="no-print" style="display:flex;gap:.6rem;align-items:center;margin-bottom:1rem">
            <button type="button" data-print class="btn btn-primary">{{ __('common.print') }}</button>
            <button type="button" data-history-back class="btn btn-ghost">{{ __('common.back') }}</button>
            <span class="muted">{{ __('label.print_tip') }}</span>
        </div>
        @yield('content')
    </main>
    <script src="{{ asset('js/app.js') }}" defer @integrity('js/app.js')></script>
</body>
</html>
