<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Übersicht') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}" @integrity('css/app.css')>
</head>
<body>
<div class="app" id="app">
    <div class="scrim" data-nav-close></div>

    <aside class="sidebar">
        <div class="brand">
            <div class="name">{{ config('assetmanagement.app_title') }}</div>
            @if (auth()->user()->tenant?->logoUrl())
                <div class="brand-logo">
                    <img src="{{ auth()->user()->tenant->logoUrl() }}" alt="{{ auth()->user()->tenant->name }}">
                </div>
            @endif
        </div>

        <nav class="nav">
            <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                {{ __('nav.overview') }}
            </a>

            @include('partials.nav')
        </nav>

        <div class="sidebar-footer">
            <div class="user">{{ auth()->user()->name }}</div>
            <div>{{ auth()->user()->roleLabel() }}@if(auth()->user()->tenant) · {{ auth()->user()->tenant->name }}@endif</div>
            <form method="POST" action="{{ route('logout') }}" class="mt">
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
            <button class="menu-toggle" type="button" data-nav-toggle aria-label="Menü">≡</button>
            <div class="page-title">@yield('title', 'Übersicht')</div>
            <div class="spacer"></div>
            @yield('actions')
        </header>

        <main class="content">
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
