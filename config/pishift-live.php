<?php

return [
    // The project's API key (plk_…). Server-side only: never ship it in an app.
    'key' => env('PISHIFT_LIVE_KEY'),

    'url' => env('PISHIFT_LIVE_URL', 'https://api.live.pishift.co'),

    // The project's webhook signing secret (whsec_…), for VerifyPiShiftWebhook.
    'webhook_secret' => env('PISHIFT_LIVE_WEBHOOK_SECRET'),

    'timeout' => env('PISHIFT_LIVE_TIMEOUT', 10),
];
