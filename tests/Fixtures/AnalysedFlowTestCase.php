<?php

declare(strict_types=1);

namespace KeruStudio\WhatsAppFlowsCrypto\Laravel\Tests\Fixtures;

use KeruStudio\WhatsAppFlowsCrypto\Laravel\Testing\InteractsWithWhatsAppFlows;
use Orchestra\Testbench\TestCase;

/**
 * Lets static analysis check the InteractsWithWhatsAppFlows trait in the context of a real test case.
 */
abstract class AnalysedFlowTestCase extends TestCase
{
    use InteractsWithWhatsAppFlows;
}
