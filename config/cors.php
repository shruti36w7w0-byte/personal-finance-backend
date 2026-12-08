<?php

return [
    'paths' => ['api/*'],
        'allowed_origins' => [
        'http://localhost:4200',
        'http://127.0.0.1:4200',
    ],
    'allowed_methods' => ['*'],
    'allowed_headers' => ['*'],
    'supports_credentials' => true,
];
