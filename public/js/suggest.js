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

    function currentTenant() {
        var select = document.getElementById('tenant_id');
        return box.dataset.tenant || (select ? select.value : '');
    }

    function close() {
        box.classList.remove('open');
        box.replaceChildren();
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

    function row(item) {
        var el = document.createElement('div');
        el.className = 'item';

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
        return el;
    }

    function render(items) {
        close();
        if (!items.length) return;
        box.append.apply(box, items.map(row));
        box.classList.add('open');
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
    input.addEventListener('blur', function () { setTimeout(close, 150); });
})();
