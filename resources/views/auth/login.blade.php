<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('auth_ui.sign_in') }} · {{ config('assetmanagement.app_title') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="auth-wrap">
    <div class="auth-card">
        <div class="auth-head">
            @if (($tenant ?? null)?->logoUrl())
                <div class="auth-logo"><img src="{{ $tenant->logoUrl() }}" alt="{{ $tenant->name }}"></div>
            @endif
            <h1>{{ config('assetmanagement.app_title') }}</h1>
            @if ($tenant ?? null)
                <p>{{ $tenant->name }}</p>
            @endif
        </div>
        <div class="auth-body">
            @if ($errors->any())
                <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ ($tenant ?? null) ? route('login.tenant.store', $tenant->slug) : route('login') }}">
                @csrf
                <div class="field">
                    <label for="email">{{ __('auth_ui.email') }}</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           required autofocus autocomplete="username" class="{{ $errors->has('email') ? 'is-invalid' : '' }}">
                </div>
                <div class="field">
                    <label for="password">{{ __('auth_ui.password') }}</label>
                    <input type="password" id="password" name="password" required autocomplete="current-password">
                </div>
                <label style="display:flex;align-items:center;gap:.5rem;font-size:.85rem;margin:.25rem 0 1rem">
                    <input type="checkbox" name="remember" value="1" style="width:auto"> {{ __('auth_ui.remember') }}
                </label>
                <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center">{{ __('auth_ui.sign_in') }}</button>
            </form>

            {{-- Sprachauswahl innerhalb der Box, unter dem Anmeldeknopf --}}
            <div class="auth-lang">
                @foreach (config('assetmanagement.locales') as $code => $caption)
                    <a href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}"
                       lang="{{ $code }}" hreflang="{{ $code }}" @if (app()->getLocale() === $code) class="is-current" aria-current="true" @endif>{{ $caption }}</a>
                    @if (! $loop->last)<span aria-hidden="true">·</span>@endif
                @endforeach
            </div>
        </div>
    </div>
    <p class="auth-legal">
        <a href="{{ route('legal.show', 'impressum') }}">{{ __('common.imprint') }}</a>
        <span aria-hidden="true">·</span>
        <a href="{{ route('legal.show', 'datenschutz') }}">{{ __('common.privacy') }}</a>
    </p>
</main>
@include('partials.cookie-notice')
</body>
</html>
