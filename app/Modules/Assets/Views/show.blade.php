@extends('layouts.app')

@section('title', $asset->name)

@section('actions')
    @can('update', $asset)
        <a href="{{ route('assets.edit', $asset) }}" class="btn btn-primary">{{ __('common.edit') }}</a>
    @endcan
    @if (auth()->user()->can('create', App\Models\Asset::class) || auth()->user()->can('print-labels'))
    <div class="btn-group">
    @can('create', App\Models\Asset::class)
        <a href="{{ route('assets.create', ['from' => $asset->public_id]) }}" class="btn btn-secondary">{{ __('asset.duplicate') }}</a>
    @endcan
    @can('print-labels')
        <a href="{{ route('labels.single', $asset) }}" class="btn btn-secondary">{{ __('label.index_title') }}</a>
    @endcan
    </div>
    @endif
    @can('delete', $asset)
        <form method="POST" action="{{ route('assets.destroy', $asset) }}" class="actions-apart"
              data-confirm="{{ __('asset.delete_confirm', ['name' => $asset->name]) }}">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-danger">{{ __('common.delete') }}</button>
        </form>
    @endcan
@endsection

@php($isAdmin = auth()->user()->isAdmin())
@php($mayEditSupport = auth()->user()->mayManageSupport())
@php($supportState = $asset->supportState())

