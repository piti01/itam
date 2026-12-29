@extends('layouts.app')

@section('title', __('user.index_title'))

@section('actions')
    <a href="{{ route('users.create') }}" class="btn btn-primary">{{ __('user.new') }}</a>
@endsection

@section('content')
    <div class="card">
        <div class="card-body" style="padding:0">
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>{{ __('common.name') }}</th><th>{{ __('common.email') }}</th><th>{{ __('user.role') }}</th><th>{{ __('common.tenant') }}</th></tr></thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr data-href="{{ route('users.edit', $user) }}" style="cursor:pointer">
                                <td><strong><a class="row-title" href="{{ route('users.edit', $user) }}">{{ $user->name }}</a></strong></td>
                                <td>{{ $user->email }}</td>
                                <td><span class="badge badge-gray">{{ $user->roleLabel() }}</span></td>
                                <td>{{ $user->tenant?->name ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    {{ $users->links() }}
@endsection
