<?php

declare(strict_types=1);

use App\Processes\OrderFulfilment;

// Only what differs from the defaults of dskripchenko/laravel-admin-process.
return [
    // The "Start" form on the diagram page opens with this context.
    'startable' => [
        OrderFulfilment::class => [
            'order' => 'DEMO-0001',
            'customer' => 'Walk-in customer',
            'total' => '49.00',
            'card' => 'ok',
            'backordered' => false,
        ],
    ],
];
