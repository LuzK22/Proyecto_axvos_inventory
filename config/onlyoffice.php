<?php

return [
    // Ejemplo: http://127.0.0.1:8080
    'document_server_url' => env('ONLYOFFICE_DOCUMENT_SERVER_URL', ''),

    // URL pública del app Laravel vista desde ONLYOFFICE (ej: http://host.docker.internal:8000).
    // Si está vacía, usa APP_URL.
    'app_public_url' => env('ONLYOFFICE_APP_PUBLIC_URL', ''),

    // Si ONLYOFFICE tiene JWT habilitado, define secreto y header.
    'jwt_secret' => env('ONLYOFFICE_JWT_SECRET', ''),
    'jwt_header' => env('ONLYOFFICE_JWT_HEADER', 'Authorization'),
    'jwt_prefix' => env('ONLYOFFICE_JWT_PREFIX', 'Bearer '),

    // Minutos de validez de enlaces firmados de archivo/callback.
    'signed_url_ttl' => (int) env('ONLYOFFICE_SIGNED_URL_TTL', 60),
];
