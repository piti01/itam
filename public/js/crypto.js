/*
 * Clientseitige Produkt-Key-Verschlüsselung (Envelope-Verfahren).
 * -------------------------------------------------------------------------
 * Ziel: Produkt-Keys liegen serverseitig nur verschlüsselt vor. Weder das
 * Passwort noch der Master Key noch der Klartext-Key verlassen jemals den
 * Browser. Selbst wer die Datenbank stiehlt, kann die Keys nicht lesen.
 *
 * Aufbau:
 *   Passwort --PBKDF2--> KEK (Key-Encryption-Key)
 *   Master Key (MK, 256 bit, zufällig) --AES-GCM(KEK)--> wrapped_master_key
 *   Produkt-Key --AES-GCM(MK)--> product_key_cipher
 *
 * Beim Passwortwechsel wird nur der MK neu verpackt (siehe rewrapForPasswordChange),
 * die Produkt-Key-Chiffrate bleiben unangetastet.
 *
 * WICHTIGE GRENZE: Clientseitige Krypto schützt Daten IM RUHEZUSTAND (DB-Klau,
 * Backups). Sie kann einen dauerhaft kompromittierten, laufenden Server, der
 * manipuliertes JavaScript ausliefert, NICHT abwehren. Dafür braucht es
 * Serverhärtung, strenge CSP und Subresource Integrity.
 */
