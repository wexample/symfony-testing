<?php

namespace Wexample\SymfonyTesting\Tests\Integration;

use PHPUnit\Framework\ExpectationFailedException;
use Symfony\Component\HttpFoundation\Response;
use Wexample\SymfonyTesting\Tests\AbstractApplicationTestCase;
use Wexample\SymfonyTesting\Traits\CommandTestCaseTrait;

/**
 * The helpers of a test opening pages and running commands, on the fixture
 * application: with what the package gives, and nothing an application adds.
 */
class ApplicationTestCaseTraitTest extends AbstractApplicationTestCase
{
    use CommandTestCaseTrait;

    /** @var list<mixed> what the helpers said, kept rather than printed */
    private array $logged = [];

    public function testAStatusThatIsNotTheOneExpectedIsAFailedAssertion(): void
    {
        $this->createGlobalClient();
        $this->go('/login');
        $failure = null;

        try {
            $this->assertStatusCodeEquals(Response::HTTP_NOT_FOUND);
        } catch (ExpectationFailedException $exception) {
            $failure = $exception;
        }

        $this->assertNotNull($failure, 'A page answering 200 was taken for a 404.');
        // The page met is said before the failure, for whoever reads it.
        $this->assertContains('<h1>Login</h1>', $this->logged);
    }

    public function testACommandOfTheApplicationIsFoundAndRun(): void
    {
        $tester = $this->createCommandTester('debug:router');
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();
        $this->assertStringContainsString('note_new', $tester->getDisplay());
    }

    public function log(
        string|array|object|null $message,
        string $color = '',
        ?int $indent = null
    ): void {
        $this->logged[] = $message;
    }
}
