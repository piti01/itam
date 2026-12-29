@extends('layouts.app')

@section('title', $asset->name)

@section('actions')
    @can('update', $asset)
        <a href="{{ route('virtual-assets.edit', $asset) }}" class="btn btn-primary">{{ __('common.edit') }}</a>
    @endcan
    @can('delete', $asset)
        <form method="POST" action="{{ route('virtual-assets.destroy', $asset) }}" class="actions-apart"
              data-confirm="{{ __('virtual.delete_confirm', ['name' => $asset->name]) }}">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-danger">{{ __('common.delete') }}</button>
        </form>
    @endcan
@endsection

@php($isAdmin = auth()->user()->isAdmin())

@section('content')
    <div class="grid cols-2">
        {{-- Linke Spalte: Stammdaten --}}
        <div>
            <div class="card">
                <div class="card-header">
                    <h2>{{ __('virtual.details') }}</h2>
                    <div class="spacer"></div>
                    <span class="badge {{ $asset->typeBadge() }}">{{ $asset->typeLabel() }}</span>
                    <span class="badge {{ $asset->statusBadge() }}">{{ $asset->statusLabel() }}</span>
                </div>
                <div class="card-body">
                    <dl class="dl">
                        <dt>{{ __('asset.tag') }}</dt><dd class="asset-tag">{{ $asset->asset_tag }}</dd>
                        <dt>{{ __('virtual.name_field') }}</dt><dd>{{ $asset->name }}</dd>
                        <dt>{{ __('common.category') }}</dt><dd>{{ $asset->category?->name ?? '—' }}</dd>

                        @if($asset->hasField('publisher'))
                            <dt>{{ __('virtual.publisher') }}</dt><dd>{{ $asset->publisher ?: '—' }}</dd>
                        @endif
                        @if($asset->hasField('version'))
                            <dt>{{ __('virtual.version') }}</dt><dd>{{ $asset->version ?: '—' }}</dd>
                        @endif
                        @if($asset->hasField('product_key'))
                            <dt>{{ __('virtual.product_key') }}</dt>
                            <dd>
                                @if($asset->hasProductKey())
                                    @if($asset->productKeyReadableBy(auth()->user()))
                                        <span class="pk-reveal" data-pk-reveal data-cipher="{{ $asset->product_key_cipher }}">
                                            <code class="pk-mask asset-tag" aria-live="polite">••••••••••••</code>
                                            <button type="button" class="btn btn-ghost btn-sm pk-reveal-btn">{{ __('crypto.reveal') }}</button>
                                        </span>
                                    @else
                                        <span class="muted" title="{{ __('crypto.owner_only_hint') }}"><span aria-hidden="true">🔒</span> {{ __('crypto.owner_only', ['name' => $asset->productKeyOwner?->name ?? '—']) }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </dd>
                        @endif
                        @if($asset->hasField('license_type'))
                            <dt>{{ __('virtual.license_type') }}</dt><dd>{{ $asset->license_type ?: '—' }}</dd>
                        @endif
                        @if($asset->hasField('seats'))
                            <dt>{{ __('virtual.seats') }}</dt><dd>{{ $asset->seats !== null ? $asset->seats : '—' }}</dd>
                        @endif
                        @if($asset->hasField('provider'))
                            <dt>{{ __('virtual.provider') }}</dt><dd>{{ $asset->provider ?: '—' }}</dd>
                        @endif
                        @if($asset->hasField('account_ref'))
                            <dt>{{ __('virtual.account_ref') }}</dt><dd>{{ $asset->account_ref ?: '—' }}</dd>
                        @endif
                        @if($asset->hasField('recurring_cost'))
                            <dt>{{ __('virtual.recurring_cost') }}</dt>
                            <dd>
                                @if($asset->recurring_cost !== null)
                                    {{ number_format((float) $asset->recurring_cost, 2, ',', '.') }} €
                                    @if($asset->billing_cycle)<span class="muted">/ {{ __('virtual.cycle_'.$asset->billing_cycle) }}</span>@endif
                                @else — @endif
                            </dd>
                        @endif

                        @if($asset->hasField('host_ref'))
                            <dt>{{ __('virtual.host_ref') }}</dt><dd>{{ $asset->host_ref ?: '—' }}</dd>
                        @endif
                        @if($asset->hasField('hostname'))
                            <dt>{{ __('virtual.hostname') }}</dt><dd class="asset-tag">{{ $asset->hostname ?: '—' }}</dd>
                        @endif
                        @if($asset->hasField('ip_address'))
                            <dt>{{ __('virtual.ip_address') }}</dt><dd class="asset-tag">{{ $asset->ip_address ?: '—' }}</dd>
                        @endif
                        @if($asset->hasField('os'))
                            <dt>{{ __('virtual.os') }}</dt><dd>{{ $asset->os ?: '—' }}</dd>
                        @endif
                        @if($asset->hasField('vcpu'))
                            <dt>{{ __('virtual.vcpu') }}</dt><dd>{{ $asset->vcpu !== null ? $asset->vcpu : '—' }}</dd>
                        @endif
                        @if($asset->hasField('ram_gb'))
                            <dt>{{ __('virtual.ram_gb') }}</dt><dd>{{ $asset->ram_gb !== null ? $asset->ram_gb.' GB' : '—' }}</dd>
                        @endif
                        @if($asset->hasField('disk_gb'))
                            <dt>{{ __('virtual.disk_gb') }}</dt><dd>{{ $asset->disk_gb !== null ? $asset->disk_gb.' GB' : '—' }}</dd>
                        @endif

                        <dt>{{ __('virtual.assigned_to') }}</dt><dd>{{ $asset->assigned_to ?: '—' }}</dd>
                        @if($isAdmin)
                            <dt>{{ __('common.tenant') }}</dt><dd>{{ $asset->tenant?->name ?? '—' }}</dd>
                        @endif
                        <dt>{{ __('virtual.purchase_date') }}</dt><dd>{{ $asset->purchase_date?->format('d.m.Y') ?? '—' }}</dd>
                        <dt>{{ __('virtual.expiry') }}</dt>
                        <dd>
                            @if($asset->supportEndsOn())
                                {{ $asset->supportEndsOn()->format('d.m.Y') }}
                            @else — @endif
                        </dd>
                        <dt>{{ __('virtual.price') }}</dt>
                        <dd>{{ $asset->purchase_price !== null ? number_format((float) $asset->purchase_price, 2, ',', '.').' €' : '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        {{-- Rechte Spalte: Verknüpfte Hardware --}}
        <div>
            <div class="card">
                <div class="card-header"><h3>{{ __('virtual.linked_hardware') }}</h3></div>
                <div class="card-body">
                    @if ($asset->assets->isEmpty())
                        <p class="muted" style="margin:0">{{ __('virtual.linked_hardware_none') }}</p>
                    @else
                        <ul class="plain-list">
                            @foreach ($asset->assets as $hw)
                                <li>
                                    <a href="{{ route('assets.show', $hw) }}">
                                        <span class="asset-tag">{{ $hw->asset_tag }}</span> — {{ $hw->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h3>{{ __('common.notes') }}</h3></div>
                <div class="card-body">
                    @if ($asset->notes)
                        <p class="muted" style="margin:0;white-space:pre-line">{{ $asset->notes }}</p>
                    @else
                        <p class="muted" style="margin:0">{{ __('virtual.notes_empty') }}</p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <p class="mt"><a href="{{ route('virtual-assets.index') }}">&larr; {{ __('virtual.back_to_list') }}</a></p>

    @if($asset->productKeyReadableBy(auth()->user()))
        @include('partials.crypto')
    @endif
@endsection
