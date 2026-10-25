@extends('layouts.print')

@section('title', __('label.sheet_title', ['format' => $format['label']]))

@section('content')
    <style>
        /* Etikettengröße aus dem gewählten Format (mm) */
        .sticker {
            width: {{ $format['w'] }}mm;
            height: {{ $format['h'] }}mm;
            --qr: {{ $format['qr'] }}mm;
        }
        @media print {
            /*
             * Ein Etikett pro Seite, Dokumentgröße exakt = Etikettengröße
             * (für Etikettendrucker wie Zebra). Seite und Etikett müssen auf
             * den Millimeter übereinstimmen, sonst entstehen Leerseiten.
             */
            @page { size: {{ $format['w'] }}mm {{ $format['h'] }}mm; margin: 0; }

            html, body {
                width: {{ $format['w'] }}mm !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .sticker {
                width: {{ $format['w'] }}mm !important;
                height: {{ $format['h'] }}mm !important;
                margin: 0 !important;
                break-after: page;
            }
            .sticker:last-child { break-after: auto; }
        }
    </style>

    <div class="no-print" style="margin-bottom:1rem">
        <p class="muted" style="margin:0 0 .6rem">{!! __('label.sheet_info', ['format' => '<strong>'.e($format['label']).'</strong>', 'count' => $labels->count()]) !!}</p>
        <a href="{{ $zplUrl }}" class="btn btn-secondary btn-sm">{{ __('label.download_zpl') }}</a>
        <span class="muted" style="font-size:.82rem;margin-left:.5rem">
            {{ __('label.zpl_hint', ['dpi' => auth()->user()->labelDpi()]) }}
            <a href="{{ route('settings.edit') }}">{{ __('common.settings') }}</a>
        </span>
    </div>

    <div class="label-sheet">
        @foreach ($labels as $label)
            @php($asset = $label['asset'])
            @php($tenant = $asset->tenant)
            @php($ownerPrefix = $tenant?->ownershipPrefix() ?? __('label.ownership_company'))
            @php($ownerName = $tenant?->name ?: config('assetmanagement.company_name'))
            <div class="sticker">
                <div class="owner">
                    <div class="owner-pre">{{ $ownerPrefix }}</div>
                    <div class="owner-name" title="{{ $ownerName }}">{{ $ownerName }}</div>
                </div>
                <div class="ident">
                    <div class="ident-label">{{ __('label.inventory_no') }}</div>
                    <div class="tag">{{ $asset->asset_tag }}</div>
                    <div class="asset-name" title="{{ $asset->name }}">{{ $asset->name }}</div>
                </div>
                <div class="qr">{!! $label['qr'] !!}</div>
            </div>
        @endforeach
    </div>
@endsection
