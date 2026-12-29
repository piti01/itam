@extends('layouts.app')

@section('title', __('catalog.templates'))

@section('actions')
    <a href="{{ route('templates.create') }}" class="btn btn-primary">{{ __('catalog.template_new') }}</a>
@endsection

@section('content')
    <form method="GET" action="{{ route('templates.index') }}" class="toolbar">
        <input type="search" name="q" aria-label="{{ __('common.search') }}" value="{{ $filters['q'] ?? '' }}" class="search" placeholder="{{ __('catalog.template_search') }}">
        <select name="type" aria-label="{{ __('virtual.type') }}" data-autosubmit>
            <option value="">{{ __('catalog.all_types') }}</option>
            @foreach ($types as $key => $kind)
                <option value="{{ $key }}" @selected(($filters['type'] ?? '') === $key)>{{ \App\Models\AssetTemplate::labelForType($key) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-secondary">{{ __('common.search') }}</button>
        @if (array_filter($filters))
            <a href="{{ route('templates.index') }}" class="btn btn-ghost">{{ __('common.reset') }}</a>
        @endif
    </form>

    <div class="card">
        <div class="card-body p-0">
            @if ($templates->isEmpty())
                <div class="empty-state">
                    <p>{{ __('catalog.template_none') }}</p>
                    <a href="{{ route('templates.create') }}" class="btn btn-primary">{{ __('catalog.template_first') }}</a>
                </div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>{{ __('common.name') }}</th><th>{{ __('virtual.type') }}</th><th>{{ __('catalog.template_details') }}</th><th>{{ __('common.category') }}</th><th>{{ __('common.tenant') }}</th></tr></thead>
                        <tbody>
                            @foreach ($templates as $template)
                                @php($canEdit = auth()->user()->can('update', $template))
                                <tr @if ($canEdit) data-href="{{ route('templates.edit', $template) }}" class="row-link" @endif>
                                    <td>@if ($canEdit)<a class="row-title fw-500" href="{{ route('templates.edit', $template) }}">{{ $template->name }}</a>@else<span class="fw-500">{{ $template->name }}</span>@endif</td>
                                    <td><span class="badge badge-gray">{{ $template->typeLabel() }}</span></td>
                                    <td class="muted">
                                        @if ($template->isHardware())
                                            {{ trim($template->manufacturer.' '.$template->model) ?: '—' }}
                                        @else
                                            {{ trim($template->publisher.' '.$template->version) ?: '—' }}
                                        @endif
                                    </td>
                                    <td>{{ $template->category?->name ?? '—' }}</td>
                                    <td>
                                        @if ($template->isGlobal())
                                            <span class="badge badge-gray">{{ __('common.global') }}</span>
                                        @else
                                            {{ $template->tenant?->name ?? '—' }}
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
    {{ $templates->links() }}
@endsection
