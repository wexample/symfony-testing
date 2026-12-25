<?php

namespace Wexample\SymfonyTesting\Tests\Integration;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyTesting\Class\Scenario\ScenarioFixtures;
use Wexample\SymfonyTesting\Class\Scenario\TaskBinding;
use Wexample\SymfonyTesting\Enum\AccessExpectation;

class ScenarioFixturesTest extends TestCase
{
    private const string RESOURCES = __DIR__ . '/../Fixtures/App/Resources/';

    public function testReadsAFileWithItsImports(): void
    {
        $fixtures = ScenarioFixtures::fromFile(self::RESOURCES . 'note-review.yaml');

        $this->assertSame('login', $fixtures->loginRoute);
        $this->assertSame(['visitor', 'alice', 'carol', 'bob'], array_keys($fixtures->actors));
        $this->assertTrue($fixtures->getActor('visitor')->isAnonymous());
        $this->assertSame('bob', $fixtures->getActor('bob')->user);
        $this->assertSame(['writer' => ['alice'], 'reviewer' => ['bob']], $fixtures->lanes);

        $review = $fixtures->tasks['review'];
        $this->assertSame(TaskBinding::DO_SUBMIT, $review->do);
        $this->assertSame(['button' => 'Approve'], $review->doOptions);
        $this->assertSame([TaskBinding::DO_SUBMIT, ['button' => 'Reject']], $review->doOn(['flow_rejected']));
        $this->assertSame([TaskBinding::DO_SUBMIT, ['button' => 'Approve']], $review->doOn(['flow_approved']));

        $this->assertSame(AccessExpectation::NOT_FOUND, $fixtures->tasks['read_verdict']->expect['carol']);
    }

    public function testAListWrittenInAFileReplacesTheOneItImports(): void
    {
        $directory = sys_get_temp_dir() . '/scenario_fixtures_' . bin2hex(random_bytes(4));
        mkdir($directory);
        file_put_contents($directory . '/actors.yaml', <<<'YAML'
actors:
    admin: { user: bob, roles: [ROLE_ADMIN, ROLE_SUPER_ADMIN], with: { team: staff } }
    member: { user: alice }
lanes:
    reviewer: [admin, member]
explore:
    admin: { start: [admin_index, admin_users], skip: ['^/_', 'logout'] }
YAML);
        file_put_contents($directory . '/scenario.yaml', <<<'YAML'
imports: [actors.yaml]
actors:
    admin: { roles: [ROLE_USER], with: { desk: front } }
lanes:
    reviewer: [member]
explore:
    admin: { start: [home], skip: [] }
YAML);

        try {
            $fixtures = ScenarioFixtures::fromFile($directory . '/scenario.yaml');
        } finally {
            unlink($directory . '/actors.yaml');
            unlink($directory . '/scenario.yaml');
            rmdir($directory);
        }

        // A list is what the file says, whole: not its items laid over the
        // imported ones position by position, the administrator keeping a
        // role the file took away.
        $this->assertSame(['ROLE_USER'], $fixtures->getActor('admin')->roles);
        $this->assertSame(['reviewer' => ['member']], $fixtures->lanes);
        $this->assertSame(['home'], $fixtures->explore['admin']->start);
        $this->assertSame([], $fixtures->explore['admin']->skip);

        // What is keyed is still merged, key by key.
        $this->assertSame('bob', $fixtures->getActor('admin')->user);
        $this->assertSame(['team' => 'staff', 'desk' => 'front'], $fixtures->getActor('admin')->with);
        $this->assertSame('alice', $fixtures->getActor('member')->user);
    }

    public function testRefusesAnUnknownActor(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('lane writer: no actor dave');

        ScenarioFixtures::fromArray(['actors' => ['alice' => ['user' => 'alice']], 'lanes' => ['writer' => 'dave']]);
    }

    public function testRefusesAnUnknownExpectation(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('alice expects "maybe"');

        ScenarioFixtures::fromArray(['actors' => ['alice' => ['user' => 'alice']], 'access' => ['home' => ['expect' => ['alice' => 'maybe']]]]);
    }

    public function testRefusesAnUnknownKey(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('unknown key(s) users');

        ScenarioFixtures::fromArray(['users' => []]);
    }

    public function testDeniedGathersTheThreeRefusals(): void
    {
        foreach ([AccessExpectation::LOGIN, AccessExpectation::FORBIDDEN, AccessExpectation::NOT_FOUND] as $refusal) {
            $this->assertTrue(AccessExpectation::DENIED->accepts($refusal));
        }

        $this->assertFalse(AccessExpectation::DENIED->accepts(AccessExpectation::OK));
        $this->assertFalse(AccessExpectation::DENIED->accepts(null));
        $this->assertSame(AccessExpectation::LOGIN, AccessExpectation::fromResponse(302, true));
        $this->assertSame(AccessExpectation::OK, AccessExpectation::fromResponse(302, false));
        $this->assertNull(AccessExpectation::fromResponse(500, false));
    }
}
