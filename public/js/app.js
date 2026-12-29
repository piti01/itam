/*
 * Zentrale, delegierte Event-Handler.
 *
 * Ersetzt die früheren inline on*-Attribute (onclick, onchange, onsubmit …) in
 * den Blade-Views, damit die Content-Security-Policy bei script-src ohne
 * 'unsafe-inline' auskommt. Alles läuft über Delegation an document, sodass auch
 * nachgeladene Inhalte abgedeckt sind. Steuerung ausschließlich über
 * data-Attribute im Markup:
 *
 *   [data-nav-toggle]   – klappt die Seitennavigation auf/zu (#app.nav-open)
 *   [data-nav-close]    – schließt die Navigation (Scrim)
 *   [data-print]        – window.print()
 *   [data-history-back] – history.back()
 *   [data-href="URL"]   – ganze Tabellenzeile als Link (ignoriert Klicks auf
 *                         interaktive Elemente innerhalb der Zeile)
 *   [data-autosubmit]   – Select sendet bei Auswahl mit der Maus sein Formular ab.
 *                         Mit der Tastatur nicht: Dort ändert jeder Pfeildruck
 *                         den Wert, gesendet wird über die Schaltfläche.
 *   [data-confirm="…"]  – Formular fragt vor dem Absenden per confirm() nach
 */
(function () {
    'use strict';

    var byKeyboard = false;

    function setNav(open) {
        var app = document.getElementById('app');
        var toggle = document.querySelector('[data-nav-toggle]');
        if (!app || !toggle || open === app.classList.contains('nav-open')) return;

        app.classList.toggle('nav-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        (open ? document.querySelector('.nav a') : toggle).focus();
    }

    // Hinweise und Fehlertexte mit ihrem Feld verbinden, damit Screenreader sie vorlesen.
    document.querySelectorAll('.field').forEach(function (field, i) {
        var control = field.querySelector('input:not([type=hidden]):not([type=checkbox]), select, textarea');
        if (!control) return;

        var notes = Array.from(field.querySelectorAll('.hint, .error'));
        notes.forEach(function (note, n) { note.id = note.id || 'note-' + i + '-' + n; });
        if (notes.length) control.setAttribute('aria-describedby', notes.map(function (note) { return note.id; }).join(' '));
        if (control.classList.contains('is-invalid')) control.setAttribute('aria-invalid', 'true');
    });

    document.addEventListener('pointerdown', function () { byKeyboard = false; }, true);
    document.addEventListener('keydown', function (e) {
        byKeyboard = true;
        if (e.key === 'Escape') setNav(false);
    }, true);

    document.addEventListener('click', function (e) {

        if (e.target.closest('[data-nav-toggle]')) {
            setNav(!document.getElementById('app').classList.contains('nav-open'));
            return;
        }
        if (e.target.closest('[data-nav-close]')) {
            setNav(false);
            return;
        }
        if (e.target.closest('[data-print]')) {
            window.print();
            return;
        }
        if (e.target.closest('[data-history-back]')) {
            e.preventDefault();
            history.back();
            return;
        }

        // Zeilen-Navigation: nur auslösen, wenn der Klick nicht einem eigenen
        // interaktiven Element in der Zeile galt (Buttons, Links, Formulare …).
        var row = e.target.closest('[data-href]');
        if (row && !e.target.closest('a, button, input, select, textarea, label, form')) {
            window.location = row.getAttribute('data-href');
        }
    });

    document.addEventListener('change', function (e) {
        var el = e.target;
        if (!byKeyboard && el.matches('[data-autosubmit]') && el.form) {
            el.form.submit();
        }
    });

    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (form.matches('[data-confirm]') && !window.confirm(form.getAttribute('data-confirm'))) {
            e.preventDefault();
        }
    });
})();
