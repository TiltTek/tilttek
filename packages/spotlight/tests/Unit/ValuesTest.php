<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Spotlight\Exception\InvalidSpotlight;
use Tilttek\Spotlight\Exception\SpotlightConflict;
use Tilttek\Spotlight\Exception\SpotlightException;
use Tilttek\Spotlight\FairnessPolicy;
use Tilttek\Spotlight\Internal\Identifier;
use Tilttek\Spotlight\Internal\Millis;
use Tilttek\Spotlight\PlayerShare;
use Tilttek\Spotlight\Store\InMemoryTableStore;
use Tilttek\Spotlight\Table;
use Tilttek\Spotlight\View\PlayerSpotlight;
use Tilttek\Spotlight\View\SpotlightView;
use Tilttek\Spotlight\Visibility;

#[CoversClass(Table::class)]
#[CoversClass(PlayerShare::class)]
#[CoversClass(FairnessPolicy::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Millis::class)]
#[CoversClass(InvalidSpotlight::class)]
#[CoversClass(SpotlightConflict::class)]
#[CoversClass(InMemoryTableStore::class)]
#[CoversClass(SpotlightView::class)]
#[CoversClass(PlayerSpotlight::class)]
final class ValuesTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function badIdentifiers(): iterable
    {
        yield 'empty' => [''];
        yield 'a digit first' => ['1ada'];
        yield 'an address' => ['ada@example.com'];
        yield 'a space' => ['ada lovelace'];
        yield 'a line feed after' => ["ada\n"];
        yield 'too long' => ['a'.str_repeat('b', 128)];
    }

    #[DataProvider('badIdentifiers')]
    public function testAnIdentifierOutOfItsShapeIsRefused(string $id): void
    {
        try {
            new PlayerShare($id);
            self::fail('The identifier is refused.');
        } catch (InvalidSpotlight $invalidSpotlight) {
            self::assertSame('The identifier of a player is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.', $invalidSpotlight->getMessage());
        }
    }

    public function testAnIdentifierOfEveryAllowedCharacterUpToTheLongestIsKept(): void
    {
        $long = 'a'.str_repeat('b', 127);

        self::assertSame($long, new PlayerShare($long)->id);
        self::assertSame('A1_.:-z', new PlayerShare('A1_.:-z')->id);
        self::assertSame('table-1', new Table('table-1', [new PlayerShare('ada')])->id);
    }

    public function testATableIdentifierOutOfItsShapeNamesTheTable(): void
    {
        try {
            new Table('1', [new PlayerShare('ada')]);
            self::fail('The identifier is refused.');
        } catch (InvalidSpotlight $invalidSpotlight) {
            self::assertStringStartsWith('The identifier of a table is', $invalidSpotlight->getMessage());
        }
    }

    public function testAPlayerShareHasCountsOfZeroOrMore(): void
    {
        $share = new PlayerShare('ada');
        self::assertSame(0, $share->held);
        self::assertSame(0, $share->scenes);
        self::assertNull($share->lastSceneEndedAt);
        self::assertFalse($share->isWaiting());

        try {
            new PlayerShare('ada', -1);
            self::fail('A negative time is refused.');
        } catch (InvalidSpotlight $invalidSpotlight) {
            self::assertSame('The time and the scenes of a player are 0 or more.', $invalidSpotlight->getMessage());
        }

        $this->expectException(InvalidSpotlight::class);
        new PlayerShare('ada', 0, -1);
    }

    public function testAPlayerShareChangesOnePartAtATime(): void
    {
        $at = new DateTimeImmutable('2027-01-01 12:00:00', new DateTimeZone('UTC'));
        $later = $at->modify('+1 minute');
        $share = new PlayerShare('ada', 10, 2, null, $at);
        self::assertTrue($share->isWaiting());

        $given = $share->given();
        self::assertSame(['ada', 10, 3, null, null], [$given->id, $given->held, $given->scenes, $given->lastSceneEndedAt, $given->waitingSince]);

        $ended = $share->ended(5, $later);
        self::assertSame(['ada', 15, 2, $later, $at], [$ended->id, $ended->held, $ended->scenes, $ended->lastSceneEndedAt, $ended->waitingSince]);

        $waiting = $ended->waiting(null);
        self::assertSame(['ada', 15, 2, $later, null], [$waiting->id, $waiting->held, $waiting->scenes, $waiting->lastSceneEndedAt, $waiting->waitingSince]);
    }

    public function testAFairnessPolicyIsBounded(): void
    {
        $policy = new FairnessPolicy();
        self::assertSame(50, $policy->behindBelow);
        self::assertSame(600_000, $policy->warmUp);
        self::assertSame(1, new FairnessPolicy(1)->behindBelow);
        self::assertSame(100, new FairnessPolicy(100)->behindBelow);
        self::assertSame(0, new FairnessPolicy(50, 0)->warmUp);
        self::assertSame(86_400_000, new FairnessPolicy(50, FairnessPolicy::MAX_WARM_UP)->warmUp);

        foreach ([[0, 0, 'percent'], [101, 0, 'percent'], [50, -1, 'a day'], [50, 86_400_001, 'a day']] as [$below, $warmUp, $message]) {
            try {
                new FairnessPolicy($below, $warmUp);
                self::fail('The policy is out of its bounds.');
            } catch (InvalidSpotlight $exception) {
                self::assertStringContainsString($message, $exception->getMessage());
            }
        }
    }

    public function testAPlayerIsBehindUnderThePartOfTheFairShareOnceTheTableIsWarm(): void
    {
        $policy = new FairnessPolicy(50, 1_000);

        // Four players, 4 000 ms in all: a fair share of 1 000, behind under 500.
        self::assertTrue($policy->isBehind(499, 4_000, 4));
        self::assertFalse($policy->isBehind(500, 4_000, 4));
        self::assertTrue($policy->isBehind(0, 1_000, 4));
        self::assertFalse($policy->isBehind(0, 999, 4), 'Not before the warm-up.');
        self::assertFalse($policy->isBehind(0, 4_000, 1), 'A player alone is never behind.');
        self::assertTrue($policy->isBehind(0, 4_000, 2));
        self::assertFalse(new FairnessPolicy(50, 0)->isBehind(0, 0, 4), 'Nothing counted, no one behind.');
        self::assertTrue(new FairnessPolicy(50, 0)->isBehind(0, 1, 4));
        self::assertFalse(new FairnessPolicy(50, 0)->isBehind(-1, 0, 4), 'Nothing counted, whatever a player held.');
    }

    public function testATableChecksItsPlayersHolderAndQueue(): void
    {
        $players = [new PlayerShare('ada'), new PlayerShare('bo')];
        $table = new Table('table', $players, Visibility::Table, new FairnessPolicy(30), 'bo', 5, null, ['ada'], true, false, 3);

        self::assertSame($players, $table->players);
        self::assertSame(Visibility::Table, $table->visibility);
        self::assertSame(30, $table->policy->behindBelow);
        self::assertSame('bo', $table->holder);
        self::assertSame(['ada'], $table->queue);
        self::assertTrue($table->paused);
        self::assertFalse($table->closed);
        self::assertSame(3, $table->version);
        self::assertSame($players[1], $table->player('bo'));
        self::assertNull($table->player('cy'));

        $defaults = new Table('table', $players);
        self::assertSame(Visibility::GameMaster, $defaults->visibility);
        self::assertSame(50, $defaults->policy->behindBelow);
        self::assertSame([null, 0, null, [], false, false, 0], [$defaults->holder, $defaults->sceneElapsed, $defaults->runningSince, $defaults->queue, $defaults->paused, $defaults->closed, $defaults->version]);
    }

    /**
     * @return iterable<string, array{list<PlayerShare>, ?string, list<string>, int, int, string}>
     */
    public static function badTables(): iterable
    {
        $twenty = array_map(static fn (int $seat): PlayerShare => new PlayerShare('p'.$seat), range(1, 21));
        yield 'no player' => [[], null, [], 0, 0, 'A table has 1 to 20 players.'];
        yield 'too many players' => [$twenty, null, [], 0, 0, 'A table has 1 to 20 players.'];
        yield 'a player twice' => [[new PlayerShare('ada'), new PlayerShare('ada')], null, [], 0, 0, 'The player ada comes twice at the table.'];
        yield 'a holder away' => [[new PlayerShare('ada')], 'bo', [], 0, 0, 'The holder bo is not at the table.'];
        yield 'a waiting player away' => [[new PlayerShare('ada')], null, ['bo'], 0, 0, 'The waiting player bo is not at the table, or waits twice.'];
        yield 'a player waiting twice' => [[new PlayerShare('ada')], null, ['ada', 'ada'], 0, 0, 'The waiting player ada is not at the table, or waits twice.'];
        yield 'a negative scene' => [[new PlayerShare('ada')], null, [], -1, 0, 'The time of a scene and the version of a table are 0 or more.'];
        yield 'a negative version' => [[new PlayerShare('ada')], null, [], 0, -1, 'The time of a scene and the version of a table are 0 or more.'];
    }

    /**
     * @param list<PlayerShare> $players
     * @param list<string>      $queue
     */
    #[DataProvider('badTables')]
    public function testATableOutOfItsBoundsIsRefused(array $players, ?string $holder, array $queue, int $elapsed, int $version, string $message): void
    {
        try {
            new Table('table', $players, Visibility::GameMaster, new FairnessPolicy(), $holder, $elapsed, null, $queue, false, false, $version);
            self::fail('The table is refused.');
        } catch (InvalidSpotlight $invalidSpotlight) {
            self::assertSame($message, $invalidSpotlight->getMessage());
        }
    }

    public function testATableOfTwentyPlayersIsKept(): void
    {
        $players = array_map(static fn (int $seat): PlayerShare => new PlayerShare('p'.$seat), range(1, 20));

        self::assertCount(20, new Table('table', $players)->players);
    }

    public function testATableCountsTheSceneInProgress(): void
    {
        $since = new DateTimeImmutable('2027-01-01 12:00:00', new DateTimeZone('UTC'));
        $now = Millis::of($since) + 3_000;
        $players = [new PlayerShare('ada', 1_000), new PlayerShare('bo', 2_000)];
        $running = new Table('table', $players, holder: 'ada', sceneElapsed: 500, runningSince: $since);

        self::assertSame(3_500, $running->sceneTime($now));
        self::assertSame(500, $running->sceneTime(Millis::of($since) - 10), 'A clock gone back counts nothing more.');
        self::assertSame(4_500, $running->held($players[0], $now));
        self::assertSame(2_000, $running->held($players[1], $now));
        self::assertSame(6_500, $running->total($now));

        $paused = new Table('table', $players, holder: 'ada', sceneElapsed: 500);
        self::assertSame(500, $paused->sceneTime($now));
        self::assertSame(3_500, $paused->total($now));

        $nobody = new Table('table', $players, sceneElapsed: 500);
        self::assertSame(3_000, $nobody->total($now));
    }

    public function testATableIsRebuiltFromOutsideWithAllItsParts(): void
    {
        $since = new DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $table = new Table('table', [new PlayerShare('ada'), new PlayerShare('bo')], Visibility::Table, new FairnessPolicy(20), null, 0, null, [], false, false, 4);
        $rebuilt = $table->with([new PlayerShare('bo')], 'bo', 7, $since, [], true, true);

        self::assertSame(['table', ['bo'], 'bo', 7, true, true, 4, Visibility::Table, 20], [$rebuilt->id, array_map(static fn (PlayerShare $player): string => $player->id, $rebuilt->players), $rebuilt->holder, $rebuilt->sceneElapsed, $rebuilt->paused, $rebuilt->closed, $rebuilt->version, $rebuilt->visibility, $rebuilt->policy->behindBelow]);
        self::assertSame($since, $rebuilt->runningSince);
    }

    public function testATableChangesOnePlayerAndKeepsTheRest(): void
    {
        $table = new Table('table', [new PlayerShare('ada'), new PlayerShare('bo')], Visibility::Table, new FairnessPolicy(20), 'ada', 7, null, ['bo'], true, false, 4);
        $changed = $table->withPlayer(new PlayerShare('bo', 9));

        self::assertSame([0, 9], array_map(static fn (PlayerShare $player): int => $player->held, $changed->players));
        self::assertSame(['ada', 7, ['bo'], true, false, 4, Visibility::Table, 20], [$changed->holder, $changed->sceneElapsed, $changed->queue, $changed->paused, $changed->closed, $changed->version, $changed->visibility, $changed->policy->behindBelow]);

        $versioned = $changed->withVersion(9);
        self::assertSame(['ada', 7, ['bo'], true, false, 9, Visibility::Table, 20], [$versioned->holder, $versioned->sceneElapsed, $versioned->queue, $versioned->paused, $versioned->closed, $versioned->version, $versioned->visibility, $versioned->policy->behindBelow]);
        self::assertSame($changed->players, $versioned->players);
    }

    public function testTheStoreKeepsEachTableAtTheNextVersion(): void
    {
        $store = new InMemoryTableStore();
        self::assertNull($store->table('table'));

        $kept = $store->save(new Table('table', [new PlayerShare('ada')]));
        self::assertSame(1, $kept->version);
        self::assertSame($kept, $store->table('table'));
        self::assertSame(2, $store->save($kept)->version);

        try {
            $store->save($kept);
            self::fail('A stale table is refused.');
        } catch (SpotlightConflict $spotlightConflict) {
            self::assertSame('The table table changed since it was read.', $spotlightConflict->getMessage());
            self::assertInstanceOf(SpotlightException::class, $spotlightConflict);
        }

        $this->expectException(SpotlightConflict::class);
        $store->save(new Table('table', [new PlayerShare('ada')]));
    }

    public function testMillisAreCountedFromTheEpoch(): void
    {
        $moment = new DateTimeImmutable('1970-01-01 00:00:01.250', new DateTimeZone('UTC'));

        self::assertSame(1_250, Millis::of($moment));
        self::assertSame(750, Millis::between($moment, 2_000));
        self::assertSame(0, Millis::between($moment, 1_000));
    }
}
