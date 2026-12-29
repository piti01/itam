@extends('layouts.app')

@section('title', __('asset.index_title'))

@section('actions')
    @can('create', \App\Models\Asset::class)
        <a href="{{ route('assets.create') }}" class="btn btn-primary">{{ __('asset.new') }}</a>
    @endcan
@endsection

@section('content')
    <form method="GET" action="{{ route('assets.index') }}" class="toolbar">
        <input type="search" name="q" aria-label="{{ __('common.search') }}" value="{{ $filters['q'] ?? '' }}" class="search"
               placeholder="{{ __('asset.search_placeholder') }}">
        <select name="status" aria-label="{{ __('common.status') }}" data-autosubmit>
            <option value="">{{ __('asset.all_statuses') }}</option>
            @foreach ($statuses as $key => $cfg)
                <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ __('status.'.$key) }}</option>
            @endforeach
        </select>
        <select name="category" aria-label="{{ __('common.category') }}" data-autosubmit>
            <option value="">{{ __('asset.all_categories') }}</option>
            @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected((string)($filters['category'] ?? '') === (string)$cat->id)>{{ $cat->name }}</option>
            @endforeach
        </select>
        <select name="age" aria-label="{{ __('asset.age') }}" data-autosubmit>
            <option value="">{{ __('asset.any_age') }}</option>
            @foreach ($ageFilters as $years)
                <option value="{{ $years }}" @selected((string)($filters['age'] ?? '') === (string)$years)>{{ __('asset.older_than', ['years' => $years]) }}</option>
            @endforeach
        </select>
        <select name="support" aria-label="{{ __('asset.support') }}" data-autosubmit>
            <option value="">{{ __('asset.support_all') }}</option>
            <option value="expiring" @selected(($filters['support'] ?? '') === 'expiring')>{{ __('asset.support_expiring') }}</option>
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('common.filter') }}</button>
        @if (array_filter($filters))
            <a href="{{ route('assets.index') }}" class="btn btn-ghost">{{ __('common.reset') }}</a>
        @endif
    </form>

    <div class="card">
        <div class="card-body" style="padding:0">
            @if ($assets->isEmpty())
                <div class="empty-state"><p>{{ __('asset.none_found') }}</p></div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>{{ __('asset.tag') }}</th>
                                <th>{{ __('asset.label') }}</th>
                                <th>{{ __('common.category') }}</th>
                                <th>{{ __('common.location') }}</th>
                                @if(auth()->user()->isAdmin())<th>{{ __('common.tenant') }}</th>@endif
                                <th>Support</th>
                                <th>{{ __('common.status') }}</th>
                                <th><span class="visually-hidden">{{ __('common.actions') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assets as $asset)
                                <tr data-href="{{ route('assets.show', $asset) }}" style="cursor:pointer">
                                    <td class="asset-tag">{{ $asset->asset_tag }}</td>
                                    <td>
                                        <a class="row-title fw-500" href="{{ route('assets.show', $asset) }}">{{ $asset->name }}</a>
                                        @if($asset->manufacturer || $asset->model)
                                            <div class="muted" style="font-size:.8rem">{{ trim($asset->manufacturer.' '.$asset->model) }}</div>
                                        @endif
                                    </td>
                                    <td>{{ $asset->category?->name ?? '—' }}</td>
                                    <td>{{ $asset->location?->name ?? '—' }}</td>
                                    @if(auth()->user()->isAdmin())<td>{{ $asset->tenant?->name ?? '—' }}</td>@endif
                                    <td>
                                        @php($s = $asset->supportState())
                                        @if($s === 'expired')
                                            <span class="badge badge-danger">{{ __('asset.support_expired') }}</span>
                                        @elseif($s === 'soon')
                                            <span class="badge badge-warn">{{ __('asset.support_soon') }}</span>
                                        @elseif($s === 'active')
                                            <span class="badge badge-green">{{ __('asset.support_active') }}</span>
                                        @else
                                            <span class="muted">—</span>
                                        @endif
                                    </td>
                                    <td><span class="badge {{ $asset->statusBadge() }}">{{ $asset->statusLabel() }}</span></td>
                                    <td class="nowrap">
                                        @can('update', $asset)
                                            <a href="{{ route('assets.edit', $asset) }}" class="btn btn-ghost btn-sm">{{ __('common.edit') }}</a>
                                        @endcan
                                    </td>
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
