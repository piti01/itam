@extends('layouts.app')

@section('title', __('catalog.locations'))

@section('actions')
    <a href="{{ route('locations.create') }}" class="btn btn-primary">{{ __('catalog.location_new') }}</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body p-0">
            @if ($locations->isEmpty())
                <div class="empty-state"><p>{{ __('catalog.location_none') }}</p></div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>{{ __('common.location') }}</th><th>{{ __('common.address') }}</th><th>{{ __('common.tenant') }}</th><th class="num">{{ __('common.devices') }}</th></tr></thead>
                        <tbody>
                            @foreach ($locations as $location)
                                @php($canEdit = auth()->user()->can('update', $location))
                                <tr @if ($canEdit) data-href="{{ route('locations.edit', $location) }}" class="row-link" @endif>
                                    <td>@if ($canEdit)<a class="row-title" href="{{ route('locations.edit', $location) }}">{{ $location->name }}</a>@else{{ $location->name }}@endif</td>
                                    <td class="muted">{{ $location->address ?: '—' }}</td>
                                    <td>
                                        @if ($location->isGlobal())
                                            <span class="badge badge-gray">{{ __('common.global') }}</span>
                                        @else
                                            {{ $location->tenant?->name ?? '—' }}
                                        @endif
                                    </td>
                                    <td class="num">{{ $location->assets_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    {{ $locations->links() }}
@endsection
