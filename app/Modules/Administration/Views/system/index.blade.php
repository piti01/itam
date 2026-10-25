@extends('layouts.app')

@section('title', __('system.title'))

@section('content')
    @php($cron = 'php artisan schedule:run')
    <div class="card mb">
        <div class="card-header">
            <h2>{{ __('system.scheduler.heading') }}</h2>
        </div>
        <div class="card-body">
            <p class="muted">{{ __('system.scheduler.intro', ['command' => $cron]) }}</p>
            <dl class="dl">
                <dt>{{ __('common.status') }}</dt>
                <dd>
                    @if ($lastPulse === null)
                        <span class="badge badge-gray">{{ __('system.scheduler.never') }}</span>
                        <div class="muted">{{ __('system.scheduler.never_hint') }}</div>
                    @elseif ($schedulerActive)
                        <span class="badge badge-green">{{ __('system.scheduler.active') }}</span>
                        <div class="muted">{{ __('system.scheduler.active_hint', ['minutes' => $staleAfterMinutes]) }}</div>
                    @else
                        <span class="badge badge-danger">{{ __('system.scheduler.stale') }}</span>
                        <div class="muted">{{ __('system.scheduler.stale_hint', ['minutes' => $staleAfterMinutes, 'command' => $cron]) }}</div>
                    @endif
                </dd>

                <dt>{{ __('system.scheduler.last_pulse') }}</dt>
                <dd>
                    @if ($lastPulse === null)
                        —
                    @else
                        {{ $lastPulse->format('d.m.Y H:i') }}
                        <span class="muted">({{ $lastPulse->locale(app()->getLocale())->diffForHumans() }})</span>
                    @endif
                </dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2>{{ __('system.jobs.heading') }}</h2>
        </div>
        <div class="card-body card-body--flush">
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr>
                            <th>{{ __('system.jobs.task') }}</th>
                            <th>{{ __('system.jobs.command') }}</th>
                            <th>{{ __('system.jobs.last_run') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            <tr>
                                <td>{{ $task['label'] }}</td>
                                <td><code>{{ $task['command'] }}</code></td>
                                <td>
                                    @if ($task['last_run'] === null)
                                        <span class="muted">{{ __('system.jobs.never') }}</span>
                                    @else
                                        {{ $task['last_run']->format('d.m.Y H:i') }}
                                        <span class="muted">({{ $task['last_run']->locale(app()->getLocale())->diffForHumans() }})</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
