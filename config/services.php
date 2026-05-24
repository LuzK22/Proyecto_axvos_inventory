<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
    ],

    'gemini' => [
        'key'   => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.0-flash'),
    ],

    /*
     * Sprint 1: whitelist de hosts que SafeHttp puede contactar para descargar
     * artefactos de ONLYOFFICE. Define como CSV en .env. Si está vacío, se
     * deriva del host configurado en ONLYOFFICE_DOCUMENT_SERVER_URL.
     */
    'onlyoffice' => [
        'allowed_hosts' => array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('ONLYOFFICE_ALLOWED_HOSTS', ''))
        ))) ?: array_values(array_filter([
            parse_url((string) env('ONLYOFFICE_DOCUMENT_SERVER_URL', ''), PHP_URL_HOST),
            parse_url((string) env('ONLYOFFICE_APP_PUBLIC_URL', ''), PHP_URL_HOST),
        ])),
        // En desarrollo (host.docker.internal, 127.0.0.1) se requiere allow_private=true.
        'allow_private_hosts' => (bool) env('ONLYOFFICE_ALLOW_PRIVATE_HOSTS', env('APP_ENV') !== 'production'),
    ],

];
