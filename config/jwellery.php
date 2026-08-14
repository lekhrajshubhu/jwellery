<?php

return [

    'api_prefix' => env(
        'JWELLERY_API_PREFIX',
        'api/v1'
    ),

    'jwt' => [

        'secret' => env(
            'JWELLERY_JWT_SECRET'
        ),

        'ttl' => (int) env(
            'JWELLERY_JWT_TTL',
            3600
        ),

        'issuer' => env(
            'JWELLERY_JWT_ISSUER',
            env('APP_URL')
        ),

    ],

];
