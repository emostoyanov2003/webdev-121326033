<?php
return [
    // Keep the original System1 environment names as aliases; no real keys ship in the project.
    'stripe'=>[
        'mode'=>env('STRIPE_MODE','demo'),
        'key'=>(env('STRIPE_KEY') ?: env('STRIPE_KEY_SYSTEM1','')),
        'secret'=>(env('STRIPE_SECRET') ?: env('STRIPE_SECRET_SYSTEM1','')),
        'webhook_secret'=>(env('STRIPE_WEBHOOK_SECRET') ?: env('STRIPE_WEBHOOK_SECRET_SYSTEM1','')),
    ],
    'google'=>[
        'client_id'=>env('GOOGLE_CLIENT_ID',''),
        'client_secret'=>env('GOOGLE_CLIENT_SECRET',''),
        'redirect_uri'=>env('GOOGLE_REDIRECT_URI',''),
    ],
    'ai'=>[
        'enabled'=>env('AI_ENABLED',false),
        'api_key'=>env('OPENAI_API_KEY',''),
        'model'=>env('OPENAI_MODEL','gpt-4o-mini'),
    ],
];
