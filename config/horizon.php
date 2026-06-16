<?php

/*
|--------------------------------------------------------------------------
| Horizon Notification & Night-Mode configuration
|--------------------------------------------------------------------------
| These calls MUST be made inside a service provider (e.g. AppServiceProvider)
| after Horizon is booted — NOT at the top of this config file.
|
| In App\Providers\AppServiceProvider::boot():
|
|   if (class_exists(\Laravel\Horizon\Horizon::class)) {
|       \Laravel\Horizon\Horizon::routeMailNotificationsTo(config('horizon.notifications.email'));
|       \Laravel\Horizon\Horizon::routeSlackNotificationsTo(config('horizon.notifications.slack'), '#alerts');
|   }
*/

return [
    'notifications' => [
        'email' => env('HORIZON_EMAIL', 'tech@school.edu.gh'),
        'slack' => env('HORIZON_SLACK_WEBHOOK', ''),
        'sms'   => env('HORIZON_SMS_NUMBER', ''),
    ],
    'domain'    => env('HORIZON_DOMAIN'),
    'path'      => env('HORIZON_PATH', 'horizon'),
    'use'       => 'default',
    'prefix'    => env('HORIZON_PREFIX', 'school_erp_horizon:'),
    'middleware' => ['web', 'auth'],
    'waits'     => ['redis:default' => 60],
    'trim'      => [
        'recent'         => 60,
        'pending'        => 60,
        'completed'      => 60,
        'recent_failed'  => 1440,
        'failed'         => 10080,
        'monitored'      => 10080,
    ],
    'silenced'  => [],
    'metrics'   => [
        'trim_snapshots' => [
            'job'   => 24,
            'queue' => 24,
        ],
    ],
    'fast_termination' => false,
    'memory_limit' => (int) env('HORIZON_MEMORY_LIMIT', 256),
    'defaults'  => [
        'supervisor-1' => [
            'connection'   => 'redis',
            'queue'        => ['default'],
            'balance'      => 'simple',
            'autoScalingStrategy' => 'time',
            'maxProcesses' => 1,
            'maxTime'      => 0,
            'maxJobs'      => 0,
            'memory'       => 128,
            'tries'        => 3,
            'timeout'      => 60,
            'nice'         => 0,
        ],
    ],
    'environments' => [
        'production' => [
            'supervisor-default' => [
                'connection'   => 'redis',
                'queue'        => ['default'],
                'balance'      => 'auto',
                'autoScalingStrategy' => 'time',
                'minProcesses' => 1,
                'maxProcesses' => 5,
                'balanceMaxShift'    => 1,
                'balanceCooldown'    => 3,
                'memory'       => 128,
                'tries'        => 3,
                'timeout'      => 90,
            ],
            'supervisor-notifications' => [
                'connection'   => 'redis',
                'queue'        => ['notifications'],
                'balance'      => 'auto',
                'autoScalingStrategy' => 'time',
                'minProcesses' => 1,
                'maxProcesses' => 8,
                'balanceMaxShift'    => 2,
                'balanceCooldown'    => 3,
                'memory'       => 128,
                'tries'        => 3,
                'timeout'      => 60,
            ],
            'supervisor-imports' => [
                'connection'   => 'redis',
                'queue'        => ['imports'],
                'balance'      => 'simple',
                'maxProcesses' => 2,
                'memory'       => 256,
                'tries'        => 2,
                'timeout'      => 600,
            ],
            'supervisor-reports' => [
                'connection'   => 'redis',
                'queue'        => ['reports'],
                'balance'      => 'simple',
                'maxProcesses' => 2,
                'memory'       => 256,
                'tries'        => 2,
                'timeout'      => 600,
            ],
            'supervisor-emails' => [
                'connection'   => 'redis',
                'queue'        => ['emails'],
                'balance'      => 'auto',
                'autoScalingStrategy' => 'time',
                'minProcesses' => 1,
                'maxProcesses' => 4,
                'memory'       => 128,
                'tries'        => 3,
                'timeout'      => 90,
            ],
        ],
        'local' => [
            'supervisor-1' => [
                'connection'   => 'redis',
                'queue'        => ['default', 'notifications', 'imports', 'reports', 'emails'],
                'balance'      => 'simple',
                'maxProcesses' => 3,
                'memory'       => 128,
                'tries'        => 3,
                'timeout'      => 300,
            ],
        ],
    ],
];
