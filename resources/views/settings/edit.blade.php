@extends('layouts.app')

@section('title', __('settings.title'))

@section('content')
    <form method="POST" action="{{ route('settings.update') }}">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="form-section" role="group" aria-labelledby="teil-druck">
                <h2 id="teil-druck">{{ __('settings.label_printing') }}</h2>
                <div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="label_format">{{ __('settings.default_format') }}</label>
                            <select name="label_format" id="label_format" class="{{ $errors->has('label_format') ? 'is-invalid' : '' }}">
                                <option value="">{{ __('settings.system_default', ['value' => $formats[config('assetmanagement.default_label_format')]['label'] ?? '—']) }}</option>
                                @foreach ($formats as $key => $f)
                                    <option value="{{ $key }}" @selected(old('label_format', $user->label_format) === $key)>{{ $f['label'] }}</option>
                                @endforeach
                            </select>
                            @error('label_format')<span class="error">{{ $message }}</span>@enderror
                        </div>

                        <div class="field">
                            <label for="label_dpi">{{ __('settings.printer_dpi') }}</label>
                            <select name="label_dpi" id="label_dpi" class="{{ $errors->has('label_dpi') ? 'is-invalid' : '' }}">
                                <option value="">{{ __('settings.system_default', ['value' => config('assetmanagement.label_dpi').' dpi']) }}</option>
                                @foreach ($dpiOptions as $dpi => $caption)
                                    <option value="{{ $dpi }}" @selected((int) old('label_dpi', $user->label_dpi) === $dpi)>{{ $caption }}</option>
                                @endforeach
                            </select>
                            @error('label_dpi')<span class="error">{{ $message }}</span>@enderror
                        </div>
                    </div>

                    <p class="muted form-note">{{ __('settings.dpi_hint') }}</p>
                </div>
            </div>

            <div class="form-section" role="group" aria-labelledby="teil-geraete">
                <h2 id="teil-geraete">{{ __('settings.assets') }}</h2>
                <div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="default_asset_status">{{ __('settings.default_status') }}</label>
                            <select name="default_asset_status" id="default_asset_status" class="{{ $errors->has('default_asset_status') ? 'is-invalid' : '' }}">
                                <option value="">{{ __('settings.system_default', ['value' => __('status.'.config('assetmanagement.default_status'))]) }}</option>
                                @foreach ($statuses as $key => $cfg)
                                    <option value="{{ $key }}" @selected(old('default_asset_status', $user->default_asset_status) === $key)>{{ __('status.'.$key) }}</option>
                                @endforeach
                            </select>
                            <span class="hint">{{ __('settings.default_status_hint') }}</span>
                            @error('default_asset_status')<span class="error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
            </div>

            <div class="form-section" role="group" aria-labelledby="teil-anzeige">
                <h2 id="teil-anzeige">{{ __('settings.display') }}</h2>
                <div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="locale">{{ __('settings.language') }}</label>
                            <select name="locale" id="locale" class="{{ $errors->has('locale') ? 'is-invalid' : '' }}">
                                <option value="">{{ __('settings.language_auto') }}</option>
                                @foreach ($locales as $code => $caption)
                                    <option value="{{ $code }}" @selected(old('locale', $user->locale) === $code)>{{ $caption }}</option>
                                @endforeach
                            </select>
                            <span class="hint">{{ __('settings.language_hint') }}</span>
                            @error('locale')<span class="error">{{ $message }}</span>@enderror
                        </div>
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary">{{ __('common.save') }}</button>
            </div>
        </div>
    </form>

    <form method="POST" action="{{ route('settings.password') }}" data-pk-password-form>
        @csrf @method('PUT')

        <div class="card">
            <div class="card-header"><h2>{{ __('settings.password') }}</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="field full">
                        <label for="current_password">{{ __('settings.password_current') }} <span class="req">*</span></label>
                        <input type="password" name="current_password" id="current_password" required
                               autocomplete="current-password" class="{{ $errors->has('current_password') ? 'is-invalid' : '' }}">
                        @error('current_password')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="password">{{ __('settings.password_new') }} <span class="req">*</span></label>
                        <input type="password" name="password" id="password" required
                               autocomplete="new-password" class="{{ $errors->has('password') ? 'is-invalid' : '' }}">
                        @error('password')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="password_confirmation">{{ __('settings.password_repeat') }} <span class="req">*</span></label>
                        <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password">
                    </div>
                </div>

                <p class="muted form-note">{{ __('settings.password_rules') }}</p>
                @if(auth()->user()->cryptoKey()->exists())
                    <p class="form-note tight"><strong>{{ __('crypto.password_change_note') }}</strong></p>
                @endif
            </div>
            <div class="form-actions">
                <button class="btn btn-primary">{{ __('settings.password') }}</button>
            </div>
        </div>
    </form>

    @include('partials.crypto')
@endsection
