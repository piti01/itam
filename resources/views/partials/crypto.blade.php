{{--
    Einbindung der clientseitigen Produkt-Key-Verschlüsselung.
    Setzt Konfiguration (Routen, CSRF, Übersetzungen) und lädt public/js/crypto.js.
    Über @once nur einmal je Seite, auch wenn mehrfach eingebunden.
--}}
@once
@push('scripts')
<script @cspNonce>
    window.PKCryptoConfig = {
        keyShowUrl: @json(route('crypto.key.show')),
        keyStoreUrl: @json(route('crypto.key.store')),
        csrf: @json(csrf_token()),
        i18n: {
            prompt_title: @json(__('crypto.prompt_title')),
            prompt_text: @json(__('crypto.prompt_text')),
            reveal_title: @json(__('crypto.reveal_title')),
            reveal_text: @json(__('crypto.reveal_text')),
            save_title: @json(__('crypto.save_title')),
            save_text: @json(__('crypto.save_text')),
            reveal: @json(__('crypto.reveal')),
            hide: @json(__('crypto.hide')),
            encrypt: @json(__('crypto.encrypt')),
            working: @json(__('crypto.working')),
            ok: @json(__('common.ok')),
            cancel: @json(__('common.cancel')),
            password_required: @json(__('crypto.password_required')),
            wrong_password: @json(__('crypto.wrong_password')),
            decrypt_failed: @json(__('crypto.decrypt_failed')),
            encrypt_failed: @json(__('crypto.encrypt_failed')),
            no_key: @json(__('crypto.no_key')),
            no_webcrypto: @json(__('crypto.no_webcrypto')),
            rewrap_wrong_password: @json(__('crypto.rewrap_wrong_password')),
            rewrap_failed: @json(__('crypto.rewrap_failed')),
        }
    };
</script>
<script src="{{ asset('js/crypto.js') }}" defer @integrity('js/crypto.js')></script>
@endpush
@endonce
