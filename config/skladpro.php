<?php

return [
    // true — без токена API отвечает 401; false — открытый режим для разработки
    'auth_required' => env('API_AUTH_REQUIRED', true),
];
