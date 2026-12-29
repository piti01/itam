@extends('layouts.app')

@php($editing = $template->exists)
@section('title', $editing ? __('catalog.template_edit') : __('catalog.template_new'))

@section('content')
    <form method="POST" action="{{ $editing ? route('templates.update', $template) : route('templates.store') }}">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="card">
            <div class="card-header"><h2>{{ $editing ? __('catalog.template_edit') : __('catalog.template_create') }}</h2></div>
            <div class="card-body">
                <div class="form-grid">
                    @include('assets::partials.owner-field', ['record' => $template, 'editing' => $editing, 'tenants' => $tenants])

                    <div class="field">
                        <label for="type">{{ __('virtual.type') }} <span class="req">*</span></label>
                        <select name="type" id="type" required>
                            @foreach ($types as $key => $kind)
                                <option value="{{ $key }}" data-kind="{{ $kind }}" @selected(old('type', $template->type) === $key)>{{ \App\Models\AssetTemplate::labelForType($key) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="field">
                        <label for="category_id">{{ __('common.category') }}</label>
                        <select name="category_id" id="category_id" class="{{ $errors->has('category_id') ? 'is-invalid' : '' }}">
                            <option value="">{{ __('common.none') }}</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" data-tenant="{{ $cat->tenant_id }}" data-scope="{{ $cat->type }}"
                                        @selected((string)old('category_id', $template->category_id) === (string)$cat->id)>
                                    {{ $cat->name }} — {{ $cat->isGlobal() ? __('common.global') : $cat->tenant?->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('category_id')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    <div class="field full">
                        <label for="name">{{ __('common.name') }} <span class="req">*</span></label>
                        <input type="text" name="name" id="name" value="{{ old('name', $template->name) }}" required maxlength="191"
                               placeholder="{{ __('catalog.template_name_placeholder') }}" class="{{ $errors->has('name') ? 'is-invalid' : '' }}">
                        @error('name')<span class="error">{{ $message }}</span>@enderror
                    </div>

                    {{-- Hardware-Felder --}}
                    <div class="field kind-field" data-kinds="hardware">
                        <label for="manufacturer">{{ __('common.manufacturer') }}</label>
                        <input type="text" name="manufacturer" id="manufacturer" value="{{ old('manufacturer', $template->manufacturer) }}" maxlength="255">
                    </div>
                    <div class="field kind-field" data-kinds="hardware">
                        <label for="model">{{ __('common.model') }}</label>
                        <input type="text" name="model" id="model" value="{{ old('model', $template->model) }}" maxlength="255">
                    </div>

                    {{-- Virtuelle Felder --}}
                    <div class="field kind-field" data-kinds="virtual">
                        <label for="publisher">{{ __('virtual.publisher') }}</label>
                        <input type="text" name="publisher" id="publisher" value="{{ old('publisher', $template->publisher) }}" maxlength="255">
                    </div>
                    <div class="field kind-field" data-kinds="virtual">
                        <label for="version">{{ __('virtual.version') }}</label>
                        <input type="text" name="version" id="version" value="{{ old('version', $template->version) }}" maxlength="100">
                    </div>
                </div>
                <div class="btn-row mt">
                    <button class="btn btn-primary">{{ __('common.save') }}</button>
                    <a href="{{ route('templates.index') }}" class="btn btn-ghost">{{ __('common.cancel') }}</a>
                </div>
            </div>
        </div>
    </form>

    @if ($editing)
        <div class="card">
            <div class="card-header"><h3>{{ __('catalog.template_delete') }}</h3></div>
            <div class="card-body">
                <p class="muted mt-0">{{ __('catalog.template_delete_hint') }}</p>
                <form method="POST" action="{{ route('templates.destroy', $template) }}"
                      data-confirm="{{ __('catalog.delete_confirm', ['name' => $template->name]) }}">
                    @csrf @method('DELETE')
                    <button class="btn btn-danger">{{ __('catalog.template_delete') }}</button>
                </form>
            </div>
        </div>
    @endif

    @push('scripts')
    <script @cspNonce>
        var FIXED_TENANT = @json($editing ? $template->tenant_id : null);

        function currentKind() {
            var sel = document.getElementById('type');
            var opt = sel.options[sel.selectedIndex];
            return opt ? (opt.dataset.kind || 'hardware') : 'hardware';
        }

        function applyFilters() {
            var tenant = FIXED_TENANT ? String(FIXED_TENANT) : (document.getElementById('tenant_id') ? document.getElementById('tenant_id').value : '');
            var kind = currentKind();

            // Typ-abhängige Felder ein-/ausblenden.
            document.querySelectorAll('.kind-field').forEach(function (el) {
                var kinds = (el.dataset.kinds || '').split(/\s+/).filter(Boolean);
                el.style.display = kinds.indexOf(kind) === -1 ? 'none' : '';
            });

            // Kategorien auf Mandant und Sichtbarkeitsgruppe (Hardware/virtuell) eingrenzen.
            var sel = document.getElementById('category_id');
            Array.from(sel.options).forEach(function (opt) {
                if (!opt.value) return;
                // Globale Kategorien (data-tenant leer) sind immer wählbar.
                var okTenant = !tenant || opt.dataset.tenant === '' || opt.dataset.tenant === tenant;
                var scope = opt.dataset.scope || 'both';
                var okScope = scope === 'both' || scope === kind;
                var show = okTenant && okScope;
                opt.hidden = !show;
                if (!show && opt.selected) sel.value = '';
            });
        }

        ['tenant_id', 'type'].forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.addEventListener('change', applyFilters);
        });
        document.addEventListener('DOMContentLoaded', applyFilters);
    </script>
    @endpush
@endsection
