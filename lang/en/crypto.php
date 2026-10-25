<?php

/*
|--------------------------------------------------------------------------
|  Client-side product key encryption
|--------------------------------------------------------------------------
|  Strings for the reveal dialog, the form and the password change. All
|  en-/decryption happens in the browser (public/js/crypto.js).
*/

return [

    // Password dialog
    'prompt_title' => 'Confirm password',
    'prompt_text' => 'Please enter your password to continue.',
    'reveal_title' => 'Show product key',
    'reveal_text' => 'Enter your password to reveal it.',
    'save_title' => 'Encrypt product key',
    'save_text' => 'Enter your password to encrypt it.',
    'password_required' => 'Please enter a password.',

    // Actions/status
    'reveal' => 'Show',
    'hide' => 'Hide',
    'encrypt' => 'Encrypt',
    'working' => 'Decrypting …',

    // Errors
    'wrong_password' => 'Wrong password.',
    'decrypt_failed' => 'Decryption failed.',
    'encrypt_failed' => 'Encryption failed.',
    'no_key' => 'No key material available.',
    'no_webcrypto' => 'Browser encryption unavailable (HTTPS only).',
    'rewrap_wrong_password' => 'The current password is wrong – your stored product keys could not be carried over.',
    'rewrap_failed' => 'The encrypted product keys could not be migrated to the new password.',

    // Form
    'field_hint' => 'Encrypted in your browser on save and readable only by you.',
    'field_existing_hint' => 'A key is already stored – leave empty to keep it.',
    'field_replace_placeholder' => 'Enter a new key to replace the stored one',

    // Display for non-owners
    'owner_only' => 'Readable only by :name',
    'owner_only_hint' => 'The product key is encrypted with the personal key of whoever entered it and cannot be decrypted by others.',

    // Server messages
    'key_exists' => 'Key material already exists.',

    // Hint in the password form
    'password_change_note' => 'You have encrypted product keys. Changing your password re-encrypts them for the new password in your browser – stay on the page while saving.',
];
