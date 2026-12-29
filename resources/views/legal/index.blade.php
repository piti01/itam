@extends('layouts.app')

@section('title', __('legal.index_title'))

@section('content')
    <div class="card">
        <div class="card-body" style="padding:0">
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>{{ __('legal.page') }}</th>
                            <th>{{ __('legal.language') }}</th>
                            <th>{{ __('legal.public_url') }}</th>
                            <th>{{ __('legal.updated_at') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pages as $page)
                            <tr data-href="{{ route('legal.edit', $page) }}" style="cursor:pointer">
                                <td><strong><a class="row-title" href="{{ route('legal.edit', $page) }}">{{ $page->title }}</a></strong></td>
                                <td><span class="badge badge-gray">{{ $page->localeLabel() }}</span></td>
                                <td class="muted">{{ $page->url() }}</td>
                                <td class="muted nowrap">{{ $page->updated_at?->format('d.m.Y H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <p class="muted mt">{{ __('legal.missing_hint') }}</p>
@endsection
