<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| The mascot on the stand
|--------------------------------------------------------------------------
| Only what differs from the defaults of dskripchenko/laravel-admin-mascot.
| The lens comments on slow requests for people who hold admin.mascot.lens
| (the administrator account); the question to a language model stays off,
| because the stand has no model behind it.
*/
return [
    'lens' => true,
    'help' => [
        'search' => true,
        'ask' => false,
        'ask_per_minute' => 5,
        'ask_per_day' => 50,
        'support' => [
            'type' => 'link',
            'target' => 'https://github.com/dskripchenko/laravel-admin-demo/issues',
            'label' => ['en' => 'Report a problem with the stand', 'ru' => 'Сообщить о проблеме со стендом'],
        ],
    ],
];
