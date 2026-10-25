<?php

use App\Support\SchedulerHeartbeat;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Herzschlag des Schedulers. Läuft minütlich mit `schedule:run` mit und legt
 * einen Zeitstempel ab. Nur daran lässt sich später erkennen, ob der Cron
 * überhaupt feuert – die Systemstatus-Seite (nur Administrator) liest den Wert.
 * Ohne laufenden Cron bleibt der Zeitstempel stehen und wird dort als
 * „überfällig" angezeigt.
 */
Schedule::call(fn () => SchedulerHeartbeat::pulse())
    ->everyMinute()
    ->name('scheduler-heartbeat');

/*
 * Selbstheilung des zwischengespeicherten Garantie-/Support-Endes. Läuft
 * einmal täglich; die eigentliche Aktualisierung passiert bereits sofort über
 * die Model-Events (Gerät speichern, Garantieform ändern). Setzt einen laufenden
 * Scheduler voraus (Cron: `php artisan schedule:run` minütlich).
 */
Schedule::command('assets:refresh-warranty-until')
    ->dailyAt('02:30')
    ->after(fn () => SchedulerHeartbeat::recordTask('assets:refresh-warranty-until'));

/*
 * Zeitgesteuerter Nachzug für virtuelle Assets: Ist das EOL-/Ablaufdatum
 * überschritten, wird der Status auf „ausgelaufen" gesetzt. Beim Speichern
 * erledigt das schon das saving-Event des Models; dieser Lauf fängt den reinen
 * Zeitablauf ohne Speichervorgang. Ebenfalls einen laufenden Scheduler nötig.
 */
Schedule::command('virtual-assets:expire')
    ->dailyAt('02:35')
    ->after(fn () => SchedulerHeartbeat::recordTask('virtual-assets:expire'));
