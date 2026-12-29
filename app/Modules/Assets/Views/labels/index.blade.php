@extends('layouts.app')

@section('title', __('label.index_title'))

@section('content')
    <form method="GET" action="{{ route('labels.index') }}" class="toolbar">
        <input type="search" name="q" aria-label="{{ __('common.search') }}" value="{{ $filters['q'] ?? '' }}" class="search" placeholder="{{ __('label.search_placeholder') }}">
        <button type="submit" class="btn btn-secondary">{{ __('common.search') }}</button>
        <div class="spacer"></div>
        <div class="format-pick">
            <label for="label-format" class="muted" style="font-size:.82rem">{{ __('label.format') }}</label>
            <select id="label-format">
                @foreach ($formats as $key => $f)
                    <option value="{{ $key }}" @selected($key === $defaultFormat)>{{ $f['label'] }}</option>
                @endforeach
            </select>
            <button type="button" class="btn btn-primary" data-print-selected>{{ __('label.print_selection') }}</button>
        </div>
    </form>

    <div class="card">
        <div class="card-body" style="padding:0">
            @if ($assets->isEmpty())
                <div class="empty-state"><p>{{ __('asset.none_found') }}</p></div>
            @else
                <div class="table-wrap">
                    <table class="data">
                        <thead>
                            <tr>
                                <th style="width:2.5rem"><input type="checkbox" data-toggle-all aria-label="{{ __('label.select_all') }}" style="width:auto"></th>
                                <th>{{ __('asset.tag') }}</th>
                                <th>{{ __('asset.label') }}</th>
                                <th>{{ __('common.category') }}</th>
                                @if(auth()->user()->isAdmin())<th>{{ __('common.tenant') }}</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($assets as $asset)
                                <tr data-label-id="{{ $asset->id }}" style="cursor:pointer">
                                    {{-- Ankreuzen darf die Druckansicht nicht öffnen (Klicks auf das
                                         Kästchen werden vom Zeilen-Handler ausgenommen). --}}
                                    <td>
                                        <input type="checkbox" class="pick" value="{{ $asset->id }}" aria-label="{{ $asset->asset_tag }} – {{ $asset->name }}" style="width:auto">
                                    </td>
                                    <td class="asset-tag">{{ $asset->asset_tag }}</td>
                                    <td>{{ $asset->name }}</td>
                                    <td>{{ $asset->category?->name ?? '—' }}</td>
                                    @if(auth()->user()->isAdmin())<td>{{ $asset->tenant?->name ?? '—' }}</td>@endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>

    {{ $assets->links() }}

    @push('scripts')
    <script @cspNonce>
        var SHEET_URL = @json(route('labels.sheet'));
        function fmt() { return document.getElementById('label-format').value; }
        function toggleAll(box) { document.querySelectorAll('.pick').forEach(function (c) { c.checked = box.checked; }); }
        function query(ids) {
            return '?ids=' + ids.join(',') + '&format=' + encodeURIComponent(fmt());
        }
        function printSelected() {
            var ids = Array.from(document.querySelectorAll('.pick:checked')).map(function (c) { return c.value; });
            if (!ids.length) { alert(@json(__('asset.select_device'))); return; }
            window.location = SHEET_URL + query(ids);
        }
        function printSingle(id) {
            window.location = SHEET_URL + query([id]);
        }

        var selectedBtn = document.querySelector('[data-print-selected]');
        if (selectedBtn) selectedBtn.addEventListener('click', printSelected);

        var allBox = document.querySelector('[data-toggle-all]');
        if (allBox) allBox.addEventListener('change', function () { toggleAll(allBox); });

        // Zeilenklick öffnet die Einzel-Druckansicht – außer beim Ankreuzen.
        document.querySelectorAll('[data-label-id]').forEach(function (row) {
            row.addEventListener('click', function (e) {
                if (e.target.closest('input, label')) return;
                printSingle(row.getAttribute('data-label-id'));
            });
        });
    </script>
    @endpush
@endsection
