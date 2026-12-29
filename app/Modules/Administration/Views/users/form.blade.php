@extends('layouts.app')

@php($editing = $user->exists)
@section('title', $editing ? __('user.edit') : __('user.new'))

@section('content')
    <form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2>{{ $editing ? __('user.edit') : __('user.create') }}</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="name">{{ __('common.name') }} <span class="req">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" required maxlength="160"
                               class="{{ $errors->has('name') ? 'is-invalid' : '' }}">
                        @error('name')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="email">{{ __('common.email') }} <span class="req">*</span></label>
                        <input type="email" name="email" id="email" value="{{ old('email', $user->email) }}" required maxlength="200"
                               autocomplete="off" class="{{ $errors->has('email') ? 'is-invalid' : '' }}">
                        @error('email')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="role">{{ __('user.role') }} <span class="req">*</span></label>
                        <select name="role" id="role" required>
                            <option value="customer" @selected(old('role', $user->role) === 'customer')>{{ __('user.role_customer_option') }}</option>
                            <option value="tenant_admin" @selected(old('role', $user->role) === 'tenant_admin')>{{ __('user.role_tenant_admin_option') }}</option>
                            <option value="admin" @selected(old('role', $user->role) === 'admin')>{{ __('user.role_admin_option') }}</option>
                        </select>
                    </div>
                    <div class="field" id="tenant-field">
                        <label for="tenant_id">{{ __('common.tenant') }} <span class="req">*</span></label>
                        <select name="tenant_id" id="tenant_id" class="{{ $errors->has('tenant_id') ? 'is-invalid' : '' }}">
                            <option value="">{{ __('common.choose') }}</option>
                            @foreach ($tenants as $tenant)
                                <option value="{{ $tenant->id }}" @selected((string)old('tenant_id', $user->tenant_id) === (string)$tenant->id)>{{ $tenant->name }}</option>
                            @endforeach
                        </select>
                        <span class="hint">{{ __('user.tenant_hint') }}</span>
                        @error('tenant_id')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="password">{{ __('user.password') }} {{ $editing ? '' : '*' }}</label>
                        <input type="password" name="password" id="password" autocomplete="new-password"
                               class="{{ $errors->has('password') ? 'is-invalid' : '' }}">
                        <span class="hint">{{ $editing ? __('user.password_hint_edit') : __('user.password_hint_new') }}</span>
                        @error('password')<span class="error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="password_confirmation">{{ __('user.password_repeat') }}</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" autocomplete="new-password">
                    </div>
                </div>

                <div id="permission-field" class="field mt" role="group" aria-labelledby="permission-label">
                    <span class="field-label" id="permission-label">{{ __('user.permissions') }}</span>
                    <span class="hint">{{ __('user.permissions_hint') }}</span>
                    @foreach (\App\Models\User::PERMISSIONS as $key => $caption)
                        <label style="display:flex;align-items:center;gap:.5rem;font-weight:400;margin-top:.45rem">
                            <input type="checkbox" name="{{ $key }}" value="1" style="width:auto"
                                   @checked(old($key, $user->$key ?? false))> {{ __($caption) }}
                        </label>
                    @endforeach
                </div>

            </div>
            <div class="form-actions">
                <button class="btn btn-primary">{{ __('common.save') }}</button>
                <a href="{{ route('users.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
            </div>
        </div>
    </form>

    @if ($editing && ! $user->is(auth()->user()))
        <div class="card">
            <div class="card-header"><h3>{{ __('user.delete_title') }}</h3></div>
            <div class="card-body">
                <p class="muted" style="margin-top:0">{{ __('user.delete_hint') }}</p>
                <form method="POST" action="{{ route('users.destroy', $user) }}"
                      data-confirm="{{ __('user.delete_confirm', ['name' => $user->name]) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger">{{ __('user.delete_title') }}</button>
                </form>
            </div>
        </div>
    @endif

    @push('scripts')
    <script @cspNonce>
        function toggleRoleFields() {
            var role = document.getElementById('role').value;
            // Globale Admins haben keinen Mandanten; Einzelrechte gelten nur für Kunden.
            document.getElementById('tenant-field').style.display = role === 'admin' ? 'none' : '';
            document.getElementById('permission-field').style.display = role === 'customer' ? '' : 'none';
        }
        document.getElementById('role').addEventListener('change', toggleRoleFields);
        document.addEventListener('DOMContentLoaded', toggleRoleFields);
    </script>
    @endpush
@endsection
