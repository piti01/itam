@extends('layouts.app')

@section('title', $tenant->name)

@section('actions')
    <a href="{{ route('tenants.edit', $tenant) }}" class="btn btn-primary">{{ __('common.edit') }}</a>
@endsection

@section('content')
    <div class="grid cols-2">
        <div class="card">
            <div class="card-header"><h2>{{ __('tenant.master_data') }}</h2></div>
            <div class="card-body">
                <dl class="dl">
                    <dt>{{ __('common.name') }}</dt><dd>{{ $tenant->name }}</dd>
                    <dt>{{ __('tenant.slug') }}</dt><dd>{{ $tenant->slug }}</dd>
                    <dt>{{ __('tenant.contact') }}</dt><dd>{{ $tenant->contact_name ?: '—' }}</dd>
                    <dt>{{ __('common.email') }}</dt><dd>{{ $tenant->contact_email ?: '—' }}</dd>
                    <dt>{{ __('common.phone') }}</dt><dd>{{ $tenant->phone ?: '—' }}</dd>
                    <dt>{{ __('common.status') }}</dt><dd>{{ $tenant->is_active ? __('common.active') : __('common.inactive') }}</dd>
                    <dt>{{ __('common.devices') }}</dt><dd>{{ $tenant->assets_count }}</dd>
                    <dt>{{ __('common.users') }}</dt><dd>{{ $tenant->users_count }}</dd>
                </dl>
                @if ($tenant->notes)
                    <h3 class="mt">{{ __('common.notes') }}</h3>
                    <p class="muted" style="white-space:pre-line">{{ $tenant->notes }}</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2>{{ __('tenant.users_of_tenant') }}</h2></div>
            <div class="card-body" style="padding:0">
                @if ($tenant->users->isEmpty())
                    <div class="empty-state" style="padding:1.5rem"><p class="muted">{{ __('tenant.no_users') }}</p>
                        <a href="{{ route('users.create') }}" class="btn btn-secondary btn-sm">{{ __('tenant.create_user') }}</a></div>
                @else
                    <table class="data">
                        <thead><tr><th>{{ __('common.name') }}</th><th>{{ __('common.email') }}</th><th>{{ __('user.role') }}</th></tr></thead>
                        <tbody>
                            @foreach ($tenant->users as $u)
                                <tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ $u->roleLabel() }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>

    <p class="mt"><a href="{{ route('tenants.index') }}">{{ __('tenant.back_to_list') }}</a></p>
@endsection
