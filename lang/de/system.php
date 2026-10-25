<?php

return [
    'title' => 'Systemstatus',

    'scheduler' => [
        'heading' => 'Aufgabenplaner (Scheduler)',
        'intro' => 'Der Cron ruft minütlich :command auf. Bleibt der Herzschlag aus, laufen die täglichen Wartungsaufgaben nicht – u. a. der automatische Ablauf virtueller Assets.',
        'last_pulse' => 'Letzter Herzschlag',
        'never' => 'Noch nie gelaufen',
        'active' => 'Aktiv',
        'stale' => 'Überfällig',
        'active_hint' => 'Der Scheduler hat sich in den letzten :minutes Minuten gemeldet.',
        'stale_hint' => 'Seit über :minutes Minuten kein Herzschlag – läuft der Cron (:command)?',
        'never_hint' => 'Es ist noch kein Herzschlag eingegangen. Cron einrichten, siehe Anleitung.',
    ],

    'jobs' => [
        'heading' => 'Geplante Wartungsaufgaben',
        'task' => 'Aufgabe',
        'command' => 'Befehl',
        'last_run' => 'Zuletzt ausgeführt',
        'never' => 'Noch nie',
    ],

    'tasks' => [
        'assets:refresh-warranty-until' => 'Garantieende neu berechnen (Selbstheilung des Caches)',
        'virtual-assets:expire' => 'Virtuelle Assets nach EOL auf „ausgelaufen“ setzen',
    ],
];
