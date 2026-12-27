<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Infrastructure\Doctrine;

use DateTimeImmutable;
use Doctrine\DBAL\Exception\DeadlockException;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\DBAL\Exception\LockWaitTimeoutException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\Result;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Domain\Model\PlayRecord;
use Tilttek\PlayLogBundle\Domain\Model\RefusalRecord;
use Tilttek\PlayLogBundle\Domain\Model\SeatRecord;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\Atomic;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\DbalPlayStore;
use Tilttek\PlayLogBundle\Infrastructure\Doctrine\Rows;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Database;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\Exception\DriverFailure;
use Tilttek\PlayLogBundle\Tests\Unit\Fixture\RivalConnection;

#[CoversClass(DbalPlayStore::class)]
#[CoversClass(Atomic::class)]
#[CoversClass(PlayRecord::class)]
#[CoversClass(RefusalRecord::class)]
#[CoversClass(Rows::class)]
#[CoversClass(SeatRecord::class)]
final class DbalPlayStoreTest extends PlayStoreTestCase
{
    #[Override]
    protected function store(): DbalPlayStore
    {
        return new DbalPlayStore(Database::sqlite());
    }

    public function testAPageIsAPartOfTheList(): void
    {
        $store = $this->store();
        $this->fill($store);
        $query = PlayQuery::recordedBy('ada');

        self::assertSame([5, 2, 0], [$store->count($query), $store->count($query->forGame('chess')), $store->count(PlayQuery::recordedBy('bob'))]);
        self::assertCount(1, $store->page($query, 0, 1));
        self::assertSame([['b', 'c'], ['a', 'd'], ['e'], []], array_map(static fn (int $offset): array => array_map(static fn (Play $play): string => $play->id, $store->page($query, $offset, 2)), [0, 2, 4, 6]));
    }

    public function testAPageStartsAtTheFirstPlayAndHoldsOne(): void
    {
        $store = $this->store();

        foreach ([[-1, 1], [0, 0]] as [$offset, $limit]) {
            try {
                $store->page(PlayQuery::recordedBy('ada'), $offset, $limit);
                self::fail('No such page.');
            } catch (InvalidPlay $refused) {
                self::assertSame('A store reads at least one play at once, from the first.', $refused->getMessage());
            }
        }
    }

    public function testAPlayDeletedWhileTheListIsReadIsLeftOut(): void
    {
        $store = $this->store();

        for ($number = 100; $number <= 301; ++$number) {
            $store->save(new Play('play-'.$number, 'azul', 'ada', [new Seat()]));
        }

        $read = [];

        foreach ($store->plays(PlayQuery::recordedBy('ada'), 300) as $play) {
            if ([] === $read) {
                $store->delete($store->play('play-300') ?? self::fail('The play is kept.'));
            }

            $read[] = $play->id;
        }

        self::assertCount(201, $read);
        self::assertSame(['play-100', 'play-299', 'play-301'], [$read[0], $read[199], $read[200]]);
    }

    public function testAFailureOfTheServerThatMayPassIsAConflict(): void
    {
        foreach ([DeadlockException::class, LockWaitTimeoutException::class, ForeignKeyConstraintViolationException::class] as $class) {
            $connection = RivalConnection::sqlite();
            $store = new DbalPlayStore($connection);
            $play = $store->save(new Play('one', 'azul', 'ada', [new Seat('ada', 1)]));
            $connection->failure = new $class(new DriverFailure(), null);

            self::assertConflict(static fn (): Play => $store->save($play->withSeats([new Seat('ada', 2)])));
            self::assertConflict(static function () use ($store, $play): void {
                $store->delete($play);
            });

            $connection->failure = null;
            self::assertEquals($play, $store->play('one'));
        }
    }

    public function testAMomentIsKeptInUtcWhateverTheZoneOfTheServer(): void
    {
        $zone = date_default_timezone_get();
        date_default_timezone_set('America/Toronto');

        try {
            $connection = Database::sqlite();
            $store = new DbalPlayStore($connection);
            $store->save(new Play('one', 'azul', 'ada', [new Seat()], Result::Competitive, new DateTimeImmutable('2027-03-10 19:00')));

            self::assertSame('2027-03-11 00:00:00', $connection->fetchOne('SELECT played_at FROM '.PlayRecord::TABLE));
            self::assertSame('2027-03-11T00:00:00+00:00', $store->play('one')?->playedAt?->format('c'));
            self::assertSame(['one'], $this->ids($store, PlayQuery::recordedBy('ada')->between(new DateTimeImmutable('2027-03-10 19:00'), new DateTimeImmutable('2027-03-10 19:01'))));
        } finally {
            date_default_timezone_set($zone);
        }
    }

    public function testTheOrderOfTheRowsIsThatOfThePlay(): void
    {
        $connection = RivalConnection::sqlite();
        $store = new DbalPlayStore($connection);
        $play = $store->save(new Play('one', 'azul', 'ada', [new Seat('ada', 1), new Seat('bob', 2), new Seat(null, 3)], declined: ['Zed', 'cleo', 'dan']));
        $connection->reversed = true;
        self::assertEquals($play, $store->play('one'));

        // Another tool removed a seat: the others follow each other.
        $connection->delete(SeatRecord::TABLE, ['position' => 1]);
        self::assertSame([0 => 1, 1 => 3], array_map(static fn (Seat $seat): ?int => $seat->score, $store->play('one')->seats ?? []));
    }

    public function testTheRowsGoWithTheirPlayWithoutForeignKeys(): void
    {
        $connection = Database::sqlite();
        $connection->executeStatement('PRAGMA foreign_keys = OFF');

        $store = new DbalPlayStore($connection);
        $store->delete($store->save(new Play('one', 'azul', 'ada', [new Seat('ada')], declined: ['bob'])));

        self::assertSame([0, 0], array_map(static fn (string $table): int => Rows::integer($connection->fetchOne('SELECT COUNT(*) FROM '.$table)), [SeatRecord::TABLE, RefusalRecord::TABLE]));
    }

    public function testTheEntitiesReadTheRows(): void
    {
        $connection = Database::sqlite();
        new DbalPlayStore($connection)->save(new Play('one', 'azul', 'ada', [new Seat('ada', 4, true, true)], Result::Competitive, null, 45, 'club', 'Here', 0, ['bob']));
        $manager = Database::manager($connection);
        $seat = $manager->getRepository(SeatRecord::class)->findOneBy(['member' => 'ada']);
        $refusal = $manager->getRepository(RefusalRecord::class)->findOneBy(['member' => 'bob']);

        self::assertSame(['one', 'azul', 'ada', Result::Competitive, null, 45, 'club', 'Here', 1], [$seat?->play->id, $seat?->play->game, $seat?->play->recordedBy, $seat?->play->result, $seat?->play->playedAt, $seat?->play->minutes, $seat?->play->group, $seat?->play->place, $seat?->play->version]);
        self::assertSame([0, 'ada', 4, true, true], [$seat?->position, $seat?->member, $seat?->score, $seat?->winner, $seat?->confirmed]);
        self::assertSame([$seat?->play->seq, 'bob'], [$refusal?->play->seq, $refusal?->member]);
    }
}
