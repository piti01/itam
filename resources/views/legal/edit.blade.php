@extends('layouts.app')

@section('title', __('legal.edit_title_lang', ['title' => $page->title, 'language' => $page->localeLabel()]))

@section('actions')
    <a href="{{ $page->url() }}" class="btn btn-secondary">{{ __('legal.view_page') }}</a>
@endsection

@section('content')
    <form method="POST" action="{{ route('legal.update', $page) }}">
        @csrf @method('PUT')

        <div class="card">
            <div class="card-header">
                <h2>{{ $page->title }}</h2>
                <div class="spacer"></div>
                <span class="badge badge-gray">{{ $page->localeLabel() }}</span>
            </div>
            <div class="card-body">
                <div class="field">
                    <label for="title">{{ __('legal.heading') }} <span class="req">*</span></label>
                    <input type="text" name="title" id="title" value="{{ old('title', $page->title) }}"
                           required maxlength="160" class="{{ $errors->has('title') ? 'is-invalid' : '' }}">
                    @error('title')<span class="error">{{ $message }}</span>@enderror
                </div>

                <div class="field mt">
                    <label for="content">{{ __('legal.content') }}</label>
                    <textarea name="content" id="content" rows="24" style="font-family:var(--mono);font-size:.82rem"
                              class="{{ $errors->has('content') ? 'is-invalid' : '' }}">{{ old('content', $page->content) }}</textarea>
                    @error('content')<span class="error">{{ $message }}</span>@enderror
                </div>

                <div class="btn-row mt">
                    <button class="btn btn-primary">{{ __('common.save') }}</button>
                    <a href="{{ route('legal.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
                </div>
            </div>
        </div>
    </form>

    @if ($siblings->isNotEmpty())
        <div class="card">
            <div class="card-header"><h3>{{ __('legal.other_versions') }}</h3></div>
            <div class="card-body">
                <div class="btn-row">
                    @foreach ($siblings as $sibling)
                        <a href="{{ route('legal.edit', $sibling) }}" class="btn btn-secondary btn-sm">
                            {{ $sibling->localeLabel() }}
                        </a>
                    @endforeach
                </div>
                <p class="muted" style="margin:.8rem 0 0">{{ __('legal.missing_hint') }}</p>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header"><h3>{{ __('legal.allowed_title') }}</h3></div>
        <div class="card-body">
            <p class="muted" style="margin-top:0">
                Beim Speichern wird der Inhalt auf reine Textauszeichnung reduziert.
                Nicht erlaubte Auszeichnungen werden dabei stillschweigend entfernt –
                nach dem Speichern steht im Feld also der bereinigte Text.
            </p>
            <dl class="dl">
                <dt>{{ __('legal.allowed') }}</dt>
                <dd>
                    Absätze und Überschriften (<code>p</code>, <code>h1</code>–<code>h6</code>),
                    Listen (<code>ul</code>, <code>ol</code>, <code>li</code>),
                    Hervorhebungen (<code>strong</code>, <code>em</code>),
                    Tabellen (<code>table</code>, <code>tr</code>, <code>th</code>, <code>td</code>),
                    Verweise (<code>a href</code>), <code>br</code>, <code>hr</code>
                </dd>
                <dt>{{ __('legal.removed') }}</dt>
                <dd>
                    Skripte (<code>script</code>), Stilangaben (<code>style</code>, <code>style=</code>,
                    <code>class=</code>), Ereignis-Attribute (<code>onclick=</code> usw.),
                    eingebettete Inhalte (<code>iframe</code>, <code>object</code>),
                    Formulare und PHP-Blöcke
                </dd>
                <dt>{{ __('legal.links') }}</dt>
                <dd>Nur <code>http</code>, <code>https</code>, <code>mailto</code> und <code>tel</code></dd>
            </dl>
        </div>
    </div>
@endsection
