<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Unit\Infrastructure;

use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Name\UnqualifiedName;
use Doctrine\DBAL\Schema\Schema;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\PlayInsightsBundle\Application\Contract\TallyStore;
use Tilttek\PlayInsightsBundle\Domain\Tally;
use Tilttek\PlayInsightsBundle\Domain\TallyKey;
use Tilttek\PlayInsightsBundle\Domain\TallyKind;
use Tilttek\PlayInsightsBundle\Infrastructure\Doctrine\DbalTallyStore;
use Tilttek\PlayInsightsBundle\Infrastructure\Doctrine\PlayInsightsTables;
use Tilttek\PlayInsightsBundle\Tests\Unit\Fixture\RacingConnection;
use UnexpectedValueException;

/**
 * The counts on SQLite, their table created from the schema the bundle adds.
 */
#[CoversClass(DbalTallyStore::class)]
#[CoversClass(PlayInsightsTables::class)]
final class DbalTallyStoreTest extends TallyStoreTestCase
{
    private ?RacingConnection $connection = null;

    public function testTheTableHasNoColumnForAPersonOrASession(): void
    {
        $this->store();
        $table = $this->connection()->createSchemaManager()->introspectTableByUnquotedName(PlayInsightsTables::TALLIES);

        self::assertSame(['"kind"', '"day"', '"name"', '"part"', '"outcome"', '"total"'], array_map(static fn (Column $column): string => $column->getObjectName()->toString(), $table->getColumns()));
        self::assertSame([16, 10, 64, 64, 16], [$table->getColumn('kind')->getLength(), $table->getColumn('day')->getLength(), $table->getColumn('name')->getLength(), $table->getColumn('part')->getLength(), $table->getColumn('outcome')->getLength()]);
        self::assertTrue($table->getColumn('day')->getFixed());
        self::assertSame(['"kind"', '"day"', '"name"', '"part"', '"outcome"'], array_map(static fn (UnqualifiedName $column): string => $column->toString(), $table->getPrimaryKeyConstraint()?->getColumnNames() ?? []));
    }

    public function testASchemaThatHasTheTableIsLeftAsItIs(): void
    {
        $schema = PlayInsightsTables::configure($this->emptySchema());

        self::assertSame($schema, PlayInsightsTables::configure($schema));
    }

    public function testARowInsertedMeanwhileIsIncrementedInstead(): void
    {
        $store = $this->store();
        $this->connection()->racedTotal = 10;

        $this->connection()->beginTransaction();
        $store->add(TallyKey::die('d6'), '2026-12-10', 3);
        self::assertTrue($this->connection()->isTransactionActive());
        $this->connection()->commit();

        self::assertEquals([new Tally(TallyKey::die('d6'), '2026-12-10', 13)], $store->between(TallyKind::Die, '2026-12-10', '2026-12-10'));
    }

    public function testATotalThatIsNotANumberIsRefused(): void
    {
        $store = $this->store();
        $this->connection()->insert(PlayInsightsTables::TALLIES, ['kind' => 'die', 'day' => '2026-12-10', 'name' => 'd6', 'part' => '', 'outcome' => '', 'total' => 'many']);

        $this->expectExceptionObject(new UnexpectedValueException('The total of a row holds string.'));

        $store->between(TallyKind::Die, '2026-12-10', '2026-12-10');
    }

    private function connection(): RacingConnection
    {
        self::assertNotNull($this->connection);

        return $this->connection;
    }

    private function emptySchema(): Schema
    {
        return DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true])->createSchemaManager()->introspectSchema();
    }

    #[Override]
    protected function store(): TallyStore
    {
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true, 'wrapperClass' => RacingConnection::class]);
        self::assertInstanceOf(RacingConnection::class, $connection);
        $connection->createSchemaManager()->createTable(PlayInsightsTables::configure($this->emptySchema())->getTable(PlayInsightsTables::TALLIES));
        $this->connection = $connection;

        return new DbalTallyStore($connection);
    }
}
