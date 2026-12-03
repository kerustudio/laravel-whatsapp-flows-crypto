<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Tests\TestCase;

beforeEach(function (): void {
    $this->keyDirectory = sys_get_temp_dir().'/flows-keys-'.bin2hex(random_bytes(4));
});

afterEach(function (): void {
    File::deleteDirectory($this->keyDirectory);
});

it('writes a key pair with a private key only the owner can read', function (): void {
    $this->artisan('whatsapp-flows:generate-keys', ['--path' => $this->keyDirectory])
        ->expectsOutputToContain('BEGIN PUBLIC KEY')
        ->expectsOutputToContain('WHATSAPP_FLOWS_PRIVATE_KEY_PATH='.$this->keyDirectory.'/private.pem')
        ->doesntExpectOutputToContain('PRIVATE KEY-----')
        ->assertSuccessful();

    expect(file_get_contents($this->keyDirectory.'/private.pem'))->toStartWith('-----BEGIN PRIVATE KEY-----')
        ->and(file_get_contents($this->keyDirectory.'/public.pem'))->toStartWith('-----BEGIN PUBLIC KEY-----');

    if (PHP_OS_FAMILY !== 'Windows') {
        expect(fileperms($this->keyDirectory.'/private.pem') & 0777)->toBe(0600);
    }
});

it('encrypts the private key with a passphrase', function (): void {
    $this->artisan('whatsapp-flows:generate-keys', ['--path' => $this->keyDirectory, '--passphrase' => 'secret'])
        ->expectsOutputToContain('WHATSAPP_FLOWS_PASSPHRASE')
        ->assertSuccessful();

    expect(file_get_contents($this->keyDirectory.'/private.pem'))->toStartWith('-----BEGIN ENCRYPTED PRIVATE KEY-----');
});

it('refuses to overwrite keys unless forced', function (): void {
    $this->artisan('whatsapp-flows:generate-keys', ['--path' => $this->keyDirectory])->assertSuccessful();
    $original = file_get_contents($this->keyDirectory.'/private.pem');

    $this->artisan('whatsapp-flows:generate-keys', ['--path' => $this->keyDirectory])->assertFailed();
    expect(file_get_contents($this->keyDirectory.'/private.pem'))->toBe($original);

    $this->artisan('whatsapp-flows:generate-keys', ['--path' => $this->keyDirectory, '--force' => true])->assertSuccessful();
    expect(file_get_contents($this->keyDirectory.'/private.pem'))->not->toBe($original);
});

it('prints the private key only when asked', function (): void {
    $this->artisan('whatsapp-flows:generate-keys', ['--path' => $this->keyDirectory, '--show-private' => true])
        ->expectsOutputToContain('BEGIN PRIVATE KEY')
        ->assertSuccessful();
});

it('prints the public key of the configured private key', function (): void {
    $line = explode("\n", TestCase::keyPair()->publicKeyPem)[1];

    $this->artisan('whatsapp-flows:public-key')->expectsOutputToContain($line)->assertSuccessful();
});

it('explains a missing private key when printing the public key', function (): void {
    config(['whatsapp-flows-crypto.private_key' => null]);

    $this->artisan('whatsapp-flows:public-key')->expectsOutputToContain('No WhatsApp Flows private key')->assertFailed();
});
