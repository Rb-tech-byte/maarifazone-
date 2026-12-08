<?php

return [
    'api_key' => env('WOLINET_API_KEY'),
    'base_url' => env('WOLINET_BASE_URL', 'https://lango.wolinet.com/v1'),
    'model' => env('WOLINET_MODEL', 'Wolinet Max'),
    'timeout' => (int) env('WOLINET_TIMEOUT', 60),
];

