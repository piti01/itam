<?php

/*
|--------------------------------------------------------------------------
|  Zentrale Konfiguration des IT-Assetmanagements
|--------------------------------------------------------------------------
|  Hier wird der "schlanke Kern" verdrahtet: Firmendaten fürs Etikett,
|  aktive Module/Plugins und die fachlichen Stammwerte (Status etc.).
*/

return [

    // Firmenname, der auf jedem Etikett gedruckt wird ("mein Firmenname").
    'company_name' => env('COMPANY_NAME', 'Mein IT-Service'),

    // Titel in Seitenleiste, Anmeldeseite und Browser-Tab.
    'app_title' => 'IT-Asset-Management',

    /*
    |--------------------------------------------------------------------
    |  Administrator-Zugang (nur für `php artisan db:seed`)
    |--------------------------------------------------------------------
    |  Bewusst hier und nicht per env() im Seeder: Sobald die Konfiguration
    |  zwischengespeichert ist (`php artisan config:cache`), liest Laravel
    |  die .env nicht mehr ein. Ein env()-Aufruf außerhalb einer
    |  Config-Datei liefert dann null – der Seeder würde das
    |  gesetzte Passwort stillschweigend übergehen. Über die Config gelesen, funktioniert
    |  es in beiden Zuständen gleich.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrator'),
        'email' => env('ADMIN_EMAIL', 'admin@example.de'),
        'password' => env('ADMIN_PASSWORD'),
    ],

    /*
    |--------------------------------------------------------------------
    |  Sprachen
    |--------------------------------------------------------------------
    |  Reihenfolge ist zugleich die Rangfolge beim Abgleich mit der
    |  Browservorgabe: Der erste Eintrag ist die Rückfallsprache.
    */
    'locales' => [
        'de' => 'Deutsch',
        'en' => 'English',
    ],

    // Präfix und Format der Inventar-Nummer (asset_tag) auf dem Sticker.
    'asset_tag' => [
        'prefix' => env('ASSET_TAG_PREFIX', 'AM'),
        'pad'    => 6, // AM-000123
    ],

    /*
    |--------------------------------------------------------------------
    |  Inventar-Nummer virtueller Assets (Software/Cloud/…)
    |--------------------------------------------------------------------
    |  Bewusst ein eigenes Präfix, damit sich eine Software-Lizenz auf den
    |  ersten Blick von einem Gerät unterscheiden lässt (z. B. VA-000042).
    |  Die Nummer liegt in einer eigenen Tabelle, kollidiert also nie mit
    |  den Geräte-Nummern.
    */
    'virtual_asset_tag' => [
        'prefix' => env('VIRTUAL_ASSET_TAG_PREFIX', 'VA'),
        'pad'    => 6,
    ],

    /*
    |--------------------------------------------------------------------
    |  Module / Plugins
    |--------------------------------------------------------------------
    |  Jeder Eintrag verweist auf einen ServiceProvider unter
    |  App\Modules\<Name>\<Name>ServiceProvider. Module einfach
    |  auskommentieren = deaktivieren. Neue Funktionsbereiche werden als
    |  eigenständiges Modul ergänzt, ohne den Kern zu verändern.
    */
    'modules' => [
        App\Modules\Assets\AssetsServiceProvider::class,
        App\Modules\VirtualAssets\VirtualAssetsServiceProvider::class,
        App\Modules\Administration\AdministrationServiceProvider::class,
    ],

    /*
    |--------------------------------------------------------------------
    |  Support-Übersicht
    |--------------------------------------------------------------------
    |  Anzahl Tage, ab der ein Gerät als "Support läuft bald aus" gilt.
    |  Bemessungsgrundlage ist das Garantie-/Support-Ende (warranty_until).
    */
    'support_warning_days' => env('SUPPORT_WARNING_DAYS', 90),

    /*
    |--------------------------------------------------------------------
    |  Alters-Filter (Geräteliste)
    |--------------------------------------------------------------------
    */
    'age_filters' => [5, 7, 10],

    /*
    |--------------------------------------------------------------------
    |  Etikettenformate (gängige Zebra-Größen, Breite × Höhe in mm)
    |--------------------------------------------------------------------
    |  qr = Kantenlänge des QR-Codes in mm (an Etikettenhöhe angepasst).
    |
    |  Die Werte sind bewusst 5 % kleiner als die ursprünglichen Rundmaße:
    |  Der QR-Code hat damit weniger Platz beansprucht und die Inventarnummer
    |  daneben passt wieder vollständig aufs Etikett.
    */
    'label_formats' => [
        // Standard-Inventaretikett (57,15 × 31,75 mm ≙ 2¼" × 1¼")
        'inventar-57' => ['label' => 'Inventaretikett 57,15 × 31,75 mm', 'w' => 57.15, 'h' => 31.75, 'qr' => 19],
        '50x25' => ['label' => 'Zebra 50 × 25 mm',  'w' => 50,  'h' => 25, 'qr' => 17.1],
        '57x32' => ['label' => 'Zebra 57 × 32 mm',  'w' => 57,  'h' => 32, 'qr' => 22.8],
        '51x25' => ['label' => 'Zebra 51 × 25 mm (2"×1")', 'w' => 51, 'h' => 25, 'qr' => 17.1],
        '38x19' => ['label' => 'Zebra 38 × 19 mm',  'w' => 38,  'h' => 19, 'qr' => 13.3],
        '25x25' => ['label' => 'Zebra 25 × 25 mm',  'w' => 25,  'h' => 25, 'qr' => 13.3],
        '70x25' => ['label' => 'Zebra 70 × 25 mm',  'w' => 70,  'h' => 25, 'qr' => 17.1],
        '102x25' => ['label' => 'Zebra 102 × 25 mm', 'w' => 102, 'h' => 25, 'qr' => 17.1],
    ],

    'default_label_format' => 'inventar-57',

    /*
    |--------------------------------------------------------------------
    |  Auflösung des Etikettendruckers (ZPL-Direktdruck)
    |--------------------------------------------------------------------
    |  203 dpi = 8 Punkte/mm (Zebra-Desktopdrucker, Standard),
    |  300 dpi = 12 Punkte/mm. Kommen die Etiketten zu groß oder zu klein
    |  heraus, ist hier der einzige Stellhebel.
    */
    'label_dpi' => env('LABEL_DPI', 203),

    /*
    |--------------------------------------------------------------------
    |  Support-Ereignis-Typen (Historie)
    |--------------------------------------------------------------------
    */
    'support_event_types' => ['incident', 'repair', 'maintenance', 'replacement', 'update', 'note'],

    /*
    |--------------------------------------------------------------------
    |  Geräte-Status (Lebenszyklus)
    |--------------------------------------------------------------------
    |  Schlüssel => [Label, Badge-Klasse]
    */
    'statuses' => [
        'in_use'    => ['badge' => 'badge-green'],
        'in_stock'  => ['badge' => 'badge-info'],
        'repair'    => ['badge' => 'badge-warn'],
        'retired'   => ['badge' => 'badge-gray'],
        'lost'      => ['badge' => 'badge-danger'],
        'stolen'    => ['badge' => 'badge-danger'],
    ],

    /*
    |--------------------------------------------------------------------
    |  Standard-Status neuer Geräte
    |--------------------------------------------------------------------
    |  Systemweite Vorgabe für frisch angelegte Geräte. Jeder Benutzer kann
    |  sich unter „Einstellungen" einen eigenen Standard wählen; solange er
    |  das nicht tut, greift dieser Wert.
    */
    'default_status' => 'in_use',

    /*
    |--------------------------------------------------------------------
    |  Virtuelle Assets (Software / Cloud / sonstige)
    |--------------------------------------------------------------------
    |  Typen des neuen Moduls „VirtualAssets". Je Typ ist hinterlegt, welche
    |  Zusatzfelder im Formular und in der Detailansicht erscheinen – der
    |  Kern bleibt schlank, ein neuer Typ ist nur ein weiterer Eintrag hier
    |  (plus die passenden Beschriftungen in lang/<locale>/virtual.php).
    |
    |  Verfügbare Felder: product_key, license_type, seats, version,
    |  publisher, provider, account_ref, recurring_cost, billing_cycle,
    |  host_ref, hostname, ip_address, os, vcpu, ram_gb, disk_gb.
    |  Kaufdatum, Ablauf-/EOL-Datum, Preis, Kategorie und Status gelten für
    |  alle Typen und stehen daher nicht in dieser Liste.
    */
    'virtual_asset_types' => [
        'software' => [
            'badge'  => 'badge-info',
            'fields' => ['publisher', 'version', 'product_key', 'license_type', 'seats'],
        ],
        'cloud' => [
            'badge'  => 'badge-green',
            'fields' => ['provider', 'account_ref', 'recurring_cost', 'billing_cycle'],
        ],
        // Cloud-Instanz bzw. virtuelle Maschine (AWS EC2, Azure VM, Proxmox …).
        'instance' => [
            'badge'  => 'badge-warn',
            'fields' => ['provider', 'host_ref', 'hostname', 'ip_address', 'os',
                         'vcpu', 'ram_gb', 'disk_gb', 'account_ref',
                         'recurring_cost', 'billing_cycle'],
        ],
        'virtual' => [
            'badge'  => 'badge-gray',
            'fields' => ['publisher', 'version'],
        ],
    ],

    /*
    |--------------------------------------------------------------------
    |  Status virtueller Assets (Lebenszyklus einer Lizenz/Instanz)
    |--------------------------------------------------------------------
    |  Bewusst getrennt von den Geräte-Status: eine Lizenz ist „aktiv" oder
    |  „ausgelaufen", nicht „in Reparatur".
    */
    'virtual_statuses' => [
        'active'   => ['badge' => 'badge-green'],
        'reserved' => ['badge' => 'badge-info'],
        'expired'  => ['badge' => 'badge-danger'],
        'retired'  => ['badge' => 'badge-gray'],
    ],

    /*
    |--------------------------------------------------------------------
    |  Abrechnungszyklen (Cloud-Assets)
    |--------------------------------------------------------------------
    */
    'billing_cycles' => ['monthly', 'yearly', 'once'],

];
