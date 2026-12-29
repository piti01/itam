@extends('layouts.app')

@section('title', __('dashboard.title'))

@section('actions')
    @can('create', \App\Models\Asset::class)
        <a href="{{ route('assets.create') }}" class="btn btn-primary">{{ __('asset.new') }}</a>
    @endcan
@endsection

@section('content')
    <div class="grid cols-4 mb">
        <div class="stat">
            <div class="label">{{ __('dashboard.total_devices') }}</div>
            <div class="value">{{ number_format($stats['assets'], 0, ',', '.') }}</div>
            <div class="meta">{{ __('dashboard.in_inventory') }}</div>
        </div>
        <div class="stat">
            <div class="label">{{ __('dashboard.in_use') }}</div>
            <div class="value">{{ number_format($stats['in_use'], 0, ',', '.') }}</div>
            <div class="meta">{{ __('dashboard.actively_used') }}</div>
        </div>
        <div class="stat">
            <div class="label">{{ __('dashboard.in_repair') }}</div>
            <div class="value">{{ number_format($stats['repair'], 0, ',', '.') }}</div>
            <div class="meta">{{ __('dashboard.being_worked') }}</div>
        </div>
        <a class="stat" href="{{ route('support.index') }}" style="text-decoration:none">
            <div class="label">{{ __('dashboard.support_expiring') }}</div>
            <div class="value {{ $stats['support_expiring'] ? 'accent' : '' }}">{{ number_format($stats['support_expiring'], 0, ',', '.') }}</div>
            <div class="meta">{{ __('dashboard.next_days', ['days' => config('assetmanagement.support_warning_days')]) }}</div>
        </a>
    </div>

    @if ($adminStats)
        <div class="grid cols-2 mb">
            <div class="stat">
                <div class="label">{{ __('dashboard.tenants') }}</div>
                <div class="value">{{ $adminStats['tenants'] }}</div>
            </div>
            <div class="stat">
                <div class="label">{{ __('dashboard.user_accounts') }}</div>
                <div class="value">{{ $adminStats['users'] }}</div>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h2>{{ __('dashboard.recent_devices') }}</h2>
            <div class="spacer"></div>
            <a href="{{ route('assets.index') }}" class="btn btn-secondary btn-sm">{{ __('dashboard.all_devices') }}</a>
        </div>
        <div class="card-body" style="padding:0">
            @if ($recentAssets->isEmpty())
                <div class="empty-state">
                    <p>{{ __('dashboard.no_devices') }}</p>
                    @can('create', \App\Models\Asset::class)
                        <a href="{{ route('assets.create') }}" class="btn btn-primary">{{ __('dashboard.first_device') }}</a>
                    @endcan
                </div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>{{ __('asset.tag') }}</th>
                                <th>{{ __('asset.label') }}</th>
                                <th>{{ __('common.category') }}</th>
                                @if(auth()->user()->isAdmin())<th>{{ __('common.tenant') }}</th>@endif
                                <th>{{ __('common.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentAssets as $asset)
                                <tr data-href="{{ route('assets.show', $asset) }}" style="cursor:pointer">
                                    <td class="asset-tag">{{ $asset->asset_tag }}</td>
                                    <td><a class="row-title" href="{{ route('assets.show', $asset) }}">{{ $asset->name }}</a></td>
                                    <td>{{ $asset->category?->name ?? '—' }}</td>
                                    @if(auth()->user()->isAdmin())<td>{{ $asset->tenant?->name ?? '—' }}</td>@endif
                                    <td><span class="badge {{ $asset->statusBadge() }}">{{ $asset->statusLabel() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
