@extends('layouts.app')

@php($editing = $location->exists)
@section('title', $editing ? __('catalog.location_edit') : __('catalog.location_new'))

@section('content')
    <form method="POST" action="{{ $editing ? route('locations.update', $location) : route('locations.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2>{{ $editing ? __('catalog.location_edit') : __('catalog.location_create') }}</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    @include('assets::partials.owner-field', ['record' => $location, 'editing' => $editing, 'tenants' => $tenants])
                    <div class="field">
                        <label for="name">{{ __('common.name') }} <span class="req">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $location->name) }}" required maxlength="160"
                               class="{{ $errors->has('name') ? 'is-invalid' : '' }}">
                        @error('name')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field full">
                        <label for="address">{{ __('common.address') }}</label>
                        <input type="text" name="address" id="address" value="{{ old('address', $location->address) }}" maxlength="255">
                    </div>
                </div>
                <div class="btn-row mt">
                    <button class="btn btn-primary">{{ __('common.save') }}</button>
                    <a href="{{ route('locations.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
                </div>
            </div>
        </div>
    </form>

    @if ($editing)
        <div class="card">
            <div class="card-header"><h3>{{ __('catalog.location_delete') }}</h3></div>
            <div class="card-body">
                <p class="muted mt-0">{{ __('catalog.location_delete_hint') }}</p>
                <form method="POST" action="{{ route('locations.destroy', $location) }}"
                      data-confirm="{{ __('catalog.delete_confirm', ['name' => $location->name]) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger">{{ __('catalog.location_delete') }}</button>
                </form>
            </div>
        </div>
    @endif
@endsection
