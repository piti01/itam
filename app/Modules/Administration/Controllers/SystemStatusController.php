<?php

namespace App\Modules\Administration\Controllers;

use App\Http\Controllers\Controller;
use App\Support\SchedulerHeartbeat;
use Illuminate\Contracts\View\View;

/**
 * Systemstatus für Administratoren – zeigt derzeit, ob der Laravel-Scheduler
 * läuft und wann die geplanten Wartungsaufgaben zuletzt ausgeführt wurden.
 *
 * Die Routen liegen bereits hinter der admin-Middleware; der zusätzliche
 * Gate-Check ist die zweite, unabhängige Schranke (analog zu den übrigen
 * Administrationsseiten).
 */
class SystemStatusController extends Controller
{
    /**
     * Geplante Wartungsaufgaben, deren letzter Lauf angezeigt wird. Schlüssel =
     * Aufgabenname wie in routes/console.php an SchedulerHeartbeat::recordTask
     * übergeben.
     */
    private const TASKS = [
        'assets:refresh-warranty-until',
        'virtual-assets:expire',
    ];

    public function index(): View
    {
        $this->authorize('view-system-status');

        $tasks = [];

        foreach (self::TASKS as $task) {
            $tasks[] = [
                'command' => $task,
                'label' => __('system.tasks.'.$task),
                'last_run' => SchedulerHeartbeat::lastTaskRun($task),
            ];
        }

        return view('admin::system.index', [
            'lastPulse' => SchedulerHeartbeat::lastPulse(),
            'schedulerActive' => SchedulerHeartbeat::isActive(),
            'staleAfterMinutes' => SchedulerHeartbeat::STALE_AFTER_MINUTES,
            'tasks' => $tasks,
        ]);
    }
}
