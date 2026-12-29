@extends('layouts.app')

@section('title', __('tenant.index_title'))

@section('actions')
    <a href="{{ route('tenants.create') }}" class="btn btn-primary">{{ __('tenant.new') }}</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body" style="padding:0">
            @if ($tenants->isEmpty())
                <div class="empty-state"><p>{{ __('tenant.none') }}</p>
                    <a href="{{ route('tenants.create') }}" class="btn btn-primary">{{ __('tenant.first') }}</a></div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>{{ __('common.name') }}</th><th>{{ __('tenant.contact') }}</th><th class="num">{{ __('common.users') }}</th><th class="num">{{ __('common.devices') }}</th><th>{{ __('common.status') }}</th></tr></thead>
                        <tbody>
                            @foreach ($tenants as $tenant)
                                <tr data-href="{{ route('tenants.show', $tenant) }}" style="cursor:pointer">
                                    <td><strong><a class="row-title" href="{{ route('tenants.show', $tenant) }}">{{ $tenant->name }}</a></strong><div class="muted" style="font-size:.8rem">{{ $tenant->slug }}</div></td>
                                    <td>{{ $tenant->contact_name ?: '—' }}<div class="muted" style="font-size:.8rem">{{ $tenant->contact_email }}</div></td>
                                    <td class="num">{{ $tenant->users_count }}</td>
                                    <td class="num">{{ $tenant->assets_count }}</td>
                                    <td>
                                        @if($tenant->is_active)
                                            <span class="badge badge-green">{{ __('common.active') }}</span>
                                        @else
                                            <span class="badge badge-gray">{{ __('common.inactive') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    {{ $tenants->links() }}
@endsection
