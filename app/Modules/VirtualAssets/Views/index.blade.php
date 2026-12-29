@extends('layouts.app')

@section('title', __('virtual.index_title'))

@section('actions')
    @can('create', \App\Models\VirtualAsset::class)
        <a href="{{ route('virtual-assets.create', array_filter(['type' => $filters['type'] ?? null])) }}" class="btn btn-primary">{{ __('virtual.new') }}</a>
    @endcan
@endsection

@section('content')
    <form method="GET" action="{{ route('virtual-assets.index') }}" class="toolbar">
        <input type="search" name="q" aria-label="{{ __('common.search') }}" value="{{ $filters['q'] ?? '' }}" class="search"
               placeholder="{{ __('virtual.search_placeholder') }}">
        <select name="type" aria-label="{{ __('virtual.type') }}" data-autosubmit>
            <option value="">{{ __('virtual.all_types') }}</option>
            @foreach ($types as $key => $cfg)
                <option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key)>{{ __('virtual.type_'.$key) }}</option>
            @endforeach
        </select>
        <select name="status" aria-label="{{ __('common.status') }}" data-autosubmit>
            <option value="">{{ __('virtual.all_statuses') }}</option>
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
        <select name="support" aria-label="{{ __('asset.support') }}" data-autosubmit>
            <option value="">{{ __('asset.support_all') }}</option>
            <option value="expiring" @selected(($filters['support'] ?? '') === 'expiring')>{{ __('virtual.support_expiring') }}</option>
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('common.filter') }}</button>
        @if (array_filter($filters))
            <a href="{{ route('virtual-assets.index') }}" class="btn btn-ghost">{{ __('common.reset') }}</a>
        @endif
    </form>

    <div class="card">
        <div class="card-body" style="padding:0">
            @if ($assets->isEmpty())
                <div class="empty-state"><p>{{ __('virtual.none_found') }}</p></div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>{{ __('asset.tag') }}</th>
                                <th>{{ __('virtual.name_field') }}</th>
                                <th>{{ __('virtual.type') }}</th>
                                <th>{{ __('common.category') }}</th>
                                @if(auth()->user()->isAdmin())<th>{{ __('common.tenant') }}</th>@endif
                                <th>{{ __('virtual.expiry') }}</th>
                                <th>{{ __('common.status') }}</th>
                                <th><span class="visually-hidden">{{ __('common.actions') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assets as $asset)
                                <tr data-href="{{ route('virtual-assets.show', $asset) }}" style="cursor:pointer">
                                    <td class="asset-tag">{{ $asset->asset_tag }}</td>
                                    <td>
                                        <a class="row-title fw-500" href="{{ route('virtual-assets.show', $asset) }}">{{ $asset->name }}</a>
                                        @if($asset->publisher || $asset->provider || $asset->version)
                                            <div class="muted" style="font-size:.8rem">{{ trim(($asset->publisher ?: $asset->provider).' '.$asset->version) }}</div>
                                        @endif
                                    </td>
                                    <td><span class="badge {{ $asset->typeBadge() }}">{{ $asset->typeLabel() }}</span></td>
                                    <td>{{ $asset->category?->name ?? '—' }}</td>
                                    @if(auth()->user()->isAdmin())<td>{{ $asset->tenant?->name ?? '—' }}</td>@endif
                                    <td>{{ $asset->expires_on?->format('d.m.Y') ?? '—' }}</td>
                                    <td><span class="badge {{ $asset->statusBadge() }}">{{ $asset->statusLabel() }}</span></td>
                                    <td class="nowrap">
                                        @can('update', $asset)
                                            <a href="{{ route('virtual-assets.edit', $asset) }}" class="btn btn-ghost btn-sm">{{ __('common.edit') }}</a>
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
