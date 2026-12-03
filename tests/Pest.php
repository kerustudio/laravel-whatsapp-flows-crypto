<?php

declare(strict_types=1);

use KeruStudio\WhatsAppFlowsCrypto\Laravel\Testing\InteractsWithWhatsAppFlows;
use KeruStudio\WhatsAppFlowsCrypto\Laravel\Tests\TestCase;

uses(TestCase::class, InteractsWithWhatsAppFlows::class)->in(__DIR__);
