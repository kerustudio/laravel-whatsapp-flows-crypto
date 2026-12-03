<?php

declare(strict_types=1);

arch()->preset()->php();

arch()->preset()->security();

arch('every file declares strict types')
    ->expect('KeruStudio\WhatsAppFlowsCrypto\Laravel')
    ->toUseStrictTypes();

arch('classes are final')
    ->expect('KeruStudio\WhatsAppFlowsCrypto\Laravel')
    ->classes()
    ->toBeFinal();

arch('cryptography stays in the core package')
    ->expect('KeruStudio\WhatsAppFlowsCrypto\Laravel')
    ->not->toUse(['phpseclib3', 'openssl_encrypt', 'openssl_decrypt', 'openssl_private_decrypt', 'hash_hmac', 'hash_equals']);

arch('testing helpers are not used by production code')
    ->expect('KeruStudio\WhatsAppFlowsCrypto\Laravel\Testing')
    ->toOnlyBeUsedIn('KeruStudio\WhatsAppFlowsCrypto\Laravel\Testing');
