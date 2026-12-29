@extends('layouts.app')

@section('title', __('support.overview_title'))

@section('content')
    <div class="grid cols-2 mb">
        <div class="stat">
            <div class="label">{{ __('support.expiring_soon') }}</div>
            <div class="value accent">{{ number_format($expiringSoon, 0, ',', '.') }}</div>
            <div class="meta">{{ __('support.within_days', ['days' => $warningDays]) }}</div>
        </div>
        <div class="stat">
            <div class="label">{{ __('support.retired') }}</div>
            <div class="value">{{ number_format($retiredCount, 0, ',', '.') }}</div>
            <div class="meta">{{ __('support.retired_meta') }}</div>
        </div>
    </div>

    <form method="GET" action="{{ route('support.index') }}" class="toolbar">
        <label for="filter" class="muted fs-sm">{{ __('support.filter_label') }}</label>
        <select name="filter" id="filter" data-autosubmit>
            <option value="all" @selected($filter === 'all')>{{ __('support.filter_all') }}</option>
            <option value="retired" @selected($filter === 'retired')>{{ __('support.filter_retired') }}</option>
            <option value="expired" @selected($filter === 'expired')>{{ __('support.filter_expired') }}</option>
            @foreach ($windows as $w)
                <option value="{{ $w }}" @selected($filter === (string) $w)>{{ __('support.filter_expiring', ['days' => $w]) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('common.filter') }}</button>
    </form>

    <div class="card">
        <div class="card-body p-0">
            @if ($assets->isEmpty())
                <div class="empty-state"><p>{{ __('support.none_found') }}</p></div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>{{ __('asset.tag') }}</th>
                                <th>{{ __('asset.label') }}</th>
                                <th>{{ __('common.category') }}</th>
                                @if(auth()->user()->isAdmin())<th>{{ __('common.tenant') }}</th>@endif
                                <th>{{ __('asset.warranty_until') }}</th>
                                <th>{{ __('common.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assets as $asset)
                                <tr data-href="{{ route('assets.show', $asset) }}" class="row-link">
                                    <td class="asset-tag">{{ $asset->asset_tag }}</td>
                                    <td><a class="row-title" href="{{ route('assets.show', $asset) }}">{{ $asset->name }}</a></td>
                                    <td>{{ $asset->category?->name ?? '—' }}</td>
                                    @if(auth()->user()->isAdmin())<td>{{ $asset->tenant?->name ?? '—' }}</td>@endif
                                    <td class="nowrap">
                                        @if($asset->supportEndsOn())
                                            {{ $asset->supportEndsOn()->format('d.m.Y') }}
                                            @if($asset->supportState() === 'expired')
                                                <div class="muted fs-sm">{{ __('support.expired_meta') }}</div>
                                            @endif
                                        @else — @endif
                                    </td>
                                    <td><span class="badge {{ $asset->statusBadge() }}">{{ $asset->statusLabel() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{ $assets->links() }}
@endsection
