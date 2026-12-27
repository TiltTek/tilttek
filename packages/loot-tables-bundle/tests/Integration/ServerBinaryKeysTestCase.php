<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Integration;

use DateTimeImmutable;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Schema\Table;
use Doctrine\DBAL\Tools\DsnParser;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use PHPUnit\Framework\TestCase;
use Tilttek\LootTables\Draw\PendingDraw;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;
use Tilttek\LootTablesBundle\Infrastructure\Doctrine\BinaryKeysListener;
use Tilttek\LootTablesBundle\Infrastructure\Doctrine\DoctrineLootDrawRepository;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Shop;

/**
 * The orders `A-1` and `a-1` on a real server read from the environment: their draws are kept apart, and the table of the
 * version before is migrated with its rows kept.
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

    public function testAnOrderIsNeverGivenTheDrawsOfAnotherWhoseNumberDiffersByCase(): void
    {
        $entityManager = $this->fresh();
        $this->store($entityManager, 'A-1', 'product:TEA', 1);
        $repository = new DoctrineLootDrawRepository($entityManager);
        self::assertSame([], $repository->ofOrder('a-1'));

        $this->store($entityManager, 'a-1', 'product:TEA', 1);

        foreach (['A-1', 'a-1'] as $number) {
            self::assertSame([$number], array_map(static fn (LootDraw $draw): string => $draw->orderNumber(), $repository->ofOrder($number)));
        }
    }

    public function testATrailingSpaceNamesAnotherOrder(): void
    {
        $entityManager = $this->fresh();
        $this->store($entityManager, 'A-1', 'product:TEA', 1);

        self::assertSame([], new DoctrineLootDrawRepository($entityManager)->ofOrder('A-1 '));
    }

    public function testTheUnitsOfTwoLinesThatDifferByCaseAreNotMixed(): void
    {
        $entityManager = $this->fresh();

        foreach ([1, 2] as $unit) {
            $this->store($entityManager, 'A-1', 'product:TEA', $unit);
            $this->store($entityManager, 'A-1', 'product:tea', $unit);
        }

        $lines = array_map(static fn (LootDraw $draw): string => $draw->line(), new DoctrineLootDrawRepository($entityManager)->ofOrder('A-1'));
        self::assertCount(4, $lines);
        self::assertSame([$lines[0], $lines[2]], [$lines[1], $lines[3]]);
    }

    public function testATableOfTheVersionBeforeIsMigratedWithItsRowsKept(): void
    {
        $entityManager = $this->entityManager(new BinaryKeysListener());
        $connection = $entityManager->getConnection();
        $before = $this->entityManager();
        $this->createTable($entityManager, $this->table($before));
        $before->getConnection()->close();

        $this->store($entityManager, 'A-1', 'product:TEA', 1);
        $this->store($entityManager, 'a-1', 'product:TEA', 1);
        $read = static fn (): array => $connection->fetchAllAssociative('SELECT * FROM '.LootDraw::TABLE.' ORDER BY id');
        $rows = $read();
        self::assertCount(2, $rows);

        $manager = $connection->createSchemaManager();
        $table = $this->table($entityManager);
        $manager->alterTable($manager->createComparator()->compareTables($manager->introspectTableByUnquotedName(LootDraw::TABLE), $table));

        self::assertTrue($manager->createComparator()->compareTables($manager->introspectTableByUnquotedName(LootDraw::TABLE), $table)->isEmpty());
        self::assertSame($rows, $read());

        foreach (['order_number' => 'á-1', 'line' => 'product:tea', 'option_code' => 'Loot', 'drawer' => 'loot-box:Starter'] as $column => $value) {
            self::assertSame([], $connection->fetchFirstColumn('SELECT id FROM '.LootDraw::TABLE.' WHERE '.$column.' = ?', [$value]), $column);
        }

        self::assertCount(1, new DoctrineLootDrawRepository($entityManager)->ofOrder('a-1'));
    }

    private function store(EntityManager $entityManager, string $orderNumber, string $line, int $unit): void
    {
        new DoctrineLootDrawRepository($entityManager)->save(LootDraw::commit($orderNumber, $line, 'loot', $unit, 'loot-box:starter', PendingDraw::restore(str_repeat('ef', 32)), Shop::catalog()->box('starter'), null, new DateTimeImmutable('2026-12-01 10:00:00 UTC')));
        $entityManager->clear();
    }

    private function fresh(): EntityManager
    {
        $entityManager = $this->entityManager(new BinaryKeysListener());
        $this->createTable($entityManager, $this->table($entityManager));

        return $entityManager;
    }

    /**
     * Without the listener, the mapping is that of a version whose keys kept the default collation.
     */
    private function entityManager(?BinaryKeysListener $listener = null): EntityManager
    {
        $url = getenv($this->variable());

        if (!\is_string($url) || '' === $url) {
            self::markTestSkipped(\sprintf('Set %s to run this test against a real server.', $this->variable()));
        }

        $config = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__, 2).'/src/Domain/Model'], true);
        $config->enableNativeLazyObjects(true);

        $entityManager = new EntityManager(DriverManager::getConnection(new DsnParser(['mysql' => 'pdo_mysql', 'postgresql' => 'pdo_pgsql', 'postgres' => 'pdo_pgsql'])->parse($url)), $config);

        if ($listener instanceof BinaryKeysListener) {
            $entityManager->getEventManager()->addEventListener(Events::loadClassMetadata, $listener);
            $this->entityManager = $entityManager;
        }

        return $entityManager;
    }

    private function table(EntityManager $entityManager): Table
    {
        return new SchemaTool($entityManager)->getSchemaFromMetadata([$entityManager->getClassMetadata(LootDraw::class)])->getTable(LootDraw::TABLE);
    }

    /**
     * Only the bundle's table: the server is shared with the tests of other packages.
     */
    private function createTable(EntityManager $entityManager, Table $table): void
    {
        new SchemaTool($entityManager)->dropSchema([$entityManager->getClassMetadata(LootDraw::class)]);
        $entityManager->getConnection()->createSchemaManager()->createTable($table);
    }
}
