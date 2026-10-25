<?php

/*
|--------------------------------------------------------------------------
|  Clientseitige Produkt-Key-Verschlüsselung
|--------------------------------------------------------------------------
|  Texte für Reveal-Dialog, Formular und Passwortwechsel. Ent-/Verschlüsselung
|  läuft ausschließlich im Browser (public/js/crypto.js).
*/

return [

    // Passwort-Dialog
    'prompt_title' => 'Passwort bestätigen',
    'prompt_text' => 'Bitte Passwort eingeben, um fortzufahren.',
    'reveal_title' => 'Produkt-Key anzeigen',
    'reveal_text' => 'Zum Anzeigen bitte Ihr Passwort eingeben.',
    'save_title' => 'Produkt-Key verschlüsseln',
    'save_text' => 'Zum Verschlüsseln bitte Ihr Passwort eingeben.',
    'password_required' => 'Bitte ein Passwort eingeben.',

    // Aktionen/Status
    'reveal' => 'Anzeigen',
    'hide' => 'Verbergen',
    'encrypt' => 'Verschlüsseln',
    'working' => 'Entschlüssele …',

    // Fehler
    'wrong_password' => 'Falsches Passwort.',
    'decrypt_failed' => 'Entschlüsselung fehlgeschlagen.',
    'encrypt_failed' => 'Verschlüsselung fehlgeschlagen.',
    'no_key' => 'Kein Schlüsselmaterial vorhanden.',
    'no_webcrypto' => 'Verschlüsselung im Browser nicht verfügbar (nur über HTTPS).',
    'rewrap_wrong_password' => 'Das aktuelle Passwort ist falsch – die gespeicherten Produkt-Keys konnten nicht übernommen werden.',
    'rewrap_failed' => 'Die verschlüsselten Produkt-Keys konnten nicht auf das neue Passwort umgestellt werden.',

    // Formular
    'field_hint' => 'Wird beim Speichern in Ihrem Browser verschlüsselt und nur für Sie lesbar hinterlegt.',
    'field_existing_hint' => 'Es ist bereits ein Key hinterlegt – leer lassen, um ihn zu behalten.',
    'field_replace_placeholder' => 'Neuen Key eingeben, um den gespeicherten zu ersetzen',

    // Anzeige für Nicht-Eigentümer
    'owner_only' => 'Nur für :name lesbar',
    'owner_only_hint' => 'Der Produkt-Key ist mit dem persönlichen Schlüssel des Erfassers verschlüsselt und für andere nicht entschlüsselbar.',

    // Server-Meldungen
    'key_exists' => 'Es ist bereits Schlüsselmaterial hinterlegt.',

    // Hinweis im Passwort-Formular
    'password_change_note' => 'Sie haben verschlüsselte Produkt-Keys. Beim Passwortwechsel werden diese in Ihrem Browser auf das neue Passwort umgestellt – bleiben Sie deshalb während des Speicherns auf der Seite.',
];
