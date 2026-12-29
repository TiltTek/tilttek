<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\OptimisticLockException;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\LootTables\Draw\LootDrawer;
use Tilttek\LootTables\Draw\PendingDraw;
use Tilttek\LootTablesBundle\Application\LootResults;
use Tilttek\LootTablesBundle\Domain\Exception\LootDrawRefused;
use Tilttek\LootTablesBundle\Domain\Model\LootDraw;
use Tilttek\LootTablesBundle\Domain\Repository\LootDrawRepository;
use Tilttek\LootTablesBundle\Infrastructure\Doctrine\DoctrineLootDrawRepository;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Shop;

/**
 * The draws on SQLite in memory, their table created from the mapping, each draw read back with the entity manager
 * cleared.
 */
#[CoversClass(DoctrineLootDrawRepository::class)]
#[CoversClass(LootDraw::class)]
final class DoctrineRepositoryTest extends RepositoryTestCase
{
    private ?EntityManager $entityManager = null;

    public function testTheTable(): void
    {
        $this->repository();
        $connection = $this->entityManager?->getConnection();
        self::assertNotNull($connection);

        $columns = array_column($connection->fetchAllAssociative(\sprintf('PRAGMA table_info(%s)', LootDraw::TABLE)), 'notnull', 'name');
        self::assertSame(['result', 'proof', 'drawn', 'revealed_at', 'offered_seed', 'offered_commitment', 'offered_box_commitment', 'offered_at', 'answer', 'answered_at', 'version', 'id', 'order_number', 'line', 'option_code', 'unit', 'drawer', 'seed', 'commitment', 'texts', 'box_commitment', 'created_at'], array_keys($columns));
        self::assertSame([0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 1, 1, 1, 1, 1, 1, 0, 0, 0, 0, 1], array_map(static fn (mixed $notNull): int => \is_int($notNull) ? $notNull : -1, array_values($columns)));
        $types = array_column($connection->fetchAllAssociative(\sprintf('PRAGMA table_info(%s)', LootDraw::TABLE)), 'type', 'name');
        self::assertSame(['VARCHAR(32)', 'VARCHAR(64)', 'VARCHAR(180)', 'VARCHAR(32)', 'INTEGER', 'VARCHAR(64)', 'VARCHAR(64)', 'VARCHAR(64)', 'VARCHAR(64)'], [$types['id'], $types['order_number'], $types['line'], $types['option_code'], $types['unit'], $types['drawer'], $types['seed'], $types['commitment'], $types['box_commitment']]);
        self::assertSame(['VARCHAR(64)', 'VARCHAR(64)', 'VARCHAR(64)', 'VARCHAR(16)'], [$types['offered_seed'], $types['offered_commitment'], $types['offered_box_commitment'], $types['answer']]);
        self::assertSame(['order_number'], array_column($connection->fetchAllAssociative("PRAGMA index_info('tilttek_loot_draw_order')"), 'name'));
    }

    public function testADrawCommittedBeforeTheBoxCommitmentIsRevealedAndVerifiedAgainstItsSeed(): void
    {
        $repository = $this->repository();
        $box = Shop::catalog()->box('starter');
        $draw = LootDraw::commit('1042', 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(str_repeat('ef', 32)), $box, null, new DateTimeImmutable('2026-11-08 10:00:00'));
        $repository->save($draw);
        // A row the migration added the column to: it holds no commitment to the box.
        $this->entityManager?->getConnection()->executeStatement(\sprintf('UPDATE %s SET box_commitment = NULL', LootDraw::TABLE));
        $this->clear();

        $earlier = $repository->get($draw->id());
        self::assertInstanceOf(LootDraw::class, $earlier);
        self::assertNull($earlier->boxCommitment());
        self::assertSame($earlier->commitment(), $earlier->shownCommitment());

        self::assertTrue($earlier->isBoundTo(Shop::catalog()->box('giant')));

        try {
            $earlier->offer(PendingDraw::restore(str_repeat('ab', 32)), $box, new DateTimeImmutable());
            self::fail('A draw bound to no box was offered a new commitment.');
        } catch (LootDrawRefused $lootDrawRefused) {
            self::assertEquals(LootDrawRefused::notCommitted('1042', 'product:shirt', 'loot', 1), $lootDrawRefused);
        }

        $earlier->reveal(new LootDrawer()->reveal($box, $earlier->pending(), $earlier->clientSeedOfReveal()), 'drawn', new DateTimeImmutable('2026-11-08 11:00:00'));
        self::assertTrue(new LootResults(Shop::drawers(), $repository, new LootDrawer())->verify($earlier));
    }

