<?php

declare(strict_types=1);

namespace Tilttek\PointsBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use Tilttek\Points\Account;
use Tilttek\Points\Exception\InsufficientPoints;
use Tilttek\Points\LotsCheckpoint;
use Tilttek\Points\Movement;
use Tilttek\Points\MovementKey;
use Tilttek\Points\MovementKind;
use Tilttek\Points\Recorded;
use Tilttek\PointsBundle\Infrastructure\Doctrine\DbalLedger;
use Tilttek\PointsBundle\Infrastructure\Doctrine\PointsTables;

/**
 * Two members whose identifiers differ by final spaces only, on a database that ignores them: neither reads, spends nor
 * erases the points of the other.
 */
abstract class FinalSpacesTestCase extends TestCase
{
    protected Connection $connection;

    /**
     * A connection to the tables of the bundle, empty.
     */
    abstract protected function connection(): Connection;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = $this->connection();
    }

    public function testTheBalanceAndTheMovementsOfAMemberAreNeverThoseOfAnother(): void
    {
        $ledger = new DbalLedger($this->connection);
        [$ann, $spaced, $bo] = [Account::member($this->member('ann')), Account::member($this->member('ann ')), Account::member($this->member('bo'))];
        $manual = Account::issuance('manual');
        $ledger->append($this->movement('a', MovementKind::Granted, $manual, $ann, 30), $this->at());
        $ledger->append($this->movement('b', MovementKind::Granted, $manual, $spaced, 4), $this->at());
        $ledger->append($this->movement('c', MovementKind::Held, $ann, Account::hold('h'), 5), $this->at());
        $ledger->append($this->movement('d', MovementKind::Transferred, $ann, $bo, 2), $this->at());

        self::assertSame(4, $ledger->balance($spaced, 'points'));
        self::assertSame(23, $ledger->balance($ann, 'points'));
        self::assertSame(0, $ledger->held($spaced, 'points'));
        self::assertSame(5, $ledger->held($ann, 'points'));
        self::assertSame(2, $ledger->net($bo, $ann, 'points'));
        self::assertSame(-2, $ledger->net($ann, $bo, 'points'));
        self::assertSame(0, $ledger->net($bo, $spaced, 'points'));
        self::assertSame(0, $ledger->net($spaced, $bo, 'points'));
        self::assertCount(1, $ledger->statement($spaced, null, 0, 10));
        self::assertCount(3, $ledger->statement($ann, null, 0, 10));
        self::assertEqualsCanonicalizing([$ann->toString(), $spaced->toString(), $bo->toString()], array_map(static fn (Account $account): string => $account->toString(), $ledger->membersCreditedBefore('points', $this->at())));

        // Each waits for the lock of the two, and spends only its own points.
        self::assertTrue($ledger->appendCovered($this->movement('e', MovementKind::Spent, $ann, Account::redemption('mug'), 3), $this->at())->new);
        self::assertTrue($ledger->appendCovered($this->movement('f', MovementKind::Spent, $spaced, Account::redemption('mug'), 4), $this->at())->new);

        try {
            $ledger->appendCovered($this->movement('g', MovementKind::Spent, $spaced, Account::redemption('mug'), 1), $this->at());
            self::fail('The points of the other are not spent.');
        } catch (InsufficientPoints) {
            self::assertSame(20, $ledger->balance($ann, 'points'));
        }

        // The last movement of `ann ` is at 6, the last of `ann` at 5.
        self::assertInstanceOf(Recorded::class, $ledger->appendAfter($this->movement('h', MovementKind::Expired, $ann, Account::expiry(), 1), $this->at(), 5));
        self::assertNotInstanceOf(Recorded::class, $ledger->appendAfter($this->movement('i', MovementKind::Expired, $ann, Account::expiry(), 1), $this->at(), 5));
    }

    public function testTheLotsKeptOfAMemberAreNeverThoseOfAnother(): void
    {
        $ledger = new DbalLedger($this->connection);
        [$ann, $spaced] = [Account::member($this->member('ann')), Account::member($this->member('ann '))];
        $ledger->keepLots(new LotsCheckpoint($ann, 'points', 3));
        $ledger->keepLots(new LotsCheckpoint($spaced, 'points', 9));

        self::assertNotInstanceOf(LotsCheckpoint::class, $ledger->keptLots($spaced, 'points'));
        self::assertSame(3, $ledger->keptLots($ann, 'points')?->position);
        $ledger->keepLots(new LotsCheckpoint($ann, 'points', 4));
        self::assertSame(4, $ledger->keptLots($ann, 'points')?->position);
    }

    public function testErasingAMemberLeavesTheOther(): void
    {
        $ledger = new DbalLedger($this->connection);
        [$ann, $spaced, $bo] = [Account::member($this->member('ann')), Account::member($this->member('ann ')), Account::member($this->member('bo'))];
        $manual = Account::issuance('manual');
        $ledger->append($this->movement('a', MovementKind::Granted, $manual, $ann, 30), $this->at());
        $ledger->append($this->movement('b', MovementKind::Held, $ann, Account::hold('own'), 5), $this->at());
        $ledger->append($this->movement('c', MovementKind::Released, Account::hold('own'), $ann, 5), $this->at());
        $ledger->append($this->movement('d', MovementKind::Transferred, $ann, $bo, 2), $this->at());
        $ledger->append($this->movement('e', MovementKind::Transferred, $bo, $ann, 1), $this->at());
        $ledger->append(new Movement(MovementKey::fromString('f'), MovementKind::Captured, 'points', Account::hold('other'), $ann, 7, $this->at(), 'cause'), $this->at());
        $ledger->appendCovered($this->movement('g', MovementKind::Spent, $ann, Account::redemption('mug'), 3), $this->at());
        $ledger->keepLots(new LotsCheckpoint($ann, 'points', 7));

        $before = $this->rows();

        $nothing = $ledger->eraseMember($this->member('ann '));
        self::assertSame([0, 0], [$nothing->deleted, $nothing->detached]);
        self::assertSame($before, $this->rows());

        $ledger->append($this->movement('h', MovementKind::Held, $spaced, Account::hold('other'), 7), $this->at());
        $erasure = $ledger->eraseMember($this->member('ann'));
        // The payout of the hold of `ann ` stays, without its cause: only `ann` funded a hold of their own.
        self::assertSame([4, 3], [$erasure->deleted, $erasure->detached]);
        self::assertNull($ledger->find(MovementKey::fromString('f'))?->movement->cause);
        self::assertSame(-7, $ledger->balance($spaced, 'points'));
        self::assertSame(0, $ledger->balance($ann, 'points'));
        self::assertSame([[], []], \array_slice($this->rows(), 1));
    }

    /**
     * @return list<list<array<string, mixed>>>
     */
    private function rows(): array
    {
        return array_map(fn (string $table): array => $this->connection->fetchAllAssociative('SELECT * FROM '.$table), [PointsTables::MOVEMENTS, PointsTables::LOCKS, PointsTables::LOTS]);
    }

    private function movement(string $key, MovementKind $kind, Account $debit, Account $credit, int $amount): Movement
    {
        return new Movement(MovementKey::fromString($key), $kind, 'points', $debit, $credit, $amount, $this->at());
    }

    private function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    private function at(string $moment = '2026-11-12 20:00'): DateTimeImmutable
    {
        return new DateTimeImmutable($moment.' UTC');
    }
}
