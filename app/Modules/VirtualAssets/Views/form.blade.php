@extends('layouts.app')

@php($editing = $asset->exists)
@section('title', $editing ? __('virtual.edit') : __('virtual.new'))

@section('content')
    <form method="POST" action="{{ $editing ? route('virtual-assets.update', $asset) : route('virtual-assets.store') }}" data-pk-form>
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="card">
            <div class="card-header"><h2>{{ $editing ? __('virtual.edit') : __('virtual.create') }}</h2></div>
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
                        <label for="type">{{ __('virtual.type') }} <span class="req">*</span></label>
                        <select name="type" id="type" required>
                            @foreach ($types as $key => $cfg)
                                <option value="{{ $key }}" @selected(old('type', $asset->type) === $key)>{{ __('virtual.type_'.$key) }}</option>
                            @endforeach
                        </select>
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
                        <label for="name">{{ __('virtual.name_field') }} <span class="req">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $asset->name) }}" required maxlength="255"
                               autocomplete="off" placeholder="{{ __('virtual.name_placeholder') }}"
                               class="{{ $errors->has('name') ? 'is-invalid' : '' }}">
                        <div class="suggest-box" id="name-suggest"></div>
                        <span class="hint">{{ __('virtual.suggest_hint') }}</span>
                        @error('name')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field">
                        <label for="asset_tag">{{ __('asset.tag') }}</label>
                        <input type="text" name="asset_tag" id="asset_tag" value="{{ old('asset_tag', $asset->asset_tag) }}" maxlength="64"
                               placeholder="{{ __('asset.tag_auto_hint', ['example' => 'VA-000042']) }}"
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

                    {{-- Typ-abhängige Felder: Software --}}
                    <div class="field type-field" data-types="{{ $fieldTypes['publisher'] ?? '' }}">
                        <label for="publisher">{{ __('virtual.publisher') }}</label>
                        <input type="text" name="publisher" id="publisher" value="{{ old('publisher', $asset->publisher) }}" maxlength="255">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['version'] ?? '' }}">
                        <label for="version">{{ __('virtual.version') }}</label>
                        <input type="text" name="version" id="version" value="{{ old('version', $asset->version) }}" maxlength="100">
                    </div>
                    {{-- Produkt-Key: wird vor dem Absenden im Browser verschlüsselt.
                         Das sichtbare Feld trägt bewusst KEIN name-Attribut, damit ohne
                         JavaScript kein Klartext an den Server gelangt. Gesendet wird nur
                         das (per crypto.js gefüllte) verborgene Chiffrat-Feld. --}}
                    <div class="field type-field" data-types="{{ $fieldTypes['product_key'] ?? '' }}">
                        <label for="product_key_new">{{ __('virtual.product_key') }}</label>
                        <input type="text" id="product_key_new" maxlength="255" autocomplete="off"
                               placeholder="{{ $editing && $asset->hasProductKey() ? __('crypto.field_replace_placeholder') : '' }}">
                        <input type="hidden" name="product_key_cipher" id="product_key_cipher" value="">
                        <span class="hint">
                            {{ __('crypto.field_hint') }}
                            @if($editing && $asset->hasProductKey())
                                {{ __('crypto.field_existing_hint') }}
                            @endif
                        </span>
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['license_type'] ?? '' }}">
                        <label for="license_type">{{ __('virtual.license_type') }}</label>
                        <input type="text" name="license_type" id="license_type" value="{{ old('license_type', $asset->license_type) }}" maxlength="100"
                               placeholder="{{ __('virtual.license_type_placeholder') }}">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['seats'] ?? '' }}">
                        <label for="seats">{{ __('virtual.seats') }}</label>
                        <input type="number" min="0" step="1" name="seats" id="seats" value="{{ old('seats', $asset->seats) }}">
                        <span class="hint">{{ __('virtual.seats_hint') }}</span>
                    </div>

                    {{-- Typ-abhängige Felder: Cloud --}}
                    <div class="field type-field" data-types="{{ $fieldTypes['provider'] ?? '' }}">
                        <label for="provider">{{ __('virtual.provider') }}</label>
                        <input type="text" name="provider" id="provider" value="{{ old('provider', $asset->provider) }}" maxlength="255"
                               placeholder="{{ __('virtual.provider_placeholder') }}">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['account_ref'] ?? '' }}">
                        <label for="account_ref">{{ __('virtual.account_ref') }}</label>
                        <input type="text" name="account_ref" id="account_ref" value="{{ old('account_ref', $asset->account_ref) }}" maxlength="255">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['recurring_cost'] ?? '' }}">
                        <label for="recurring_cost">{{ __('virtual.recurring_cost') }}</label>
                        <input type="number" step="0.01" min="0" name="recurring_cost" id="recurring_cost"
                               value="{{ old('recurring_cost', $asset->recurring_cost) }}">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['billing_cycle'] ?? '' }}">
                        <label for="billing_cycle">{{ __('virtual.billing_cycle') }}</label>
                        <select name="billing_cycle" id="billing_cycle">
                            <option value="">{{ __('common.none') }}</option>
                            @foreach ($billingCycles as $cycle)
                                <option value="{{ $cycle }}" @selected(old('billing_cycle', $asset->billing_cycle) === $cycle)>{{ __('virtual.cycle_'.$cycle) }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Typ-abhängige Felder: Cloud-Instanz / VM --}}
                    <div class="field type-field" data-types="{{ $fieldTypes['host_ref'] ?? '' }}">
                        <label for="host_ref">{{ __('virtual.host_ref') }}</label>
                        <input type="text" name="host_ref" id="host_ref" value="{{ old('host_ref', $asset->host_ref) }}" maxlength="255"
                               placeholder="{{ __('virtual.host_ref_placeholder') }}">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['hostname'] ?? '' }}">
                        <label for="hostname">{{ __('virtual.hostname') }}</label>
                        <input type="text" name="hostname" id="hostname" value="{{ old('hostname', $asset->hostname) }}" maxlength="255"
                               autocomplete="off" placeholder="{{ __('virtual.hostname_placeholder') }}">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['ip_address'] ?? '' }}">
                        <label for="ip_address">{{ __('virtual.ip_address') }}</label>
                        <input type="text" name="ip_address" id="ip_address" value="{{ old('ip_address', $asset->ip_address) }}" maxlength="45"
                               autocomplete="off" placeholder="{{ __('virtual.ip_address_placeholder') }}">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['os'] ?? '' }}">
                        <label for="os">{{ __('virtual.os') }}</label>
                        <input type="text" name="os" id="os" value="{{ old('os', $asset->os) }}" maxlength="255"
                               placeholder="{{ __('virtual.os_placeholder') }}">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['vcpu'] ?? '' }}">
                        <label for="vcpu">{{ __('virtual.vcpu') }}</label>
                        <input type="number" min="0" step="1" name="vcpu" id="vcpu" value="{{ old('vcpu', $asset->vcpu) }}">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['ram_gb'] ?? '' }}">
                        <label for="ram_gb">{{ __('virtual.ram_gb') }}</label>
                        <input type="number" min="0" step="1" name="ram_gb" id="ram_gb" value="{{ old('ram_gb', $asset->ram_gb) }}">
                    </div>
                    <div class="field type-field" data-types="{{ $fieldTypes['disk_gb'] ?? '' }}">
                        <label for="disk_gb">{{ __('virtual.disk_gb') }}</label>
                        <input type="number" min="0" step="1" name="disk_gb" id="disk_gb" value="{{ old('disk_gb', $asset->disk_gb) }}">
                    </div>

                    {{-- Für alle Typen --}}
                    <div class="field">
                        <label for="assigned_to">{{ __('virtual.assigned_to') }}</label>
                        <input type="text" name="assigned_to" id="assigned_to" value="{{ old('assigned_to', $asset->assigned_to) }}" maxlength="255">
                    </div>
                    <div class="field">
                        <label for="purchase_price">{{ __('virtual.price') }}</label>
                        <input type="number" step="0.01" min="0" name="purchase_price" id="purchase_price"
                               value="{{ old('purchase_price', $asset->purchase_price) }}">
                    </div>
                    <div class="field">
                        <label for="purchase_date">{{ __('virtual.purchase_date') }}</label>
                        <input type="date" name="purchase_date" id="purchase_date"
                               value="{{ old('purchase_date', $asset->purchase_date?->format('Y-m-d')) }}">
                    </div>
                    <div class="field">
                        <label for="expires_on">{{ __('virtual.expiry') }}</label>
                        <input type="date" name="expires_on" id="expires_on"
                               value="{{ old('expires_on', $asset->expires_on?->format('Y-m-d')) }}">
                        <span class="hint">{{ __('virtual.expiry_hint') }}</span>
                    </div>

                    {{-- Verknüpfung mit Hardware-Geräten --}}
                    <div class="field full">
                        <label for="asset_ids">{{ __('virtual.linked_hardware') }}</label>
                        <select name="asset_ids[]" id="asset_ids" multiple size="6"
                                class="{{ $errors->has('asset_ids') || $errors->has('asset_ids.*') ? 'is-invalid' : '' }}">
                            @foreach ($assets as $hw)
                                <option value="{{ $hw->id }}" data-tenant="{{ $hw->tenant_id }}"
                                        @selected(in_array($hw->id, old('asset_ids', $linkedIds ?? [])))>
                                    {{ $hw->asset_tag }} — {{ $hw->name }}@if(auth()->user()->isAdmin()) ({{ $hw->tenant?->name }})@endif
                                </option>
                            @endforeach
                        </select>
                        <span class="hint">{{ __('virtual.linked_hardware_hint') }}</span>
                        <span class="error" id="seats-warning" style="display:none"></span>
                        @error('asset_ids')<span class="error">{{ $message }}</span>@enderror
                        @error('asset_ids.*')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field full">
                        <label for="notes">{{ __('common.notes') }}</label>
                        <textarea name="notes" id="notes" maxlength="5000">{{ old('notes', $asset->notes) }}</textarea>
                    </div>
                </div>
            </div>
            <div class="card-body" style="border-top:1px solid var(--line)">
                <div class="btn-row">
                    <button type="submit" class="btn btn-primary">{{ $editing ? __('common.save') : __('virtual.create') }}</button>
                    <a href="{{ $editing ? route('virtual-assets.show', $asset) : route('virtual-assets.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
                </div>
            </div>
        </div>
    </form>

    @include('partials.crypto')

    @push('scripts')
    <script @cspNonce>
        var FIXED_TENANT = @json($editing ? $asset->tenant_id : null);
        function currentTenant() {
            if (FIXED_TENANT) return String(FIXED_TENANT);
            var t = document.getElementById('tenant_id');
            return t ? t.value : '';
        }

        // Kategorie- und Geräteauswahl auf den gewählten Mandanten eingrenzen.
        function filterByTenant() {
            var tenant = currentTenant();
            ['category_id', 'asset_ids'].forEach(function (id) {
                var sel = document.getElementById(id);
                if (!sel) return;
                Array.from(sel.options).forEach(function (opt) {
                    if (!opt.value) return;
                    // Globale Kategorien (data-tenant leer) sind für jeden Mandanten wählbar.
                    var show = !tenant || opt.dataset.tenant === '' || opt.dataset.tenant === tenant;
                    opt.hidden = !show;
                    if (!show && opt.selected) opt.selected = false;
                });
            });
        }

        // Typ-abhängige Felder ein-/ausblenden.
        function applyType() {
            var type = document.getElementById('type').value;
            document.querySelectorAll('.type-field').forEach(function (el) {
                var types = (el.dataset.types || '').split(/\s+/).filter(Boolean);
                el.style.display = types.indexOf(type) === -1 ? 'none' : '';
            });
            checkSeats();
        }

        // Sitzplatz-Warnung: mehr verknüpfte Geräte als Lizenzen ausgewählt.
        var SEATS_MSG = @json(__('virtual.seats_exceeded', ['seats' => ':seats', 'count' => ':count']));
        function checkSeats() {
            var seatsEl = document.getElementById('seats');
            var sel = document.getElementById('asset_ids');
            var warn = document.getElementById('seats-warning');
            if (!seatsEl || !sel || !warn) return;

            var seats = parseInt(seatsEl.value, 10);
            var count = Array.from(sel.selectedOptions).filter(function (o) { return o.value; }).length;

            // Nur wenn Sitzplätze gepflegt sind und das Feld sichtbar ist.
            var seatsVisible = seatsEl.closest('.type-field') ? seatsEl.closest('.type-field').style.display !== 'none' : true;

            if (seatsVisible && !isNaN(seats) && seats > 0 && count > seats) {
                warn.textContent = SEATS_MSG.replace(':seats', seats).replace(':count', count);
                warn.style.display = '';
            } else {
                warn.style.display = 'none';
            }
        }

        // Autofill aus Vorlagen für virtuelle Assets.
        (function () {
            var input = document.getElementById('name');
            var box = document.getElementById('name-suggest');
            if (!input || !box) return;
            var SUGGEST_URL = @json(route('templates.suggest'));
            var timer = null;

            function close() { box.classList.remove('open'); box.innerHTML = ''; }

            function apply(item) {
                input.value = item.name;
                if (item.type) { document.getElementById('type').value = item.type; applyType(); }
                if (item.publisher) document.getElementById('publisher').value = item.publisher;
                if (item.version) document.getElementById('version').value = item.version;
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
                    var meta = [it.publisher, it.version, it.category_name].filter(Boolean).join(' · ');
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
                    fetch(SUGGEST_URL + '?kind=virtual&tenant=' + encodeURIComponent(tenant) + '&q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' }
                    })
                        .then(function (r) { return r.ok ? r.json() : []; })
                        .then(render)
                        .catch(close);
                }, 180);
            });
            input.addEventListener('blur', function () { setTimeout(close, 150); });
        })();

        (function () {
            var tenantSel = document.getElementById('tenant_id');
            if (tenantSel) tenantSel.addEventListener('change', filterByTenant);
            var typeSel = document.getElementById('type');
            if (typeSel) typeSel.addEventListener('change', applyType);
            var seatsEl = document.getElementById('seats');
            if (seatsEl) seatsEl.addEventListener('input', checkSeats);
            var assetsSel = document.getElementById('asset_ids');
            if (assetsSel) assetsSel.addEventListener('change', checkSeats);
        })();
        document.addEventListener('DOMContentLoaded', function () { filterByTenant(); applyType(); checkSeats(); });
    </script>
    @endpush
@endsection
