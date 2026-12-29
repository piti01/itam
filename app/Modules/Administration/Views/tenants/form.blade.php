@extends('layouts.app')

@php($editing = $tenant->exists)
@section('title', $editing ? __('tenant.edit') : __('tenant.new'))

@section('content')
    <form method="POST" action="{{ $editing ? route('tenants.update', $tenant) : route('tenants.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2>{{ $editing ? __('tenant.edit') : __('tenant.create') }}</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="name">{{ __('tenant.name') }} <span class="req">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $tenant->name) }}" required maxlength="160"
                               class="{{ $errors->has('name') ? 'is-invalid' : '' }}">
                        @error('name')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="owner_type">{{ __('tenant.owner_type') }}</label>
                        <select name="owner_type" id="owner_type" class="{{ $errors->has('owner_type') ? 'is-invalid' : '' }}">
                            <option value="company" @selected(old('owner_type', $tenant->owner_type ?? 'company') === 'company')>{{ __('tenant.owner_company') }}</option>
                            <option value="private" @selected(old('owner_type', $tenant->owner_type ?? 'company') === 'private')>{{ __('tenant.owner_private') }}</option>
                        </select>
                        @error('owner_type')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="slug">{{ __('tenant.slug') }}</label>
                        <input type="text" name="slug" id="slug" value="{{ old('slug', $tenant->slug) }}" maxlength="160"
                               placeholder="{{ __('tenant.slug_auto') }}" class="{{ $errors->has('slug') ? 'is-invalid' : '' }}">
                        @error('slug')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="asset_tag_prefix">{{ __('tenant.prefix') }}</label>
                        <input type="text" name="asset_tag_prefix" id="asset_tag_prefix"
                               value="{{ old('asset_tag_prefix', $tenant->asset_tag_prefix) }}" maxlength="12"
                               placeholder="{{ $editing ? '' : __('tenant.prefix_auto') }}"
                               style="text-transform:uppercase"
                               class="{{ $errors->has('asset_tag_prefix') ? 'is-invalid' : '' }}">
                        <span class="hint">{{ __('tenant.prefix_hint', ['example' => $tenant->asset_tag_prefix ?: 'KQTP']) }}</span>
                        @error('asset_tag_prefix')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="contact_name">{{ __('tenant.contact') }}</label>
                        <input type="text" name="contact_name" id="contact_name" value="{{ old('contact_name', $tenant->contact_name) }}" maxlength="160">
                    </div>
                    <div class="field">
                        <label for="contact_email">{{ __('common.email') }}</label>
                        <input type="email" name="contact_email" id="contact_email" value="{{ old('contact_email', $tenant->contact_email) }}" maxlength="200">
                    </div>
                    <div class="field">
                        <label for="phone">{{ __('common.phone') }}</label>
                        <input type="text" name="phone" id="phone" value="{{ old('phone', $tenant->phone) }}" maxlength="60">
                    </div>
                    <div class="field">
                        <span class="field-label">{{ __('common.status') }}</span>
                        <label style="display:flex;align-items:center;gap:.5rem;font-weight:400">
                            <input type="checkbox" name="is_active" value="1" style="width:auto" @checked(old('is_active', $tenant->is_active ?? true))> {{ __('common.active') }}
                        </label>
                    </div>
                    <div class="field full">
                        <label for="logo">{{ __('tenant.logo') }}</label>
                        @if ($tenant->logoUrl())
                            <div style="display:flex;align-items:center;gap:1rem;margin-bottom:.6rem">
                                <img src="{{ $tenant->logoUrl() }}" alt="Logo {{ $tenant->name }}"
                                     style="max-height:56px;max-width:200px;border:1px solid var(--line);padding:.3rem;background:#fff">
                                <label style="display:flex;align-items:center;gap:.5rem;font-weight:400">
                                    <input type="checkbox" name="remove_logo" value="1" style="width:auto"> {{ __('tenant.logo_remove') }}
                                </label>
                            </div>
                        @endif
                        <input type="file" name="logo" id="logo" accept="image/png,image/jpeg,image/webp"
                               class="{{ $errors->has('logo') ? 'is-invalid' : '' }}">
                        <span class="hint">
                            {{ __('tenant.logo_hint') }}
                            @if ($editing)
                                {{ __('tenant.login_page') }}:
                                <a href="{{ route('login.tenant', $tenant->slug) }}">{{ route('login.tenant', $tenant->slug) }}</a>
                            @endif
                        </span>
                        @error('logo')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field full">
                        <label for="notes">{{ __('common.notes') }}</label>
                        <textarea name="notes" id="notes" maxlength="5000">{{ old('notes', $tenant->notes) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="form-actions">
                <button class="btn btn-primary">{{ __('common.save') }}</button>
                <a href="{{ $editing ? route('tenants.show', $tenant) : route('tenants.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
            </div>
        </div>
    </form>

    @if ($editing)
        <div class="card">
            <div class="card-header"><h3>{{ __('tenant.delete_title') }}</h3></div>
            <div class="card-body">
                <p class="muted">{{ __('tenant.delete_hint') }}</p>
                <form method="POST" action="{{ route('tenants.destroy', $tenant) }}" data-confirm="{{ __('tenant.delete_confirm') }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger">{{ __('tenant.delete_title') }}</button>
                </form>
            </div>
        </div>
    @endif
@endsection
