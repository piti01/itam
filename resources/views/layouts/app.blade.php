<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', __('dashboard.title')) · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}" @integrity('css/app.css')>
</head>
<body>
<a href="#inhalt" class="skip-link">{{ __('common.skip_to_content') }}</a>
<div class="app" id="app">
    <div class="scrim" data-nav-close></div>

    <aside class="sidebar" id="seitenmenue">
        <div class="brand">
            <div class="name">{{ config('assetmanagement.app_title') }}</div>
            @if (auth()->user()->tenant?->logoUrl())
                <div class="brand-logo">
                    <img src="{{ auth()->user()->tenant->logoUrl() }}" alt="{{ auth()->user()->tenant->name }}">
                </div>
            @endif
        </div>

        <nav class="nav" aria-label="{{ __('common.main_menu') }}">
            <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) class="active" aria-current="page" @endif>
                {{ __('nav.overview') }}
            </a>

            @include('partials.nav')
        </nav>

        <div class="sidebar-footer">
            <div class="user">{{ auth()->user()->name }}</div>
            <div>{{ auth()->user()->roleLabel() }}@if(auth()->user()->tenant) · {{ auth()->user()->tenant->name }}@endif</div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <a href="{{ route('settings.edit') }}" class="btn btn-ghost btn-sm btn-sidebar">{{ __('common.settings') }}</a>
                <button type="submit" class="btn btn-ghost btn-sm btn-sidebar">{{ __('common.logout') }}</button>
            </form>
            <p class="sidebar-legal">
                <a href="{{ route('legal.show', 'impressum') }}">{{ __('common.imprint') }}</a>
                <span aria-hidden="true">·</span>
                <a href="{{ route('legal.show', 'datenschutz') }}">{{ __('common.privacy_short') }}</a>
                <span aria-hidden="true">·</span>
                <a href="{{ route('docs.show') }}">{{ __('docs.link') }}</a>
            </p>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="menu-toggle" type="button" data-nav-toggle
                    aria-label="{{ __('common.menu') }}" aria-expanded="false" aria-controls="seitenmenue">≡</button>
            <h1 class="page-title">@yield('title', __('dashboard.title'))</h1>
            <div class="spacer"></div>
            @hasSection('actions')
                <div class="actions">@yield('actions')</div>
            @endif
        </header>

        <main class="content" id="inhalt" tabindex="-1">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@include('partials.cookie-notice')
<script src="{{ asset('js/app.js') }}" defer @integrity('js/app.js')></script>
@stack('scripts')
</body>
</html>
