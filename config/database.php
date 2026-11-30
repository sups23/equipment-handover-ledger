<?php
return [
    'default' => 'sqlite',
    'connections' => [
        'sqlite' => [
            'driver' => 'sqlite',
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'foreign_key_constraints' => true,
            // Reserve the writer before reading state, so two clerks cannot open competing loans.
            'transaction_mode' => 'IMMEDIATE',
            'busy_timeout' => 5000,
        ],
    ],
];
