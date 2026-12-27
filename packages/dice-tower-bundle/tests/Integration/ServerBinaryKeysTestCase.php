<?php

declare(strict_types=1);

namespace Tilttek\DiceTowerBundle\Tests\Integration;

use DateTimeImmutable;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\DiceTowerBundle\Domain\Model\TowerCursor;
use Tilttek\DiceTowerBundle\Domain\Model\TowerDrop;
use Tilttek\DiceTowerBundle\Infrastructure\Doctrine\DoctrineTowerDropRepository;

/**
 * References that differ by case or accents on a real server read from the environment: what is kept under one is never
 * given for the other, and the tables of the version before are migrated with their rows kept.
 */
abstract class ServerBinaryKeysTestCase extends TestCase
{
    private ?EntityManager $entityManager = null;

    /**
     * The variable of the server's URL.
     */
    abstract protected function variable(): string;

    #[Override]
    protected function tearDown(): void
    {
        $this->entityManager?->getConnection()->close();
        $this->entityManager = null;
    }

    public function testTheTowerOfATableIsNeverThatOfAnother(): void
    {
        $entityManager = Server::fresh($this->variable());
        $this->entityManager = $entityManager;
        $this->fill($entityManager);
        $repository = new DoctrineTowerDropRepository($entityManager);

        foreach (['Müller', 'muller'] as $near) {
            self::assertSame([], $repository->latest($this->reference($near), 10));
            self::assertSame([], $repository->after($this->reference($near), 0, 10));
            self::assertNull($repository->at($this->reference($near), 1));
            self::assertSame(0, $repository->eraseRoller($this->reference($near)));
            self::assertSame(1, $repository->append($this->reference($near), 'bbbb', null, new DateTimeImmutable('2026-11-12 20:00:00 UTC'))->position());
        }

        self::assertCount(1, $repository->latest($this->reference('müller'), 10));
        self::assertSame(1, $repository->eraseRoller($this->reference('müller')));
    }

    public function testTheTablesOfTheVersionBeforeAreMigratedWithTheirRowsKept(): void
    {
        $entityManager = Server::before($this->variable());
        $this->entityManager = $entityManager;
        $connection = $entityManager->getConnection();
        $this->fill($entityManager);
        $manager = $connection->createSchemaManager();

        foreach (new SchemaTool($entityManager)->getSchemaFromMetadata($entityManager->getMetadataFactory()->getAllMetadata())->getTables() as $table) {
            $name = $table->getObjectName()->getUnqualifiedName()->getValue();
            $rows = $connection->fetchAllAssociative('SELECT * FROM '.$name);
            self::assertNotSame([], $rows, $name);

            $manager->alterTable($manager->createComparator()->compareTables($manager->introspectTableByUnquotedName($name), $table));

            self::assertTrue($manager->createComparator()->compareTables($manager->introspectTableByUnquotedName($name), $table)->isEmpty(), $name);
            self::assertEqualsCanonicalizing($rows, $connection->fetchAllAssociative('SELECT * FROM '.$name), $name);
        }

        foreach ([[TowerCursor::TABLE, 'tower_table'], [TowerDrop::TABLE, 'tower_table'], [TowerDrop::TABLE, 'roller']] as [$table, $column]) {
            self::assertSame([], $connection->fetchFirstColumn('SELECT '.$column.' FROM '.$table.' WHERE '.$column.' = ?', ['member:Müller']), $column);
            self::assertSame([], $connection->fetchFirstColumn('SELECT '.$column.' FROM '.$table.' WHERE '.$column.' = ?', ['member:muller']), $column);
            self::assertNotSame([], $connection->fetchFirstColumn('SELECT '.$column.' FROM '.$table.' WHERE '.$column.' = ?', ['member:müller']), $column);
        }
    }

    private function fill(EntityManager $entityManager): void
    {
        new DoctrineTowerDropRepository($entityManager)->append($this->reference('müller'), 'aaaa', $this->reference('müller'), new DateTimeImmutable('2026-11-12 20:00:00 UTC'));
        $entityManager->clear();
    }

    private function reference(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }
}
