<?php

declare(strict_types=1);

namespace RobinsonRyan\Vendor\Tests;

use RobinsonRyan\Pact\PactServiceProvider;

/**
 * The suite with Pact installed, as an application that has it boots: Pact's
 * provider first, then hey-you's and this package's, each handing Pact its
 * shapes. Only the tests under tests/Pact pay for compiling them.
 */
abstract class PactTestCase extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [PactServiceProvider::class, ...parent::getPackageProviders($app)];
    }
}
