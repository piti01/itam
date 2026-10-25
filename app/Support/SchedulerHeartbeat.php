<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;

/**
 * Kleiner, persistenter Zeitstempel-Speicher rund um den Laravel-Scheduler.
 *
 * Der Scheduler selbst führt kein Protokoll darüber, ob und wann er lief.
 * Für Administratoren ist genau das aber die entscheidende Frage: Läuft der
 * Cron (`schedule:run` minütlich) überhaupt? Ohne ihn bleiben die täglichen
 * Wartungsläufe aus – u. a. der Auto-Ablauf virtueller Assets
 * (`virtual-assets:expire`) und die Garantie-Selbstheilung.
 *
 * Deshalb schreibt eine minütliche Aufgabe hier einen „Herzschlag", und jede
 * geplante Wartungsaufgabe ihren letzten Lauf. Ausgelesen wird das auf der
 * Systemstatus-Seite (nur Administrator).
 *
 * Gespeichert wird im Cache. Der Standard-Cache-Store ist die Datenbank
 * (persistent, übersteht Requests und Deployments); ein `cache:clear` setzt
 * die Werte zurück, der Herzschlag füllt sich binnen einer Minute neu.
 */
class SchedulerHeartbeat
{
    /** Herzschlag des minütlichen `schedule:run`. */
    private const HEARTBEAT_KEY = 'scheduler:heartbeat';

    /** Präfix für den letzten Lauf einer benannten Aufgabe. */
    private const TASK_PREFIX = 'scheduler:task:';

    /**
     * Gilt der Scheduler als aktiv? Der Cron läuft minütlich; ein paar Minuten
     * Puffer fangen Latenz, Überschneidungen und langsame Läufe ab.
     */
    public const STALE_AFTER_MINUTES = 5;

    /** Minütlicher Herzschlag – belegt, dass der Cron überhaupt feuert. */
    public static function pulse(): void
    {
        Cache::forever(self::HEARTBEAT_KEY, CarbonImmutable::now()->getTimestamp());
    }

    /** Letzten Lauf einer geplanten Aufgabe (z. B. `virtual-assets:expire`) festhalten. */
    public static function recordTask(string $task): void
    {
        Cache::forever(self::TASK_PREFIX.$task, CarbonImmutable::now()->getTimestamp());
    }

    /** Zeitpunkt des letzten Herzschlags – null, wenn der Scheduler noch nie lief. */
    public static function lastPulse(): ?CarbonImmutable
    {
        return self::read(self::HEARTBEAT_KEY);
    }

    /** Zeitpunkt des letzten Laufs einer benannten Aufgabe – null, wenn noch nie. */
    public static function lastTaskRun(string $task): ?CarbonImmutable
    {
        return self::read(self::TASK_PREFIX.$task);
    }

    /** Scheduler aktiv, wenn der letzte Herzschlag nicht zu lange her ist. */
    public static function isActive(): bool
    {
        $last = self::lastPulse();

        return $last !== null
            && $last->greaterThanOrEqualTo(CarbonImmutable::now()->subMinutes(self::STALE_AFTER_MINUTES));
    }

    private static function read(string $key): ?CarbonImmutable
    {
        $timestamp = Cache::get($key);

        return $timestamp === null ? null : CarbonImmutable::createFromTimestamp($timestamp);
    }
}
