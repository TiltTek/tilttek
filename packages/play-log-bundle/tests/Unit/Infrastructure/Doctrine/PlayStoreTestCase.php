<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Tests\Unit\Infrastructure\Doctrine;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Tilttek\PlayLog\Contract\PlayStore;
use Tilttek\PlayLog\Exception\PlayConflict;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\PlayQuery;
use Tilttek\PlayLog\PlayStatistics;
use Tilttek\PlayLog\Result;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLog\Store\InMemoryPlayStore;

/**
 * What every store of plays does, whatever keeps them.
 */
abstract class PlayStoreTestCase extends TestCase
{
    abstract protected function store(): PlayStore;

    public function testAPlayComesBackAsItWasKept(): void
    {
        $store = $this->store();
        $play = new Play('one', 'game@2', 'ada', [new Seat('ada', -40, true, true), new Seat(null, 1_000_000), new Seat('bob'), new Seat(null, null, true)], Result::Competitive, new DateTimeImmutable('2027-03-10 23:30:15 America/Toronto'), 45, 'club', 'Chez Zoé 🎲', 0, ['cleo', 'Zed']);
        $kept = $store->save($play);
        $read = $store->play('one') ?? self::fail('The play is kept.');

        self::assertSame([1, 1], [$kept->version, $read->version]);
        self::assertEquals($play->seats, $read->seats);
        self::assertSame(['game@2', 'ada', Result::Competitive, 45, 'club', 'Chez Zoé 🎲'], [$read->game, $read->recordedBy, $read->result, $read->minutes, $read->group, $read->place]);
        self::assertSame($play->playedAt?->getTimestamp(), $read->playedAt?->getTimestamp());
        self::assertEqualsCanonicalizing(['Zed', 'cleo'], $read->declined);
        self::assertNull($store->play('two'));

        $bare = $store->save(new Play('two', 'azul', 'ada', [new Seat()], Result::Unfinished));
        self::assertEquals($bare, $store->play('two'));
    }

    public function testAChangeReplacesTheWholePlay(): void
    {
        $store = $this->store();
        $store->save(new Play('other', 'azul', 'ada', [new Seat('ada', 1)]));

        $kept = $store->save(new Play('one', 'azul', 'ada', [new Seat('ada', 1), new Seat('bob', 2)], declined: ['cleo']));
        $changed = $store->save(new Play('one', 'chess', 'ada', [new Seat('bob', 3)], Result::Competitive, null, 5, 'club', 'Here', $kept->version, ['cleo']));

        self::assertSame(2, $changed->version);
        self::assertEquals($changed, $store->play('one'));
        // A list reads the same plays, refusals included.
        self::assertEquals([$changed], [...$store->plays(PlayQuery::ofGroup('club'), 5)]);
        self::assertEquals([new Seat('ada', 1)], $store->play('other')?->seats);
    }

    public function testAnotherVersionOrATakenIdentifierIsAConflict(): void
    {
        $store = $this->store();
        $first = $store->save(new Play('one', 'azul', 'ada', [new Seat('ada')]));
        $store->save($first);

        self::assertConflict(static fn (): Play => $store->save($first));
        self::assertConflict(static fn (): Play => $store->save(new Play('one', 'chess', 'bob', [new Seat('bob')])));
        self::assertConflict(static fn (): Play => $store->save(new Play('gone', 'chess', 'bob', [new Seat('bob')], version: 1)));
        self::assertConflict(static function () use ($store, $first): void {
            $store->delete($first);
        });
        $kept = $store->play('one') ?? self::fail('The play is kept.');
        self::assertSame(['azul', 2], [$kept->game, $kept->version]);
        self::assertEquals([new Seat('ada')], $kept->seats);
    }

    public function testADeletedPlayIsGoneAndItsIdentifierFree(): void
    {
        $store = $this->store();
        $store->save(new Play('other', 'azul', 'ada', [new Seat('ada')], declined: ['bob']));

        $play = $store->save(new Play('one', 'azul', 'ada', [new Seat('ada')], declined: ['bob']));
        $store->delete($play);

        self::assertNull($store->play('one'));
        self::assertSame(['other'], $this->ids($store, PlayQuery::declinedBy('bob')));
        self::assertConflict(static function () use ($store, $play): void {
            $store->delete($play);
        });
        self::assertSame([], $store->save(new Play('one', 'azul', 'cleo', [new Seat()]))->declined);
        self::assertSame([], $store->play('one')?->declined);
    }

