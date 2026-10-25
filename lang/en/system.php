<?php

return [
    'title' => 'System status',

    'scheduler' => [
        'heading' => 'Task scheduler',
        'intro' => 'Cron runs :command every minute. Without a heartbeat the daily maintenance jobs do not run – including the automatic expiry of virtual assets.',
        'last_pulse' => 'Last heartbeat',
        'never' => 'Never run',
        'active' => 'Active',
        'stale' => 'Overdue',
        'active_hint' => 'The scheduler checked in within the last :minutes minutes.',
        'stale_hint' => 'No heartbeat for more than :minutes minutes – is cron running (:command)?',
        'never_hint' => 'No heartbeat received yet. Set up cron, see the guide.',
    ],

    'jobs' => [
        'heading' => 'Scheduled maintenance jobs',
        'task' => 'Job',
        'command' => 'Command',
        'last_run' => 'Last run',
        'never' => 'Never',
    ],

    'tasks' => [
        'assets:refresh-warranty-until' => 'Recompute warranty end (self-healing cache)',
        'virtual-assets:expire' => 'Set virtual assets to “expired” after EOL',
    ],
];
