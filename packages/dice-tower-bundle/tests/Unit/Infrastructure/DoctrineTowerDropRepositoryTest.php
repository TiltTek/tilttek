<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Driver\Middleware;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Column;
use Doctrine\DBAL\Schema\Name\UnqualifiedName;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestWith;
use Tilttek\DiceTowerBundle\Domain\Contract\TowerDropRepository;
use Tilttek\DiceTowerBundle\Domain\Model\TowerCursor;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;
use Tilttek\DiceTowerBundle\Infrastructure\Doctrine\DoctrineTowerDropRepository;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\CursorCreatedMeanwhile;
use Tilttek\DiceTowerBundle\Tests\Unit\Fixture\Tower;

/**
 * The log on SQLite in memory, its tables created from the mapping, each drop read back with the entity manager
 * cleared.
 */
#[CoversClass(DoctrineTowerDropRepository::class)]
#[CoversClass(TowerDrop::class)]
#[CoversClass(TowerCursor::class)]
final class DoctrineTowerDropRepositoryTest extends TowerDropRepositoryTestCase
{
    private ?EntityManager $entityManager = null;

    public function testTheTables(): void
    {
        $this->repository();
        $schemaManager = $this->entityManager?->getConnection()->createSchemaManager();
        $drops = $schemaManager?->introspectTableByUnquotedName(TowerDrop::TABLE);
        $cursors = $schemaManager?->introspectTableByUnquotedName(TowerCursor::TABLE);

        self::assertNotNull($drops);
        self::assertSame(['"tower_table"', '"position"', '"roll"', '"roller"', '"dropped_at"'], array_map(static fn (Column $column): string => $column->getObjectName()->toString(), $drops->getColumns()));
        self::assertSame(['"tower_table"', '"position"'], array_map(static fn (UnqualifiedName $name): string => $name->toString(), $drops->getPrimaryKeyConstraint()?->getColumnNames() ?? []));
        self::assertFalse($drops->getColumn('position')->getAutoincrement());
        self::assertFalse($drops->getColumn('roller')->getNotnull());
        self::assertSame(320, $drops->getColumn('tower_table')->getLength());
        self::assertSame(320, $drops->getColumn('roller')->getLength());
        self::assertSame(32, $drops->getColumn('roll')->getLength());
        self::assertNotNull($cursors);
        self::assertSame(['"tower_table"', '"last_position"', '"generation"'], array_map(static fn (Column $column): string => $column->getObjectName()->toString(), $cursors->getColumns()));
        self::assertSame(['"tower_table"'], array_map(static fn (UnqualifiedName $name): string => $name->toString(), $cursors->getPrimaryKeyConstraint()?->getColumnNames() ?? []));
        self::assertSame(320, $cursors->getColumn('tower_table')->getLength());
    }

    #[TestWith([TowerCursor::LAST_POSITION])]
    #[TestWith([TowerCursor::GENERATION])]
    public function testACursorCreatedByAnotherProcessMeanwhileIsAdvanced(string $column): void
    {
        $repository = $this->repository(new CursorCreatedMeanwhile(\sprintf("INSERT INTO %s VALUES ('table:7', 4, 4)", TowerCursor::TABLE)));

        $value = TowerCursor::LAST_POSITION === $column
            ? $repository->append(Tower::table(), 'aaaa', null, new DateTimeImmutable('2026-11-12 20:00:00'))->position()
            : $repository->renew(Tower::table());

        self::assertSame(5, $value);
        self::assertSame(TowerCursor::GENERATION === $column ? 5 : 4, $repository->generation(Tower::table()));
    }

    #[Override]
    protected function repository(Middleware ...$middlewares): TowerDropRepository
    {
        $configuration = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__, 3).'/src/Domain/Model'], true);
        $configuration->enableNativeLazyObjects(true);
        $configuration->setMiddlewares($middlewares);

        $this->entityManager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $configuration), $configuration);
        new SchemaTool($this->entityManager)->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());

        return new DoctrineTowerDropRepository($this->entityManager);
    }

    #[Override]
    protected function clear(): void
    {
        $this->entityManager?->clear();
    }
}
