{{--
    Eigene Fehlerseiten statt der mitgelieferten Standardseiten.

    Die Standardseiten des Frameworks sind an Aufmachung und Wortlaut
    eindeutig wiederzuerkennen und verraten damit, worauf die Anwendung
    aufsetzt. Diese Seite nennt nur den Statuscode und einen neutralen
    Hinweistext.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('code') · {{ config('assetmanagement.app_title') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="background:var(--bg)">
    <main style="max-width:32rem;margin:0 auto;padding:4rem 1.25rem">
        <div class="card">
            <div class="card-body" style="text-align:center">
                <h1 style="font-size:2.5rem;font-weight:700;margin:0 0 .25rem">@yield('code')</h1>
                <p style="margin:0 0 1.5rem">@yield('message')</p>
                <a href="{{ url('/') }}" class="btn btn-primary">{{ __('errors.home') }}</a>
            </div>
        </div>
    </main>
</body>
</html>
