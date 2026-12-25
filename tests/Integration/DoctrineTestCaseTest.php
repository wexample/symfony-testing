<?php

namespace Wexample\SymfonyTesting\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Result;
use Doctrine\ORM\EntityManager;
use PHPUnit\Framework\TestCase;
use Wexample\SymfonyTesting\Traits\DoctrineTestCase;

/**
 * The rows a test writes are numbered apart from the application's, and
 * removed once it is over — played on a table kept here, which answers the
 * three statements the trait sends.
 */
class DoctrineTestCaseTest extends TestCase
{
    use DoctrineTestCase;

    /** @var list<int> the ids of the rows of the table */
    private array $ids = [];

    public function testTheRowsATestWroteAreTheOnesItsCleanUpRemoves(): void
    {
        $this->ids = [1, 2, 42];

        // As a test does: the increment set before it, its rows written,
        // the table cleaned after it.
        $start = $this->setTestingDatabaseIncrement('note');
        $this->assertSame(10000, $start);
        array_push($this->ids, $start, $start + 1);

        $this->cleanupFromStartingId('note');

        $this->assertSame([1, 2, 42], $this->ids);
    }

    public function testARowOfTheApplicationNumberedAsABoundaryIsKept(): void
    {
        $this->ids = [9999, 10000];

        // Cleaned first, as a test resetting its table does: nothing of the
        // application's goes.
        $this->cleanupFromStartingId('note');
        $this->assertSame([9999, 10000], $this->ids);

        // And the rows of the test start above it.
        $this->assertSame(20000, $this->setTestingDatabaseIncrement('note'));
    }

    public function testATableHoldingNothingYetStartsItsTestRowsApartToo(): void
    {
        $this->assertSame(10000, $this->setTestingDatabaseIncrement('note'));
    }

    /**
     * What the trait says as it goes, not printed here.
     */
    public function log(string $message): void
    {
    }

    public function getEntityManager(): EntityManager
    {
        $connection = $this->createStub(Connection::class);
        $connection->method('fetchOne')->willReturnCallback(
            fn (string $sql): ?int => $sql === 'SELECT MAX(id) FROM note' && $this->ids ? max($this->ids) : null
        );
        $connection->method('executeQuery')->willReturnCallback(function (string $sql): Result {
            if (preg_match('/^DELETE FROM note WHERE id >= (\d+)$/', $sql, $matches)) {
                $this->ids = array_values(array_filter($this->ids, static fn (int $id): bool => $id < (int) $matches[1]));
            } elseif (! preg_match('/^ALTER TABLE note AUTO_INCREMENT = \d+$/', $sql)) {
                $this->fail('Not a statement the table knows: ' . $sql);
            }

            return $this->createStub(Result::class);
        });

        $entityManager = $this->createStub(EntityManager::class);
        $entityManager->method('getConnection')->willReturn($connection);

        return $entityManager;
    }
}
