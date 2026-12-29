@extends('layouts.app')

@section('title', __('catalog.categories'))

@section('actions')
    <a href="{{ route('categories.create') }}" class="btn btn-primary">{{ __('catalog.category_new') }}</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body p-0">
            @if ($categories->isEmpty())
                <div class="empty-state"><p>{{ __('catalog.category_none') }}</p></div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>{{ __('common.category') }}</th><th>{{ __('catalog.category_scope') }}</th><th>{{ __('common.tenant') }}</th><th class="num">{{ __('common.devices') }}</th></tr></thead>
                        <tbody>
                            @foreach ($categories as $category)
                                @php($canEdit = auth()->user()->can('update', $category))
                                <tr @if ($canEdit) data-href="{{ route('categories.edit', $category) }}" class="row-link" @endif>
                                    <td>@if ($canEdit)<a class="row-title" href="{{ route('categories.edit', $category) }}">{{ $category->name }}</a>@else{{ $category->name }}@endif</td>
                                    <td><span class="badge badge-gray">{{ $category->typeLabel() }}</span></td>
                                    <td>
                                        @if ($category->isGlobal())
                                            <span class="badge badge-gray">{{ __('common.global') }}</span>
                                        @else
                                            {{ $category->tenant?->name ?? '—' }}
                                        @endif
                                    </td>
                                    <td class="num">{{ $category->assets_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
    {{ $categories->links() }}
@endsection
