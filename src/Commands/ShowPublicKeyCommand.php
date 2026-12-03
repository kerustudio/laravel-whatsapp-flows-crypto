<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Commands;

use Illuminate\Console\Command;
use KeruStudio\WhatsAppFlowsCrypto\Exceptions\FlowCryptoException;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Resolvers\ConfigPrivateKeyResolver;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'whatsapp-flows:public-key')]
final class ShowPublicKeyCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'whatsapp-flows:public-key';

    /**
     * @var string
     */
    protected $description = 'Print the public key of the configured WhatsApp Flows private key';

    public function handle(ConfigPrivateKeyResolver $resolver): int
    {
        try {
            $this->line($resolver->privateKey()->publicKey());
        } catch (FlowCryptoException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
