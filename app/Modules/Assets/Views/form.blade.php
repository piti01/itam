@extends('layouts.app')

@php($editing = $asset->exists)
@section('title', $editing ? __('asset.edit') : __('asset.new'))

@section('content')
    <form method="POST" action="{{ $editing ? route('assets.update', $asset) : route('assets.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="card">
            <div class="card-header"><h2>{{ $editing ? __('asset.edit') : __('asset.create') }}</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="field">
                        <label for="tenant_id">{{ __('asset.tenant_field') }} <span class="req">*</span></label>
                        @if ($editing)
                            <input type="text" value="{{ $asset->tenant?->name }}" disabled>
                            <span class="hint">{{ __('asset.tenant_locked') }}</span>
                        @else
                            <select name="tenant_id" id="tenant_id" required
                                    class="{{ $errors->has('tenant_id') ? 'is-invalid' : '' }}">
                                <option value="">{{ __('common.choose') }}</option>
                                @foreach ($tenants as $tenant)
                                    <option value="{{ $tenant->id }}" @selected((string)old('tenant_id', $asset->tenant_id) === (string)$tenant->id)>{{ $tenant->name }}</option>
                                @endforeach
                            </select>
                        @endif
                        @error('tenant_id')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="status">{{ __('common.status') }} <span class="req">*</span></label>
                        <select name="status" id="status" required>
                            @foreach ($statuses as $key => $cfg)
                                <option value="{{ $key }}" @selected(old('status', $asset->status) === $key)>{{ __('status.'.$key) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field full">
                        <label for="name">{{ __('asset.name_field') }} <span class="req">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $asset->name) }}" required maxlength="255"
                               autocomplete="off" placeholder="{{ __('asset.name_placeholder') }}"
                               class="{{ $errors->has('name') ? 'is-invalid' : '' }}">
                        <div class="suggest-box" id="name-suggest"></div>
                        <span class="hint">{{ __('asset.suggest_hint') }}</span>
                        @error('name')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="asset_tag">{{ __('asset.tag') }}</label>
                        <input type="text" name="asset_tag" id="asset_tag" value="{{ old('asset_tag', $asset->asset_tag) }}" maxlength="64"
                               placeholder="{{ __('asset.tag_auto_hint', ['example' => 'AM-000123']) }}"
                               class="{{ $errors->has('asset_tag') ? 'is-invalid' : '' }}">
                        <span class="hint">{{ __('asset.tag_hint') }}</span>
                        @error('asset_tag')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="category_id">{{ __('common.category') }}</label>
                        <select name="category_id" id="category_id" class="{{ $errors->has('category_id') ? 'is-invalid' : '' }}">
                            <option value="">— keine —</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" data-tenant="{{ $cat->tenant_id }}"
                                        @selected((string)old('category_id', $asset->category_id) === (string)$cat->id)>
                                    {{ $cat->name }}@if($cat->isGlobal()) — {{ __('common.global') }}@elseif(auth()->user()->isAdmin()) — {{ $cat->tenant?->name }}@endif
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="location_id">{{ __('common.location') }}</label>
                        <select name="location_id" id="location_id" class="{{ $errors->has('location_id') ? 'is-invalid' : '' }}">
                            <option value="">— keiner —</option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" data-tenant="{{ $loc->tenant_id }}"
                                        @selected((string)old('location_id', $asset->location_id) === (string)$loc->id)>
                                    {{ $loc->name }}@if($loc->isGlobal()) — {{ __('common.global') }}@elseif(auth()->user()->isAdmin()) — {{ $loc->tenant?->name }}@endif
                                </option>
                            @endforeach
                        </select>
                        @error('location_id')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="assigned_to">{{ __('asset.assigned_to') }}</label>
                        <input type="text" name="assigned_to" id="assigned_to" value="{{ old('assigned_to', $asset->assigned_to) }}" maxlength="255"
                               placeholder="{{ __('asset.assigned_placeholder') }}">
                    </div>

                    <div class="field">
                        <label for="manufacturer">{{ __('common.manufacturer') }}</label>
                        <input type="text" name="manufacturer" id="manufacturer" value="{{ old('manufacturer', $asset->manufacturer) }}" maxlength="255">
                    </div>

                    <div class="field">
                        <label for="model">{{ __('common.model') }}</label>
                        <input type="text" name="model" id="model" value="{{ old('model', $asset->model) }}" maxlength="255">
                    </div>

                    <div class="field">
                        <label for="serial_number">{{ __('asset.serial') }}</label>
                        <input type="text" name="serial_number" id="serial_number" value="{{ old('serial_number', $asset->serial_number) }}" maxlength="2000"
                               class="{{ $errors->has('serial_number') ? 'is-invalid' : '' }}">
                        @unless ($editing)
                            <span class="hint">{{ __('asset.serial_multi_hint') }}</span>
                        @endunless
                        @error('serial_number')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="purchase_price">{{ __('asset.price') }}</label>
                        <input type="number" step="0.01" min="0" name="purchase_price" id="purchase_price"
                               value="{{ old('purchase_price', $asset->purchase_price) }}">
                    </div>

                    <div class="field">
                        <label for="purchase_date">{{ __('asset.purchase_date') }}</label>
                        <input type="date" name="purchase_date" id="purchase_date"
                               value="{{ old('purchase_date', $asset->purchase_date?->format('Y-m-d')) }}">
                    </div>

                    {{--
                        Garantieform des Geräts. Daraus (Kaufdatum + hinterlegte
                        Gültigkeitsdauer) berechnet der Server das Garantieende –
                        siehe Asset::computeWarrantyUntil(). Die Auswahl listet
                        nur Vorlagen des gewählten Mandanten (data-tenant).
                    --}}
                    <div class="field">
                        <label for="warranty_type_id">{{ __('asset.warranty_type') }}</label>
                        <select name="warranty_type_id" id="warranty_type_id"
                                class="{{ $errors->has('warranty_type_id') ? 'is-invalid' : '' }}">
                            <option value="">{{ __('asset.warranty_type_none') }}</option>
                            @foreach ($warrantyTypes as $type)
                                <option value="{{ $type->id }}" data-tenant="{{ $type->tenant_id }}"
                                        @selected((string)old('warranty_type_id', $asset->warranty_type_id) === (string)$type->id)>
                                    {{ $type->fullLabel() }}@if($type->isGlobal()) — {{ __('common.global') }}@elseif(auth()->user()->isAdmin()) — {{ $type->tenant?->name }}@endif
                                </option>
                            @endforeach
                        </select>
                        @error('warranty_type_id')<span class="error">{{ $message }}</span>@enderror
                        <span class="hint">{{ __('asset.warranty_type_hint') }}</span>
                    </div>

                    {{--
                        „Garantie bis" wird bewusst nicht im Formular gezeigt:
                        Es ergibt sich aus der Garantieform (Kaufdatum + Dauer)
                        und erscheint in der Geräteübersicht sowie den Details.
                    --}}

                    <div class="field full">
                        <label for="notes">{{ __('common.notes') }}</label>
                        <textarea name="notes" id="notes" maxlength="5000">{{ old('notes', $asset->notes) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-body" style="border-top:1px solid var(--line)">
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">{{ $editing ? __('common.save') : __('asset.create') }}</button>
                    @unless ($editing)
                        <button type="submit" name="after" value="again" class="btn btn-secondary">{{ __('asset.create_and_another') }}</button>
                    @endunless
                    <a href="{{ $editing ? route('assets.show', $asset) : route('assets.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
                </div>
            </div>
        </div>
    </form>

    @push('scripts')
    <script @cspNonce>
        // Aktuell gewählter Mandant (beim Bearbeiten fest vorgegeben).
        var FIXED_TENANT = @json($editing ? $asset->tenant_id : null);
        function currentTenant() {
            if (FIXED_TENANT) return String(FIXED_TENANT);
            var t = document.getElementById('tenant_id');
            return t ? t.value : '';
        }

        // Kategorie-, Standort- und Garantieform-Auswahl auf den gewählten
        // Mandanten eingrenzen.
        function filterByTenant() {
            var tenant = currentTenant();
            ['category_id', 'location_id', 'warranty_type_id'].forEach(function (id) {
                var sel = document.getElementById(id);
                if (!sel) return;
                Array.from(sel.options).forEach(function (opt) {
                    if (!opt.value) return;
                    // Globale Stammdaten (data-tenant leer) sind für jeden Mandanten wählbar.
                    var show = !tenant || opt.dataset.tenant === '' || opt.dataset.tenant === tenant;
                    opt.hidden = !show;
                    if (!show && opt.selected) sel.value = '';
                });
            });
        }

        // Autofill aus Geräte-Vorlagen.
        (function () {
            var input = document.getElementById('name');
            var box = document.getElementById('name-suggest');
            if (!input || !box) return;
            var SUGGEST_URL = @json(route('templates.suggest'));
            var timer = null;

            function close() { box.classList.remove('open'); box.innerHTML = ''; }

            function apply(item) {
                input.value = item.name;
                if (item.manufacturer) document.getElementById('manufacturer').value = item.manufacturer;
                if (item.model) document.getElementById('model').value = item.model;
                var cat = document.getElementById('category_id');
                if (item.category_id && cat) {
                    filterByTenant();
                    cat.value = String(item.category_id);
                }
                close();
            }

            function render(items) {
                if (!items.length) { close(); return; }
                box.innerHTML = '';
                items.forEach(function (it) {
                    var d = document.createElement('div');
                    d.className = 'item';
                    var meta = [it.manufacturer, it.model, it.category_name].filter(Boolean).join(' · ');
                    d.innerHTML = '<strong style="font-weight:500"></strong>' + (meta ? ' <small>– ' + meta + '</small>' : '');
                    d.querySelector('strong').textContent = it.name;
                    d.addEventListener('mousedown', function (e) { e.preventDefault(); apply(it); });
                    box.appendChild(d);
                });
                box.classList.add('open');
            }

            input.addEventListener('input', function () {
                var tenant = currentTenant();
                var q = input.value.trim();
                if (!tenant || q.length < 1) { close(); return; }
                clearTimeout(timer);
                timer = setTimeout(function () {
                    fetch(SUGGEST_URL + '?kind=hardware&tenant=' + encodeURIComponent(tenant) + '&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' }
                    })
                        .then(function (r) { return r.ok ? r.json() : []; })
                        .then(render)
                        .catch(close);
                }, 180);
            });
            input.addEventListener('blur', function () { setTimeout(close, 150); });
        })();

        var tenantSelect = document.getElementById('tenant_id');
        if (tenantSelect) tenantSelect.addEventListener('change', filterByTenant);
        document.addEventListener('DOMContentLoaded', filterByTenant);
    </script>
    @endpush
@endsection
