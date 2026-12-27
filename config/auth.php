<?php

return [

    'defaults' => [
        'guard'     => 'web',
        'passwords' => 'users',
    ],

    'guards' => [
        'web' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],

        // Student portal guard — same users table, separate session namespace
        'student_portal' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],

        // Parent portal guard
        'parent_portal' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],

        // Alumni portal guard (SMS-code login)
        'alumni_portal' => [
            'driver'   => 'session',
            'provider' => 'users',
        ],
    ],

    'providers' => [
        'users' => [
            'driver' => 'eloquent',
            'model'  => App\Models\User::class,
        ],
    ],

    'passwords' => [
        'users' => [
            'provider' => 'users',
            'table'    => 'password_reset_tokens',
            'expire'   => 60,
            'throttle' => 60,
        ],
    ],

    'password_timeout' => 10800,

];
