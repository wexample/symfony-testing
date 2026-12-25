<?php

namespace Wexample\SymfonyTesting\Traits;

use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Wexample\SymfonyTesting\Traits\Application\ApplicationTestCaseTrait;

trait CommandTestCaseTrait
{
    use ApplicationTestCaseTrait;

    protected function createCommandTester(string $command): CommandTester
    {
        // The console of the kernel the test runs on, booted when it is not
        // yet — unless the test case builds its own, which nothing here
        // gives it.
        $application = method_exists($this, 'createApplication')
            ? $this->createApplication()
            : new Application(static::$booted ? static::$kernel : static::bootKernel());

        if (class_exists($command)) {
            $command = $command::buildDefaultName();
        }

        $command = $application->find($command);

        return new CommandTester($command);
    }
}
