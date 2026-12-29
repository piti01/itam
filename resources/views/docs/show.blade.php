@extends('layouts.app')

@section('title', __('docs.title'))

@section('content')
    {{--
        Zwei Spalten: links das dauerhaft sichtbare Inhaltsverzeichnis mit
        Suchfeld (rechts neben dem Hauptmenü), rechts der Doku-Text. Das
        Inhaltsverzeichnis und die Suche werden clientseitig aus den
        Überschriften des Textes aufgebaut (docs.js im nonce-Block unten).
    --}}
    <div class="docs" data-docs>
        <aside class="docs-nav">
            <form class="docs-search" role="search" data-docs-search>
                <label class="docs-search-label" for="docs-search">{{ __('docs.search_label') }}</label>
                <input type="search" id="docs-search" class="docs-search-input"
                       placeholder="{{ __('docs.search_placeholder') }}"
                       autocomplete="off" spellcheck="false"
                       aria-label="{{ __('docs.search_label') }}">
                <p class="docs-search-count" data-docs-count role="status" hidden></p>
            </form>

            <div class="docs-toc-head">{{ __('docs.contents') }}</div>
            <nav class="docs-toc" aria-label="{{ __('docs.contents') }}" data-docs-toc></nav>
            <p class="docs-noresult" data-docs-noresult role="status" hidden>{{ __('docs.no_results') }}</p>
        </aside>

        <article class="docs-body" data-docs-body>
            @include('docs.content-' . $locale)
        </article>
    </div>
@endsection

@push('scripts')
<script @cspNonce>
(function () {
    'use strict';

    var root = document.querySelector('[data-docs]');
    if (!root) { return; }

    var form     = root.querySelector('[data-docs-search]');
    var body     = root.querySelector('[data-docs-body]');
    var tocEl    = root.querySelector('[data-docs-toc]');
    var input    = root.querySelector('[data-docs-search]') && root.querySelector('.docs-search-input');
    var countEl  = root.querySelector('[data-docs-count]');
    var noResult = root.querySelector('[data-docs-noresult]');

    var COUNT_TMPL = @json(__('docs.match_count'));

    /* --- Anker für Überschriften ohne id sicherstellen (H2 + H3) ------------ */
    function slugify(text, i) {
        var s = (text || '').toLowerCase()
            .replace(/[^\p{Letter}\p{Number}]+/gu, '-')
            .replace(/^-+|-+$/g, '');
        return s ? 'doc-' + s : 'doc-abschnitt-' + i;
    }

    var headings = Array.prototype.slice.call(body.querySelectorAll('h2, h3'));
    headings.forEach(function (h, i) {
        if (!h.id) { h.id = slugify(h.textContent, i); }
    });

    /* --- Inhaltsverzeichnis aufbauen --------------------------------------- */
    headings.forEach(function (h) {
        var a = document.createElement('a');
        a.href = '#' + h.id;
        a.textContent = h.textContent;
        a.className = 'docs-toc-link docs-toc-' + h.tagName.toLowerCase();
        a.setAttribute('data-target', h.id);
        tocEl.appendChild(a);
    });

    var tocLinks = Array.prototype.slice.call(tocEl.querySelectorAll('.docs-toc-link'));

    /* --- Aktiven Eintrag beim Scrollen markieren --------------------------- */
    if ('IntersectionObserver' in window) {
        var byId = {};
        tocLinks.forEach(function (l) { byId[l.getAttribute('data-target')] = l; });
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                if (e.isIntersecting) {
                    tocLinks.forEach(function (l) { l.classList.remove('active'); });
                    var link = byId[e.target.id];
                    if (link) { link.classList.add('active'); }
                }
            });
        }, { rootMargin: '-64px 0px -70% 0px', threshold: 0 });
        headings.forEach(function (h) { io.observe(h); });
    }

    /* --- Suche: Hervorheben, Filtern ---------------------------------------- */
    var sections = Array.prototype.slice.call(body.querySelectorAll('section'));

    function clearHighlights() {
        var marks = body.querySelectorAll('mark.docs-hl');
        Array.prototype.forEach.call(marks, function (m) {
            var parent = m.parentNode;
            parent.replaceChild(document.createTextNode(m.textContent), m);
            parent.normalize();
        });
    }

    function highlight(el, query) {
        var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, {
            acceptNode: function (node) {
                if (!node.nodeValue.trim()) { return NodeFilter.FILTER_REJECT; }
                var p = node.parentNode;
                if (p && (p.nodeName === 'SCRIPT' || p.nodeName === 'STYLE')) {
                    return NodeFilter.FILTER_REJECT;
                }
                return node.nodeValue.toLowerCase().indexOf(query) !== -1
                    ? NodeFilter.FILTER_ACCEPT : NodeFilter.FILTER_REJECT;
            }
        });
        var targets = [], n;
        while ((n = walker.nextNode())) { targets.push(n); }

        targets.forEach(function (node) {
            var text = node.nodeValue, lower = text.toLowerCase();
            var frag = document.createDocumentFragment();
            var pos = 0, idx;
            while ((idx = lower.indexOf(query, pos)) !== -1) {
                if (idx > pos) { frag.appendChild(document.createTextNode(text.slice(pos, idx))); }
                var mark = document.createElement('mark');
                mark.className = 'docs-hl';
                mark.textContent = text.slice(idx, idx + query.length);
                frag.appendChild(mark);
                pos = idx + query.length;
            }
            if (pos < text.length) { frag.appendChild(document.createTextNode(text.slice(pos))); }
            node.parentNode.replaceChild(frag, node);
        });
    }

    function apply(query) {
        clearHighlights();
        query = query.trim().toLowerCase();

        if (!query) {
            sections.forEach(function (s) { s.hidden = false; });
            tocLinks.forEach(function (l) { l.hidden = false; });
            noResult.hidden = true;
            countEl.hidden = true;
            return;
        }

        var visibleIds = {};
        var hits = 0;
        sections.forEach(function (s) {
            var match = s.textContent.toLowerCase().indexOf(query) !== -1;
            s.hidden = !match;
            if (match) {
                hits++;
                highlight(s, query);
                if (s.id) { visibleIds[s.id] = true; }
                s.querySelectorAll('[id]').forEach(function (el) { visibleIds[el.id] = true; });
            }
        });

        tocLinks.forEach(function (l) {
            l.hidden = !visibleIds[l.getAttribute('data-target')];
        });

        noResult.hidden = hits !== 0;
        countEl.hidden = hits === 0;
        countEl.textContent = COUNT_TMPL.replace(':count', String(hits));
    }

    if (form) {
        // Enter im Suchfeld darf die Seite nicht neu laden (es gibt kein Ziel).
        form.addEventListener('submit', function (e) { e.preventDefault(); });
    }

    if (input) {
        var t;
        input.addEventListener('input', function () {
            clearTimeout(t);
            t = setTimeout(function () { apply(input.value); }, 120);
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') { input.value = ''; apply(''); }
        });
    }
})();
</script>
@endpush
