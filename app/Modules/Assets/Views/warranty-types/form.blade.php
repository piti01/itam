@extends('layouts.app')

@php($editing = $warrantyType->exists)
@section('title', $editing ? __('catalog.warranty_type_edit') : __('catalog.warranty_type_new'))

@section('content')
    <form method="POST" action="{{ $editing ? route('warranty-types.update', $warrantyType) : route('warranty-types.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2>{{ $editing ? __('catalog.warranty_type_edit') : __('catalog.warranty_type_create') }}</h2></div>
            <div class="card-body">
                <p class="muted mt-0">{{ __('catalog.warranty_type_hint') }}</p>

                <div class="form-grid">
                    @include('assets::partials.owner-field', ['record' => $warrantyType, 'editing' => $editing, 'tenants' => $tenants])

                    <div class="field full">
                        <label for="name">{{ __('common.name') }} <span class="req">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $warrantyType->name) }}" required maxlength="160"
                               placeholder="{{ __('catalog.warranty_type_placeholder') }}"
                               class="{{ $errors->has('name') ? 'is-invalid' : '' }}">
                        @error('name')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field full">
                        <label for="description">{{ __('support.description') }}</label>
                        <input type="text" name="description" id="description" value="{{ old('description', $warrantyType->description) }}" maxlength="255"
                               placeholder="{{ __('catalog.warranty_type_desc_placeholder') }}"
                               class="{{ $errors->has('description') ? 'is-invalid' : '' }}">
                        @error('description')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="validity_months">{{ __('catalog.warranty_type_validity') }} <span class="req">*</span></label>
                        <input type="number" name="validity_months" id="validity_months" min="1" max="600" step="1" required
                               value="{{ old('validity_months', $warrantyType->validity_months) }}"
                               placeholder="{{ __('catalog.warranty_type_validity_placeholder') }}"
                               class="{{ $errors->has('validity_months') ? 'is-invalid' : '' }}">
                        <span class="hint">{{ __('catalog.warranty_type_validity_hint') }}</span>
                        @error('validity_months')<span class="error">{{ $message }}</span>@enderror
                    </div>
                </div>

                <div class="btn-row mt">
                    <button class="btn btn-primary">{{ __('common.save') }}</button>
                    <a href="{{ route('warranty-types.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
                </div>
            </div>
        </div>
    </form>

    @if ($editing)
        <div class="card">
            <div class="card-header"><h3>{{ __('catalog.warranty_type_delete') }}</h3></div>
            <div class="card-body">
                <p class="muted mt-0">{{ __('catalog.warranty_type_delete_hint') }}</p>
                <form method="POST" action="{{ route('warranty-types.destroy', $warrantyType) }}"
                      data-confirm="{{ __('catalog.delete_confirm', ['name' => $warrantyType->name]) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger">{{ __('catalog.warranty_type_delete') }}</button>
                </form>
            </div>
        </div>
    @endif
@endsection