    public function testADrawChangedSinceItWasReadIsNotSaved(): void
    {
        [$repository, $draw] = $this->draws();
        $this->entityManager?->getConnection()->executeStatement(\sprintf('UPDATE %s SET version = version + 1 WHERE id = ?', LootDraw::TABLE), [$draw->id()]);
        $draw->accept(new DateTimeImmutable());

        try {
            $repository->save($draw);
            self::fail('An answer was saved over another one.');
        } catch (LootDrawRefused $lootDrawRefused) {
            self::assertSame(\sprintf('The draw %s changed since it was read: it was answered, offered or drawn meanwhile.', $draw->id()), $lootDrawRefused->getMessage());
            self::assertInstanceOf(OptimisticLockException::class, $lootDrawRefused->getPrevious());
        }
    }

    public function testAnotherEntityChangedMeanwhileIsNotBlamedOnTheDrawSaved(): void
    {
        [$repository, $draw, $other] = $this->draws();
        $this->entityManager?->getConnection()->executeStatement(\sprintf('UPDATE %s SET version = version + 1 WHERE id = ?', LootDraw::TABLE), [$other->id()]);
        $other->accept(new DateTimeImmutable());

        $this->expectException(OptimisticLockException::class);

        $repository->save($draw);
    }

    public function testATrailingSpaceNamesAnotherOrderWhereTheCollationIgnoresIt(): void
    {
        $entityManager = $this->entityManager();
        // SQLite's RTRIM stands for `utf8mb4_bin`, which pads: `A-1` and `A-1 ` are equal to the server.
        $entityManager->getClassMetadata(LootDraw::class)->getFieldMapping('orderNumber')->options = ['collation' => 'RTRIM'];
        $repository = $this->store($entityManager);

        foreach (['A-1 ', 'A-1'] as $number) {
            $repository->save(LootDraw::commit($number, 'product:shirt', 'loot', 1, 'loot-box:starter', PendingDraw::restore(str_repeat('ef', 32)), Shop::catalog()->box('starter'), null, new DateTimeImmutable('2026-11-08 10:00:00')));
        }

        self::assertSame(2, $entityManager->getRepository(LootDraw::class)->count(['orderNumber' => 'A-1']));

        foreach (['A-1 ', 'A-1'] as $number) {
            self::assertSame([$number], array_map(static fn (LootDraw $draw): string => $draw->orderNumber(), $repository->ofOrder($number)));
        }
    }

    /**
     * @return array{LootDrawRepository, LootDraw, LootDraw} the store, and two draws in it that await an answer
     */
    private function draws(): array
    {
        $repository = $this->repository();
        $box = Shop::catalog()->box('starter');
        $draws = array_map(static function (int $unit) use ($repository, $box): LootDraw {
            $draw = LootDraw::commit('1042', 'product:shirt', 'loot', $unit, 'loot-box:starter', PendingDraw::restore(str_repeat('ef', 32)), $box, null, new DateTimeImmutable());
            $draw->offer(PendingDraw::restore(str_repeat('fe', 32)), $box, new DateTimeImmutable());

            $repository->save($draw);

            return $draw;
        }, [1, 2]);

        return [$repository, ...$draws];
    }

    #[Override]
    protected function repository(): LootDrawRepository
    {
        return $this->store($this->entityManager());
    }

    #[Override]
    protected function clear(): void
    {
        $this->entityManager?->clear();
    }

    private function entityManager(): EntityManager
    {
        $configuration = ORMSetup::createAttributeMetadataConfig([\dirname(__DIR__, 3).'/src/Domain/Model'], true);
        $configuration->enableNativeLazyObjects(true);

        return $this->entityManager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $configuration);
    }

    private function store(EntityManager $entityManager): DoctrineLootDrawRepository
    {
        new SchemaTool($entityManager)->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        return new DoctrineLootDrawRepository($entityManager);
    }
}