@section('content')
    <div class="grid cols-2">
        {{-- Linke Spalte: Stammdaten --}}
        <div>
            <div class="card">
                <div class="card-header">
                    <h2>{{ __('asset.details') }}</h2>
                    <div class="spacer"></div>
                    <span class="badge {{ $asset->statusBadge() }}">{{ $asset->statusLabel() }}</span>
                    @if($supportState === 'expired')
                        <span class="badge badge-danger">{{ __('asset.warranty_expired') }}</span>
                    @elseif($supportState === 'soon')
                        <span class="badge badge-warn">{{ __('asset.warranty_soon') }}</span>
                    @elseif($supportState === 'active')
                        <span class="badge badge-green">{{ __('asset.warranty_valid') }}</span>
                    @endif
                </div>
                <div class="card-body">
                    <dl class="dl">
                        <dt>{{ __('asset.tag') }}</dt><dd class="asset-tag">{{ $asset->asset_tag }}</dd>
                        <dt>{{ __('asset.label') }}</dt><dd>{{ $asset->name }}</dd>
                        <dt>{{ __('common.category') }}</dt><dd>{{ $asset->category?->name ?? '—' }}</dd>
                        <dt>{{ __('common.manufacturer') }}</dt><dd>{{ $asset->manufacturer ?: '—' }}</dd>
                        <dt>{{ __('common.model') }}</dt><dd>{{ $asset->model ?: '—' }}</dd>
                        <dt>{{ __('asset.serial') }}</dt><dd>{{ $asset->serial_number ?: '—' }}</dd>
                        <dt>{{ __('common.location') }}</dt><dd>{{ $asset->location?->name ?? '—' }}</dd>
                        <dt>{{ __('asset.assigned_to') }}</dt><dd>{{ $asset->assigned_to ?: '—' }}</dd>
                        @if($isAdmin)
                            <dt>{{ __('common.tenant') }}</dt><dd>{{ $asset->tenant?->name ?? '—' }}</dd>
                        @endif
                        <dt>{{ __('asset.purchase_date') }}</dt><dd>{{ $asset->purchase_date?->format('d.m.Y') ?? '—' }} @if($asset->ageInYears() !== null)<span class="muted">({{ __('asset.age_years', ['years' => $asset->ageInYears()]) }})</span>@endif</dd>
                        <dt>{{ __('asset.warranty_end') }}</dt>
                        <dd>
                            @if($asset->supportEndsOn())
                                {{ $asset->supportEndsOn()->format('d.m.Y') }}
                            @else — @endif
                        </dd>
                        <dt>{{ __('asset.warranty_type') }}</dt>
                        <dd>
                            @if ($asset->warrantyType)
                                {{ $asset->warrantyType->name }}
                                @if ($asset->warrantyType->description)
                                    <div class="muted">{{ $asset->warrantyType->description }}</div>
                                @endif
                            @else — @endif
                        </dd>
                    </dl>

                </div>
            </div>
        </div>

        {{-- Rechte Spalte: verknüpfte virtuelle Assets + Notizen --}}
        <div>
            @if(\Illuminate\Support\Facades\Route::has('virtual-assets.index'))
                <div class="card">
                    <div class="card-header"><h3>{{ __('virtual.linked_from_hardware') }}</h3></div>
                    <div class="card-body">
                        @if ($asset->virtualAssets->isEmpty())
                            <p class="muted" style="margin:0">{{ __('virtual.linked_from_hardware_none') }}</p>
                        @else
                            <ul class="plain-list">
                                @foreach ($asset->virtualAssets as $va)
                                    <li>
                                        <a href="{{ route('virtual-assets.show', $va) }}">
                                            <span class="badge {{ $va->typeBadge() }}">{{ $va->typeLabel() }}</span>
                                            <span class="asset-tag">{{ $va->asset_tag }}</span> — {{ $va->name }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header"><h3>{{ __('common.notes') }}</h3></div>
                <div class="card-body">
                    @can('update', $asset)
                        <form method="POST" action="{{ route('assets.notes', $asset) }}">
                            @csrf @method('PUT')
                            <div class="field">
                                <textarea name="notes" aria-label="{{ __('common.notes') }}" rows="10" maxlength="5000"
                                          placeholder="{{ __('asset.notes_placeholder') }}">{{ old('notes', $asset->notes) }}</textarea>
                            </div>
                            <div class="btn-row mt"><button class="btn btn-secondary btn-sm">{{ __('asset.notes_save') }}</button></div>
                        </form>
                    @else
                        @if ($asset->notes)
                            <p class="muted" style="margin:0;white-space:pre-line">{{ $asset->notes }}</p>
                        @else
                            <p class="muted" style="margin:0">{{ __('asset.notes_empty') }}</p>
                        @endif
                    @endcan
                </div>
            </div>
        </div>
    </div>

    {{-- Supporthistorie – sichtbar für alle, bearbeitbar mit Einzelrecht --}}
    <div class="card">
        <div class="card-header">
            <h2>{{ __('support.history') }}</h2>
            <span class="muted" style="font-size:.8rem">{{ __('support.entries', ['count' => $asset->supportEvents->count()]) }}</span>
        </div>
        <div class="card-body">
            @can('create', App\Models\SupportEvent::class)
                <form method="POST" action="{{ route('support-events.store', $asset) }}" class="inset mb">
                    @csrf
                    <div class="form-grid">
                        <div class="field">
                            <label for="event-occurred_on-new">{{ __('common.date') }} <span class="req">*</span></label>
                            <input type="date" name="occurred_on" id="event-occurred_on-new" value="{{ old('occurred_on', now()->format('Y-m-d')) }}" required>
                        </div>
                        <div class="field">
                            <label for="event-type-new">{{ __('support.type') }} <span class="req">*</span></label>
                            <select name="type" id="event-type-new" required>
                                @foreach ($supportTypes as $type)
                                    <option value="{{ $type }}" @selected(old('type') === $type)>{{ __('status.event_'.$type) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field full">
                            <label for="event-title-new">{{ __('support.title') }}</label>
                            <input type="text" name="title" id="event-title-new" value="{{ old('title') }}" maxlength="180" placeholder="{{ __('support.title_placeholder') }}">
                        </div>
                        <div class="field full">
                            <label for="event-description-new">{{ __('support.description') }}</label>
                            <textarea name="description" id="event-description-new" maxlength="5000">{{ old('description') }}</textarea>
                        </div>
                    </div>
                    <div class="btn-row mt"><button class="btn btn-secondary btn-sm">{{ __('support.add') }}</button></div>
                </form>
            @endcan

            @if ($asset->supportEvents->isEmpty())
                <p class="muted" style="margin:0">{{ __('support.none') }}</p>
            @else
                @if ($mayEditSupport)
                    <p class="muted mb" style="font-size:.8rem;margin-top:0">{{ __('support.edit_hint') }}</p>
                @endif

                {{--
                    Jeder Eintrag ist als Ganzes anklickbar und klappt das
                    Bearbeiten-Formular auf. Bewusst über <details> gelöst –
                    das braucht kein JavaScript und funktioniert auch, wenn
                    Skripte blockiert sind.
                --}}
                <div class="support-list">
                    @foreach ($asset->supportEvents as $event)
                        @if ($mayEditSupport)
                            <details class="support-item">
                                <summary>@include('assets::support._entry')</summary>

                                <div class="support-item-edit">
                                    <form method="POST" action="{{ route('support-events.update', $event) }}">
                                        @csrf @method('PUT')
                                        <div class="form-grid">
                                            <div class="field">
                                                <label for="event-occurred_on-{{ $event->id }}">{{ __('common.date') }} <span class="req">*</span></label>
                                                <input type="date" name="occurred_on" id="event-occurred_on-{{ $event->id }}" value="{{ $event->occurred_on->format('Y-m-d') }}" required>
                                            </div>
                                            <div class="field">
                                                <label for="event-type-{{ $event->id }}">{{ __('support.type') }} <span class="req">*</span></label>
                                                <select name="type" id="event-type-{{ $event->id }}" required>
                                                    @foreach ($supportTypes as $type)
                                                        <option value="{{ $type }}" @selected($event->type === $type)>{{ __('status.event_'.$type) }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="field full">
                                                <label for="event-title-{{ $event->id }}">{{ __('support.title') }}</label>
                                                <input type="text" name="title" id="event-title-{{ $event->id }}" value="{{ $event->title }}" maxlength="180">
                                            </div>
                                            <div class="field full">
                                                <label for="event-description-{{ $event->id }}">{{ __('support.description') }}</label>
                                                <textarea name="description" id="event-description-{{ $event->id }}" maxlength="5000">{{ $event->description }}</textarea>
                                            </div>
                                        </div>
                                        <div class="btn-row mt">
                                            <button class="btn btn-secondary btn-sm">{{ __('common.save') }}</button>
                                        </div>
                                    </form>

                                    @can('delete', $event)
                                        <form method="POST" action="{{ route('support-events.destroy', $event) }}" class="mt"
                                              data-confirm="{{ __('support.delete_confirm') }}">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-ghost btn-sm" style="color:var(--danger)">{{ __('common.delete') }}</button>
                                        </form>
                                    @endcan
                                </div>
                            </details>
                        @else
                            <div class="support-item support-item-static">
                                @include('assets::support._entry')
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <p class="mt"><a href="{{ route('assets.index') }}">&larr; {{ __('common.back') }}</a></p>
@endsection
