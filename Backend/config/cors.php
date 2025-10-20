<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    |
    | Here you may configure your settings for cross-origin resource sharing
    | or "CORS". This determines what cross-origin operations may execute
    | in web browsers. You are free to adjust these settings as needed.
    |
    | To learn more: https://developer.mozilla.org/en-US/docs/Web/HTTP/CORS
    |
    */

    // Permitir CORS para todas las rutas API y específicamente para sensores
    'paths' => ['api/*', 'sanctum/csrf-cookie', 'sensores/*'],

    'allowed_methods' => ['*'], // Permitir todos los métodos

    'allowed_origins' => ['*'], // Permitir cualquier origen (ajustar si se requiere restringir)

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'], // Permitir todos los headers

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false, // No se requieren credenciales para sensores

];
