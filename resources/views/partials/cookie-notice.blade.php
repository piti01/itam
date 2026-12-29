{{--
    Hinweis auf technisch notwendige Cookies.

    Bewusst ohne Zustimmungsschaltfläche: Die Anwendung setzt ausschließlich
    Cookies, die für den Betrieb erforderlich sind (Sitzung, CSRF-Schutz) bzw.
    die der Benutzer ausdrücklich anfordert („Angemeldet bleiben"). Dafür ist
    nach § 25 Abs. 2 Nr. 2 TTDSG keine Einwilligung nötig – geschuldet ist nur
    Transparenz. Es gibt keine Analyse-, Werbe- oder Drittanbieter-Cookies.

    Das Ausblenden wird im localStorage vermerkt, nicht in einem Cookie –
    so entsteht durch den Hinweis kein zusätzlicher Cookie.
--}}
<div id="cookie-notice" class="cookie-notice" role="region" aria-label="{{ __('cookie.title') }}" hidden>
    <div class="cookie-notice-text">
        <strong>{{ __('cookie.title') }}</strong>
        {{ __('cookie.body') }}
        <a href="{{ route('legal.show', 'datenschutz') }}">{{ __('common.privacy') }}</a>
    </div>
    <button type="button" class="btn btn-secondary btn-sm" id="cookie-notice-dismiss">
        {{ __('cookie.dismiss') }}
    </button>
</div>

<script @cspNonce>
    (function () {
        var box = document.getElementById('cookie-notice');
        if (!box) return;
        try {
            if (localStorage.getItem('cookie-notice-dismissed') !== '1') box.hidden = false;
        } catch (e) {
            // Kein localStorage (z. B. privater Modus): Hinweis dann immer zeigen.
            box.hidden = false;
        }

        var dismiss = document.getElementById('cookie-notice-dismiss');
        if (dismiss) {
            dismiss.addEventListener('click', function () {
                try { localStorage.setItem('cookie-notice-dismissed', '1'); } catch (e) {}
                box.hidden = true;
            });
        }
    })();
</script>
