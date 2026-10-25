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
 *   [data-autosubmit]   – Select sendet bei Änderung sein Formular ab
 *   [data-confirm="…"]  – Formular fragt vor dem Absenden per confirm() nach
 */
(function () {
    'use strict';

    document.addEventListener('click', function (e) {
        var app = document.getElementById('app');

        if (e.target.closest('[data-nav-toggle]')) {
            if (app) app.classList.toggle('nav-open');
            return;
        }
        if (e.target.closest('[data-nav-close]')) {
            if (app) app.classList.remove('nav-open');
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
        if (el.matches('[data-autosubmit]') && el.form) {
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
