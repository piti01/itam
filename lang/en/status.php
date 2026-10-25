<?php

// Device statuses and support event types (keys from config/assetmanagement.php)
return [
    'in_use' => 'In use',
    'in_stock' => 'In stock',
    'repair' => 'Under repair',
    'retired' => 'Retired',
    'lost' => 'Lost',
    'stolen' => 'Stolen',

    // Virtual asset statuses (config/assetmanagement.php → virtual_statuses)
    'active' => 'Active',
    'reserved' => 'Reserved',
    'expired' => 'Expired',

    'event_incident' => 'Incident',
    'event_repair' => 'Repair',
    'event_maintenance' => 'Maintenance',
    'event_replacement' => 'Replacement',
    'event_update' => 'Update / configuration',
    'event_note' => 'Note',
];
