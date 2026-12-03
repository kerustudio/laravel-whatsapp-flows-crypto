<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use KeruStudio\WhatsAppFlowsCrypto\KeyPair;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'whatsapp-flows:generate-keys')]
final class GenerateKeysCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'whatsapp-flows:generate-keys
        {--passphrase= : Encrypt the private key with this passphrase}
        {--path= : Directory to write private.pem and public.pem to}
        {--force : Overwrite existing keys}
        {--show-private : Also print the private key}';

    /**
     * @var string
     */
    protected $description = 'Generate the RSA key pair for your WhatsApp Flows endpoint';

    public function handle(Filesystem $files): int
    {
        $directory = $this->stringOption('path') ?? storage_path('app/private/whatsapp-flows');
        $privatePath = $directory.DIRECTORY_SEPARATOR.'private.pem';
        $publicPath = $directory.DIRECTORY_SEPARATOR.'public.pem';

        if ($this->option('force') !== true && ($files->exists($privatePath) || $files->exists($publicPath))) {
            $this->components->error("Keys already exist in [{$directory}]. Use --force to overwrite them.");

            return self::FAILURE;
        }

        $passphrase = $this->stringOption('passphrase');
        $keyPair = KeyPair::generate($passphrase);

        $files->ensureDirectoryExists($directory, 0700);
        $files->put($privatePath, $keyPair->privateKeyPem);
        $files->chmod($privatePath, 0600);
        $files->put($publicPath, $keyPair->publicKeyPem);
        $files->chmod($publicPath, 0644);

        $this->components->info('WhatsApp Flows key pair generated.');
        $this->components->twoColumnDetail('Private key', $privatePath);
        $this->components->twoColumnDetail('Public key', $publicPath);

        $this->newLine();
        $this->line('Add to your .env file:');
        $this->line("  WHATSAPP_FLOWS_PRIVATE_KEY_PATH={$privatePath}");

        if ($passphrase !== null) {
            $this->line('  WHATSAPP_FLOWS_PASSPHRASE=<the passphrase you used>');
        }

        $this->newLine();
        $this->line('Upload this public key to WhatsApp:');
        $this->line($keyPair->publicKeyPem);

        if ($this->option('show-private') === true) {
            $this->line($keyPair->privateKeyPem);
        }

        return self::SUCCESS;
    }

    private function stringOption(string $name): ?string
    {
        $value = $this->option($name);

        return is_string($value) && $value !== '' ? $value : null;
    }
}
