<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Private key
    |--------------------------------------------------------------------------
    |
    | The RSA private key whose public half is uploaded to WhatsApp. Set the
    | PEM contents directly or a path to the PEM file; the contents win when
    | both are set. Generate a pair with `php artisan whatsapp-flows:generate-keys`.
    |
    */

    'private_key' => env('WHATSAPP_FLOWS_PRIVATE_KEY'),

    'private_key_path' => env('WHATSAPP_FLOWS_PRIVATE_KEY_PATH'),

    'passphrase' => env('WHATSAPP_FLOWS_PASSPHRASE'),

    /*
    |--------------------------------------------------------------------------
    | App secret
    |--------------------------------------------------------------------------
    |
    | The secret of the Meta app connected to your flows, used to verify the
    | X-Hub-Signature-256 header. While rotating it, list the old secrets as
    | a comma separated value so requests signed with them still pass.
    |
    */

    'app_secret' => env('WHATSAPP_FLOWS_APP_SECRET'),

    'previous_app_secrets' => array_values(array_filter(
        array_map(trim(...), explode(',', (string) env('WHATSAPP_FLOWS_PREVIOUS_APP_SECRETS', ''))),
        static fn (string $secret): bool => $secret !== '',
    )),

];