(function () {
    'use strict';

    var cfg = window.PKCryptoConfig || {};
    var i18n = cfg.i18n || {};
    var subtle = window.crypto && window.crypto.subtle;

    var VERSION = 1;
    var ITERATIONS = 600000;      // PBKDF2-Runden (bewusst hoch gegen Offline-Angriff)
    var KDF_ALGO = 'PBKDF2-SHA256';
    var IV_LEN = 12;              // AES-GCM Nonce
    var MK_LEN = 32;             // 256-bit Master Key
    var SALT_LEN = 16;
    var REVEAL_SECONDS = 15;     // Auto-Verbergen nach dem Anzeigen

    var enc = new TextEncoder();
    var dec = new TextDecoder();

    function t(key, fallback) {
        return (i18n && i18n[key]) || fallback || key;
    }

    if (!subtle) {
        // Ohne WebCrypto (z. B. unverschlüsseltes http) ist keine sichere
        // Verarbeitung möglich – Bedienelemente deaktivieren.
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('[data-pk-reveal] .pk-reveal-btn').forEach(function (b) {
                b.disabled = true;
                b.title = t('no_webcrypto', 'Verschlüsselung im Browser nicht verfügbar (nur über HTTPS).');
            });
        });
        return;
    }

    /* ----------------------------------------------------------------------
     |  Bytes <-> Base64
     * ------------------------------------------------------------------- */

    function randomBytes(n) {
        var b = new Uint8Array(n);
        window.crypto.getRandomValues(b);
        return b;
    }

    function b64encode(bytes) {
        var s = '';
        for (var i = 0; i < bytes.length; i++) s += String.fromCharCode(bytes[i]);
        return window.btoa(s);
    }

    function b64decode(str) {
        var s = window.atob(str);
        var bytes = new Uint8Array(s.length);
        for (var i = 0; i < s.length; i++) bytes[i] = s.charCodeAt(i);
        return bytes;
    }

    /* ----------------------------------------------------------------------
     |  Blob-Format: [version(1)] [iv(12)] [ciphertext+GCM-Tag] -> Base64
     * ------------------------------------------------------------------- */

    function packBlob(iv, cipher) {
        var out = new Uint8Array(1 + iv.length + cipher.length);
        out[0] = VERSION;
        out.set(iv, 1);
        out.set(cipher, 1 + iv.length);
        return b64encode(out);
    }

    function unpackBlob(b64) {
        var bytes = b64decode(b64);
        var version = bytes[0];
        if (version !== VERSION) {
            throw new Error('Unbekannte Schlüssel-Formatversion: ' + version);
        }
        return {
            iv: bytes.slice(1, 1 + IV_LEN),
            cipher: bytes.slice(1 + IV_LEN)
        };
    }

    /* ----------------------------------------------------------------------
     |  Schlüsselableitung & AES-GCM
     * ------------------------------------------------------------------- */

    function deriveKek(password, saltBytes, iterations) {
        return subtle.importKey('raw', enc.encode(password), 'PBKDF2', false, ['deriveKey'])
            .then(function (base) {
                return subtle.deriveKey(
                    { name: 'PBKDF2', salt: saltBytes, iterations: iterations, hash: 'SHA-256' },
                    base,
                    { name: 'AES-GCM', length: 256 },
                    false,
                    ['encrypt', 'decrypt']
                );
            });
    }

    function importMk(mkBytes) {
        return subtle.importKey('raw', mkBytes, 'AES-GCM', false, ['encrypt', 'decrypt']);
    }

    function aesEncrypt(key, plaintextBytes) {
        var iv = randomBytes(IV_LEN);
        return subtle.encrypt({ name: 'AES-GCM', iv: iv }, key, plaintextBytes)
            .then(function (ct) { return packBlob(iv, new Uint8Array(ct)); });
    }

    function aesDecrypt(key, b64) {
        var parts = unpackBlob(b64);
        return subtle.decrypt({ name: 'AES-GCM', iv: parts.iv }, key, parts.cipher)
            .then(function (pt) { return new Uint8Array(pt); });
    }

    /* ----------------------------------------------------------------------
     |  Server-Ablage des verpackten Master Keys
     * ------------------------------------------------------------------- */

    function csrfToken() {
        if (cfg.csrf) return cfg.csrf;
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }

    function fetchWrapped() {
        return fetch(cfg.keyShowUrl, {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(function (r) {
            if (r.status === 204) return null;
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json();
        });
    }

    function storeWrapped(payload) {
        return fetch(cfg.keyStoreUrl, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken()
            },
            credentials: 'same-origin',
            body: JSON.stringify(payload)
        }).then(function (r) {
            if (r.status === 409) {
                // Zwischenzeitlich (anderes Tab) angelegt – vorhandenen nehmen.
                return fetchWrapped().then(function (w) { return { conflict: true, wrapped: w }; });
            }
            if (!r.ok) throw new Error('HTTP ' + r.status);
            return r.json().then(function (j) { return { conflict: false, wrapped: j }; });
        });
    }

    function newKdfParams() {
        return {
            salt: randomBytes(SALT_LEN),
            iterations: ITERATIONS,
            algo: KDF_ALGO,
            version: VERSION
        };
    }

    /* ----------------------------------------------------------------------
     |  Master Key beschaffen
     |  - existiert eine Hülle: mit Passwort entpacken (falsches Passwort ->
     |    GCM-Fehler -> WrongPassword)
     |  - sonst: neuen MK erzeugen, verpacken, serverseitig ablegen
     * ------------------------------------------------------------------- */

    function WrongPassword() {
        var e = new Error(t('wrong_password', 'Falsches Passwort.'));
        e.code = 'WRONG_PASSWORD';
        return e;
    }

    function unwrapExisting(wrapped, password) {
        return deriveKek(password, b64decode(wrapped.kdf_salt), wrapped.kdf_iterations)
            .then(function (kek) { return aesDecrypt(kek, wrapped.wrapped_master_key); })
            .catch(function () { throw WrongPassword(); });
    }

    function getMasterKey(password) {
        return fetchWrapped().then(function (wrapped) {
            if (wrapped) {
                return unwrapExisting(wrapped, password);
            }
            // Erstmalige Einrichtung.
            var mk = randomBytes(MK_LEN);
            var p = newKdfParams();
            return deriveKek(password, p.salt, p.iterations)
                .then(function (kek) { return aesEncrypt(kek, mk); })
                .then(function (wrappedStr) {
                    return storeWrapped({
                        wrapped_master_key: wrappedStr,
                        kdf_salt: b64encode(p.salt),
                        kdf_iterations: p.iterations,
                        kdf_algo: p.algo,
                        scheme_version: p.version
                    });
                })
                .then(function (res) {
                    if (res.conflict && res.wrapped) {
                        // Anderes Tab hat parallel eingerichtet – dessen MK nutzen.
                        return unwrapExisting(res.wrapped, password);
                    }
                    return mk;
                });
        });
    }

    /* ----------------------------------------------------------------------
     |  Öffentliche High-Level-Operationen
     * ------------------------------------------------------------------- */

    function encryptProductKey(plaintext, password) {
        return getMasterKey(password)
            .then(importMk)
            .then(function (mkKey) { return aesEncrypt(mkKey, enc.encode(plaintext)); });
    }

    function decryptProductKey(cipherBlob, password) {
        return fetchWrapped().then(function (wrapped) {
            if (!wrapped) throw new Error(t('no_key', 'Kein Schlüsselmaterial vorhanden.'));
            return unwrapExisting(wrapped, password)
                .then(importMk)
                .then(function (mkKey) { return aesDecrypt(mkKey, cipherBlob); })
                .then(function (bytes) { return dec.decode(bytes); });
        });
    }

    // Beim Passwortwechsel: MK mit altem Passwort entpacken, mit neuem neu
    // verpacken. Liefert null, wenn (noch) kein Schlüsselmaterial existiert.
    function rewrapForPasswordChange(currentPassword, newPassword) {
        return fetchWrapped().then(function (wrapped) {
            if (!wrapped) return null;
            return unwrapExisting(wrapped, currentPassword).then(function (mk) {
                var p = newKdfParams();
                return deriveKek(newPassword, p.salt, p.iterations)
                    .then(function (kek) { return aesEncrypt(kek, mk); })
                    .then(function (wrappedStr) {
                        return {
                            wrapped_master_key: wrappedStr,
                            kdf_salt: b64encode(p.salt),
                            kdf_iterations: p.iterations,
                            kdf_algo: p.algo,
                            scheme_version: p.version
                        };
                    });
            });
        });
    }

    /* ----------------------------------------------------------------------
     |  Passwort-Dialog (Modal)
     * ------------------------------------------------------------------- */

    function promptPassword(opts) {
        opts = opts || {};
        return new Promise(function (resolve) {
            var overlay = document.createElement('div');
            overlay.className = 'pk-modal-overlay';
            overlay.innerHTML =
                '<div class="pk-modal" role="dialog" aria-modal="true" aria-labelledby="pk-modal-title" aria-describedby="pk-modal-text">' +
                '  <h2 class="pk-modal-title" id="pk-modal-title"></h2>' +
                '  <p class="pk-modal-text muted" id="pk-modal-text"></p>' +
                '  <input type="password" class="pk-modal-input" aria-labelledby="pk-modal-title" aria-describedby="pk-modal-error" autocomplete="current-password">' +
                '  <p class="pk-modal-error error" id="pk-modal-error" role="alert" style="display:none"></p>' +
                '  <div class="pk-modal-actions">' +
                '    <button type="button" class="btn btn-ghost pk-modal-cancel"></button>' +
                '    <button type="button" class="btn btn-primary pk-modal-ok"></button>' +
                '  </div>' +
                '</div>';

            overlay.querySelector('.pk-modal-title').textContent = opts.title || t('prompt_title', 'Passwort bestätigen');
            overlay.querySelector('.pk-modal-text').textContent = opts.text || t('prompt_text', 'Bitte Passwort eingeben, um fortzufahren.');
            overlay.querySelector('.pk-modal-cancel').textContent = t('cancel', 'Abbrechen');
            overlay.querySelector('.pk-modal-ok').textContent = opts.okLabel || t('ok', 'OK');

            var input = overlay.querySelector('.pk-modal-input');
            var errorEl = overlay.querySelector('.pk-modal-error');
            var okBtn = overlay.querySelector('.pk-modal-ok');
            var cancelBtn = overlay.querySelector('.pk-modal-cancel');

            var opener = document.activeElement;

            function close(value) {
                document.removeEventListener('keydown', onKey);
                overlay.remove();
                if (opener) opener.focus();
                resolve(value);
            }
            function onKey(e) {
                if (e.key === 'Escape') close(null);
                else if (e.key === 'Tab') trapFocus(e);
                else if (e.key === 'Enter' && document.activeElement === input) { e.preventDefault(); submit(); }
            }
            // Die Tabulatortaste bleibt im Dialog, solange er offen ist.
            function trapFocus(e) {
                var first = input, last = okBtn;
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
            function submit() {
                var v = input.value;
                if (!v) { showError(t('password_required', 'Bitte ein Passwort eingeben.')); return; }
                close(v);
            }
            function showError(msg) {
                errorEl.textContent = msg;
                errorEl.style.display = '';
            }

            okBtn.addEventListener('click', submit);
            cancelBtn.addEventListener('click', function () { close(null); });
            overlay.addEventListener('mousedown', function (e) { if (e.target === overlay) close(null); });
            document.addEventListener('keydown', onKey);

            document.body.appendChild(overlay);
            input.focus();
        });
    }

    /* ----------------------------------------------------------------------
     |  Produkt-Key anzeigen (Reveal)
     * ------------------------------------------------------------------- */

    function initReveal() {
        document.querySelectorAll('[data-pk-reveal]').forEach(function (wrap) {
            var btn = wrap.querySelector('.pk-reveal-btn');
            var mask = wrap.querySelector('.pk-mask');
            if (!btn || !mask) return;
            var cipher = wrap.getAttribute('data-cipher');
            var timer = null;
            var revealed = false;

            function hide() {
                if (timer) { clearTimeout(timer); timer = null; }
                mask.textContent = '••••••••••••';
                btn.textContent = t('reveal', 'Anzeigen');
                revealed = false;
            }

            btn.addEventListener('click', function () {
                if (revealed) { hide(); return; }

                promptPassword({
                    title: t('reveal_title', 'Produkt-Key anzeigen'),
                    text: t('reveal_text', 'Zum Anzeigen bitte Ihr Passwort eingeben.'),
                    okLabel: t('reveal', 'Anzeigen')
                }).then(function (password) {
                    if (password === null) return;
                    btn.disabled = true;
                    btn.textContent = t('working', 'Entschlüssele …');
                    decryptProductKey(cipher, password).then(function (plaintext) {
                        mask.textContent = plaintext;
                        btn.textContent = t('hide', 'Verbergen');
                        btn.disabled = false;
                        revealed = true;
                        timer = setTimeout(hide, REVEAL_SECONDS * 1000);
                    }).catch(function (err) {
                        btn.disabled = false;
                        btn.textContent = t('reveal', 'Anzeigen');
                        alert(err && err.code === 'WRONG_PASSWORD'
                            ? t('wrong_password', 'Falsches Passwort.')
                            : t('decrypt_failed', 'Entschlüsselung fehlgeschlagen.'));
                    });
                });
            });
        });
    }

    /* ----------------------------------------------------------------------
     |  Produkt-Key im Formular verschlüsseln (vor dem Absenden)
     * ------------------------------------------------------------------- */

    function initForm() {
        var form = document.querySelector('form[data-pk-form]');
        if (!form) return;
        var plain = document.getElementById('product_key_new');
        var hidden = document.getElementById('product_key_cipher');
        if (!plain || !hidden) return;

        var submitting = false;

        form.addEventListener('submit', function (e) {
            if (submitting) return;                 // zweiter Durchlauf nach Verschlüsselung

            var value = (plain.value || '').trim();
            if (!value) {
                // Kein neuer Key: Chiffrat-Feld nicht mitsenden, damit ein evtl.
                // bereits gespeicherter Key erhalten bleibt.
                hidden.removeAttribute('name');
                return;
            }

            e.preventDefault();

            promptPassword({
                title: t('save_title', 'Produkt-Key verschlüsseln'),
                text: t('save_text', 'Zum Verschlüsseln bitte Ihr Passwort eingeben.'),
                okLabel: t('encrypt', 'Verschlüsseln')
            }).then(function (password) {
                if (password === null) return;      // Abgebrochen: Formular nicht absenden
                encryptProductKey(value, password).then(function (cipherBlob) {
                    hidden.value = cipherBlob;
                    // Klartext aus dem DOM entfernen, bevor abgesendet wird.
                    plain.value = '';
                    plain.removeAttribute('name');
                    submitting = true;
                    form.submit();
                }).catch(function (err) {
                    alert(err && err.code === 'WRONG_PASSWORD'
                        ? t('wrong_password', 'Falsches Passwort.')
                        : t('encrypt_failed', 'Verschlüsselung fehlgeschlagen.'));
                });
            });
        });
    }

    /* ----------------------------------------------------------------------
     |  Passwortwechsel: Master Key neu verpacken (vor dem Absenden)
     * ------------------------------------------------------------------- */

    function initPasswordChange() {
        var form = document.querySelector('form[data-pk-password-form]');
        if (!form) return;
        var current = form.querySelector('#current_password');
        var next = form.querySelector('#password');
        if (!current || !next) return;

        var submitting = false;

        form.addEventListener('submit', function (e) {
            if (submitting) return;
            e.preventDefault();

            var cur = current.value, nw = next.value;
            if (!cur || !nw) { submitting = true; form.submit(); return; }

            rewrapForPasswordChange(cur, nw).then(function (rewrapped) {
                if (rewrapped) {
                    setHidden(form, 'wrapped_master_key', rewrapped.wrapped_master_key);
                    setHidden(form, 'kdf_salt', rewrapped.kdf_salt);
                    setHidden(form, 'kdf_iterations', String(rewrapped.kdf_iterations));
                    setHidden(form, 'kdf_algo', rewrapped.kdf_algo);
                    setHidden(form, 'scheme_version', String(rewrapped.scheme_version));
                }
                submitting = true;
                form.submit();
            }).catch(function (err) {
                if (err && err.code === 'WRONG_PASSWORD') {
                    alert(t('rewrap_wrong_password', 'Das aktuelle Passwort ist falsch – die gespeicherten Produkt-Keys konnten nicht übernommen werden.'));
                } else {
                    alert(t('rewrap_failed', 'Die verschlüsselten Produkt-Keys konnten nicht auf das neue Passwort umgestellt werden.'));
                }
            });
        });
    }

    function setHidden(form, name, value) {
        var el = form.querySelector('input[type="hidden"][name="' + name + '"]');
        if (!el) {
            el = document.createElement('input');
            el.type = 'hidden';
            el.name = name;
            form.appendChild(el);
        }
        el.value = value;
    }

    /* ----------------------------------------------------------------------
     |  Öffentliche API + Initialisierung
     * ------------------------------------------------------------------- */

    window.PKCrypto = {
        encryptProductKey: encryptProductKey,
        decryptProductKey: decryptProductKey,
        rewrapForPasswordChange: rewrapForPasswordChange,
        promptPassword: promptPassword
    };

    document.addEventListener('DOMContentLoaded', function () {
        initReveal();
        initForm();
        initPasswordChange();
    });
})();
