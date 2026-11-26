<?php

return [
    // Externally visible origin; paths are excluded by PasskeyService.
    'origin' => env('PASSKEY_ORIGIN'),
    'rp_id' => env('PASSKEY_RP_ID'),
    'timeout' => 120,
];