    public function testEachQueryFindsItsPlaysTheLatestFirst(): void
    {
        $store = $this->store();
        $this->fill($store);

        foreach ([
            'of bob' => [PlayQuery::ofMember('bob'), ['c', 'a']],
            'pending for bob' => [PlayQuery::pendingFor('bob'), ['b']],
            'declined by bob' => [PlayQuery::declinedBy('bob'), ['d', 'e']],
            'logged by ada' => [PlayQuery::recordedBy('ada'), ['b', 'c', 'a', 'd', 'e']],
            'of the club' => [PlayQuery::ofGroup('club'), ['c', 'a', 'd']],
            'of nobody' => [PlayQuery::ofMember('zed'), []],
            'a game' => [PlayQuery::recordedBy('ada')->forGame('chess'), ['c', 'd']],
            'from, included' => [PlayQuery::recordedBy('ada')->between(new DateTimeImmutable('2027-03-10 20:00 UTC'), null), ['b', 'c', 'a']],
            'until, excluded' => [PlayQuery::recordedBy('ada')->between(null, new DateTimeImmutable('2027-03-11 15:00 America/Toronto')), ['c', 'a']],
            'both' => [PlayQuery::ofGroup('club')->forGame('azul')->between(new DateTimeImmutable('2027-03-10'), new DateTimeImmutable('2027-03-11')), ['a']],
        ] as $what => [$query, $ids]) {
            self::assertSame($ids, $this->ids($store, $query), $what);
        }

        self::assertSame(['b', 'c'], $this->ids($store, PlayQuery::recordedBy('ada'), 2));
    }

    public function testMembersThatDifferByCaseAreTwo(): void
    {
        $store = $this->store();
        $store->save(new Play('one', 'azul', 'Alix', [new Seat('Alix', confirmed: true), new Seat('alix')], declined: ['ALIX']));
        $store->save(new Play('One', 'Azul', 'alix', [new Seat()], group: 'Club'));

        self::assertSame(['Alix', 'alix'], [$store->play('one')?->recordedBy, $store->play('One')?->recordedBy]);
        self::assertSame([['one'], [], [], ['One'], []], [
            $this->ids($store, PlayQuery::ofMember('Alix')),
            $this->ids($store, PlayQuery::ofMember('alix')),
            $this->ids($store, PlayQuery::declinedBy('alix')),
            $this->ids($store, PlayQuery::recordedBy('alix')),
            $this->ids($store, PlayQuery::ofGroup('club')),
        ]);
    }

    public function testTheStatisticsAreThoseOfTheSamePlaysInMemory(): void
    {
        $store = $this->store();
        $memory = new InMemoryPlayStore();
        $this->fill($store);
        $this->fill($memory);

        self::assertEquals(new PlayStatistics($memory)->ofMember('bob'), new PlayStatistics($store)->ofMember('bob'));
        self::assertEquals(new PlayStatistics($memory)->ofGroup('club'), new PlayStatistics($store)->ofGroup('club'));
    }

    protected function fill(PlayStore $store): void
    {
        $bob = new Seat('bob', 10, true, true);

        foreach ([
            new Play('e', 'azul', 'ada', [new Seat()], declined: ['bob']),
            new Play('d', 'chess', 'ada', [new Seat('cleo', 3, false, true)], group: 'club', declined: ['bob']),
            new Play('a', 'azul', 'ada', [$bob, new Seat('ada', 5, false, true)], Result::Competitive, new DateTimeImmutable('2027-03-10 20:00 UTC'), 30, 'club'),
            new Play('b', 'azul', 'ada', [new Seat('bob')], Result::CooperativeWin, new DateTimeImmutable('2027-03-11 20:00 UTC'), 60),
            new Play('c', 'chess', 'ada', [$bob, new Seat('cleo')], Result::Competitive, new DateTimeImmutable('2027-03-11 19:00 UTC'), null, 'club'),
        ] as $play) {
            $store->save($play);
        }
    }

    /**
     * @return list<string>
     */
    protected function ids(PlayStore $store, PlayQuery $query, int $limit = 100): array
    {
        return array_map(static fn (Play $play): string => $play->id, array_values([...$store->plays($query, $limit)]));
    }

    /**
     * @param Closure(): mixed $write
     */
    protected static function assertConflict(Closure $write): void
    {
        try {
            $write();
            self::fail('The play changed meanwhile.');
        } catch (PlayConflict $playConflict) {
            self::assertNotSame('', $playConflict->getMessage());
        }
    }
}
