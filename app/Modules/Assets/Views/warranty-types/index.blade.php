@extends('layouts.app')

@section('title', __('catalog.warranty_types'))

@section('actions')
    <a href="{{ route('warranty-types.create') }}" class="btn btn-primary">{{ __('catalog.warranty_type_new') }}</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body p-0">
            @if ($warrantyTypes->isEmpty())
                <div class="empty-state">
                    <p>{{ __('catalog.warranty_type_none') }}</p>
                    <a href="{{ route('warranty-types.create') }}" class="btn btn-primary">{{ __('catalog.warranty_type_first') }}</a>
                </div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th>{{ __('common.name') }}</th>
                                <th>{{ __('support.description') }}</th>
                                <th class="num">{{ __('catalog.warranty_type_validity_col') }}</th>
                                <th>{{ __('common.tenant') }}</th>
                                <th class="num">{{ __('common.devices') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($warrantyTypes as $warrantyType)
                                @php($canEdit = auth()->user()->can('update', $warrantyType))
                                <tr @if ($canEdit) data-href="{{ route('warranty-types.edit', $warrantyType) }}" class="row-link" @endif>
                                    <td>@if ($canEdit)<a class="row-title" href="{{ route('warranty-types.edit', $warrantyType) }}">{{ $warrantyType->name }}</a>@else{{ $warrantyType->name }}@endif</td>
                                    <td class="muted">{{ $warrantyType->description ?: '—' }}</td>
                                    <td class="num">{{ $warrantyType->validity_months ? $warrantyType->validity_months.' '.__('catalog.months') : '—' }}</td>
                                    <td>
                                        @if ($warrantyType->isGlobal())
                                            <span class="badge badge-gray">{{ __('common.global') }}</span>
                                        @else
                                            {{ $warrantyType->tenant?->name ?? '—' }}
                                        @endif
                                    </td>
                                    <td class="num">{{ $warrantyType->assets_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    {{ $warrantyTypes->links() }}
@endsection
