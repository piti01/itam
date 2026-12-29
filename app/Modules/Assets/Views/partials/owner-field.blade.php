{{--
    Zuordnungsfeld für geteilte Stammdaten (Kategorie, Standort, Garantieform,
    Vorlage). Steuert, ob ein Datensatz global (für alle Mandanten) oder einem
    Mandanten zugeordnet ist.

    Erwartet:
      $record   – das Modell (neu oder bestehend), nutzt isGlobal()/tenant
      $editing  – bool, ob bearbeitet wird (Zuordnung ist dann unveränderlich)
      $tenants  – Liste wählbarer Mandanten (nur für System-Admins relevant)
--}}
@php($isAdmin = auth()->user()->isAdmin())
<div class="field">
    <label for="tenant_id">{{ __('common.tenant') }}</label>
    @if ($editing)
        {{-- Zuordnung bleibt beim Bearbeiten unveränderlich. --}}
        <input type="text" id="tenant_id" value="{{ $record->isGlobal() ? __('common.global_all_tenants') : $record->tenant?->name }}" disabled>
        @if ($record->isGlobal())
            <span class="hint">{{ __('common.global_locked_hint') }}</span>
        @endif
    @elseif ($isAdmin)
        {{-- System-Admin: standardmäßig global, wahlweise ein bestimmter Mandant. --}}
        <select name="tenant_id" id="tenant_id" class="{{ $errors->has('tenant_id') ? 'is-invalid' : '' }}">
            <option value="" @selected((string) old('tenant_id') === '')>{{ __('common.global_all_tenants') }}</option>
            @foreach ($tenants as $tenant)
                <option value="{{ $tenant->id }}" @selected((string) old('tenant_id') === (string) $tenant->id)>{{ $tenant->name }}</option>
            @endforeach
        </select>
        <span class="hint">{{ __('common.global_hint') }}</span>
    @else
        {{-- Mandanten-Admin: immer der eigene Mandant, keine Auswahl. --}}
        <input type="text" id="tenant_id" value="{{ auth()->user()->tenant?->name }}" disabled>
    @endif
    @error('tenant_id')<span class="error">{{ $message }}</span>@enderror
</div>
