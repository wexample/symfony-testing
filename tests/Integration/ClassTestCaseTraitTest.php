<?php

namespace Wexample\SymfonyTesting\Tests\Integration;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyTesting\Helper\TestControllerHelper;
use Wexample\SymfonyTesting\Traits\ClassTestCaseTrait;

/**
 * A class is checked against the one standing for it elsewhere — its test,
 * its repository —, found by its name.
 */
class ClassTestCaseTraitTest extends TestCase
{
    use ClassTestCaseTrait;

    public function testACousinIsFoundByTheNameOfItsClass(): void
    {
        $this->assertClassHasCousin(
            TestControllerHelper::class,
            'Wexample\\SymfonyTesting\\Helper\\',
            'Helper',
            'Wexample\\SymfonyTesting\\Helper\\',
            'Helper'
        );
    }
}
