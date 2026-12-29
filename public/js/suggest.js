/*
 * Vorschläge aus Vorlagen im Anlege-Formular (Geräte und virtuelle Assets).
 *
 *   <input id="name">
 *   <div id="name-suggest" data-url="…" data-kind="hardware|virtual" data-tenant="ID oder leer">
 *
 * Ist data-tenant leer, zählt die Auswahl im Feld #tenant_id. Die Werte stammen
 * aus der Datenbank und werden ausschließlich als Text eingesetzt, nie als HTML.
 */
(function () {
    'use strict';

    var FIELDS = ['type', 'manufacturer', 'model', 'publisher', 'version', 'category_id'];

    var input = document.getElementById('name');
    var box = document.getElementById('name-suggest');
    if (!input || !box) return;

    var timer = null;
    var active = -1;

    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', box.id);
    input.setAttribute('aria-expanded', 'false');

    function mark(index) {
        var rows = Array.from(box.children);
        active = rows.length ? (index + rows.length) % rows.length : -1;
        rows.forEach(function (el, i) {
            el.classList.toggle('active', i === active);
            el.setAttribute('aria-selected', String(i === active));
        });
        if (active < 0) { input.removeAttribute('aria-activedescendant'); return; }
        input.setAttribute('aria-activedescendant', rows[active].id);
        rows[active].scrollIntoView({ block: 'nearest' });
    }

    function currentTenant() {
        var select = document.getElementById('tenant_id');
        return box.dataset.tenant || (select ? select.value : '');
    }

    function close() {
        box.classList.remove('open');
        box.replaceChildren();
        active = -1;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
    }

    function apply(item) {
        input.value = item.name;
        FIELDS.forEach(function (field) {
            var el = document.getElementById(field);
            if (!el || !item[field]) return;
            el.value = String(item[field]);
            el.dispatchEvent(new Event('change', { bubbles: true }));
        });
        close();
    }

    function row(item, i) {
        var el = document.createElement('div');
        el.className = 'item';
        el.id = box.id + '-' + i;
        el.setAttribute('role', 'option');
        el.setAttribute('aria-selected', 'false');

        var name = document.createElement('strong');
        name.textContent = item.name;
        el.append(name);

        var meta = [item.manufacturer, item.model, item.publisher, item.version, item.category_name]
            .filter(Boolean).join(' · ');
        if (meta) {
            var small = document.createElement('small');
            small.textContent = ' – ' + meta;
            el.append(small);
        }

        // mousedown statt click: Das Feld verliert sonst vorher den Fokus und schließt die Liste.
        el.addEventListener('mousedown', function (e) { e.preventDefault(); apply(item); });
        el.apply = function () { apply(item); };
        return el;
    }

    function render(items) {
        close();
        if (!items.length) return;
        box.append.apply(box, items.map(row));
        box.classList.add('open');
        input.setAttribute('aria-expanded', 'true');
    }

    input.addEventListener('input', function () {
        clearTimeout(timer);

        var tenant = currentTenant();
        var q = input.value.trim();
        if (!tenant || !q) { close(); return; }

        timer = setTimeout(function () {
            var params = new URLSearchParams({ kind: box.dataset.kind, tenant: tenant, q: q });
            fetch(box.dataset.url + '?' + params, { headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.ok ? r.json() : []; })
                .then(render)
                .catch(close);
        }, 180);
    });
    input.addEventListener('keydown', function (e) {
        if (!box.children.length) return;

        if (e.key === 'ArrowDown') { e.preventDefault(); mark(active + 1); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); mark(active < 0 ? -1 : active - 1); }
        else if (e.key === 'Enter' && active >= 0) { e.preventDefault(); box.children[active].apply(); }
        else if (e.key === 'Escape') { close(); }
    });
    input.addEventListener('blur', function () { setTimeout(close, 150); });
})();
