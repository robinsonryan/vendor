<?php

declare(strict_types=1);

use RobinsonRyan\Vendor\Tests\PactTestCase;
use RobinsonRyan\Vendor\Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');
uses(PactTestCase::class)->in('Pact');
