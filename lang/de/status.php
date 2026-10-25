<?php

// Geräte-Status und Support-Ereignisarten (Schlüssel aus config/assetmanagement.php)
return [
    'in_use' => 'Im Einsatz',
    'in_stock' => 'Auf Lager',
    'repair' => 'In Reparatur',
    'retired' => 'Ausgemustert',
    'lost' => 'Verloren',
    'stolen' => 'Gestohlen',

    // Status virtueller Assets (config/assetmanagement.php → virtual_statuses)
    'active' => 'Aktiv',
    'reserved' => 'Reserviert',
    'expired' => 'Ausgelaufen',

    'event_incident' => 'Störung',
    'event_repair' => 'Reparatur',
    'event_maintenance' => 'Wartung',
    'event_replacement' => 'Austausch',
    'event_update' => 'Update / Konfiguration',
    'event_note' => 'Notiz',
];
