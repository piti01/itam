@extends('layouts.app')

@php($editing = $category->exists)
@section('title', $editing ? __('catalog.category_edit') : __('catalog.category_new'))

@section('content')
    <form method="POST" action="{{ $editing ? route('categories.update', $category) : route('categories.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2>{{ $editing ? __('catalog.category_edit') : __('catalog.category_create') }}</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    @include('assets::partials.owner-field', ['record' => $category, 'editing' => $editing, 'tenants' => $tenants])
                    <div class="field">
                        <label for="type">{{ __('catalog.category_scope') }} <span class="req">*</span></label>
                        <select name="type" id="type" required class="{{ $errors->has('type') ? 'is-invalid' : '' }}">
                            @foreach (\App\Models\Category::TYPES as $type)
                                <option value="{{ $type }}" @selected(old('type', $category->type ?? 'hardware') === $type)>{{ __('catalog.scope_'.$type) }}</option>
                            @endforeach
                        </select>
                        <span class="hint">{{ __('catalog.category_scope_hint') }}</span>
                        @error('type')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field full">
                        <label for="name">{{ __('common.name') }} <span class="req">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $category->name) }}" required maxlength="120"
                               class="{{ $errors->has('name') ? 'is-invalid' : '' }}">
                        @error('name')<span class="error">{{ $message }}</span>@enderror
                    </div>
                </div>
                <div class="btn-row mt">
                    <button class="btn btn-primary">{{ __('common.save') }}</button>
                    <a href="{{ route('categories.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
                </div>
            </div>
        </div>
    </form>

    @if ($editing)
        <div class="card">
            <div class="card-header"><h3>{{ __('catalog.category_delete') }}</h3></div>
            <div class="card-body">
                <p class="muted mt-0">{{ __('catalog.category_delete_hint') }}</p>
                <form method="POST" action="{{ route('categories.destroy', $category) }}"
                      data-confirm="{{ __('catalog.delete_confirm', ['name' => $category->name]) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger">{{ __('catalog.category_delete') }}</button>
                </form>
            </div>
        </div>
    @endif
@endsection
