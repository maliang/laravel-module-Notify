<?php
return [
    'models' => [
        'user' => env('NOTIFY_USER_MODEL', \Modules\Member\Models\Member::class),
    ],
    'fields' => [
        'user' => [
            'name' => 'nickname',
            'display' => 'nickname',
        ],
    ],
    'features' => [],
];
