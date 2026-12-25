<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Tests\Unit;

use Closure;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\CharacterOutcome;
use Tilttek\WestMarches\CharacterStatus;
use Tilttek\WestMarches\Contract\WestMarchesStoreInterface;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\OutingStatus;
use Tilttek\WestMarches\Region;
use Tilttek\WestMarches\Store\InMemoryWestMarchesStore;
use Tilttek\WestMarches\Tests\Unit\Fixture\InterruptedStore;
use Tilttek\WestMarches\Tests\Unit\Fixture\MarchesTestCase;
use Tilttek\WestMarches\WestMarches;

/**
 * Two writers at once: the other one writes between what the service reads and what it writes.
 */
#[CoversClass(WestMarches::class)]
#[CoversClass(InMemoryWestMarchesStore::class)]
final class ConcurrencyTest extends MarchesTestCase
{
    private InterruptedStore $interrupted;

    private WestMarches $late;

    protected function setUp(): void
    {
        parent::setUp();
        $this->interrupted = new InterruptedStore($this->store);
        $this->late = new WestMarches($this->interrupted);
    }

    /**
     * @param Closure(WestMarches, self): mixed $action
     */
    #[DataProvider('actionsOnAnOuting')]
    public function testNoActionWritesOverAnOutingSavedMeanwhile(string $write, OutingStatus $status, Closure $action): void
    {
        $this->fullOuting('busy', $status);
        $meanwhile = $this->marches->outing('busy')->corrected('Changed by another writer');
        $this->interrupted->before($write, static function (WestMarchesStoreInterface $store) use ($meanwhile): void {
            $store->saveOuting($meanwhile);
        });
        $roster = $this->marches->roster('c');

        $this->conflict(fn (): mixed => $action($this->late, $this), $this->changed('busy'));

        self::assertSame($meanwhile, $this->marches->outing('busy'));
        self::assertSame($roster, $this->marches->roster('c'));
        self::assertNull($this->store->report('busy'));
    }

    /**
     * @return iterable<string, array{string, OutingStatus, Closure(WestMarches, self): mixed}>
     */
    public static function actionsOnAnOuting(): iterable
    {
        yield 'joinWaitingList' => ['saveSignup', OutingStatus::Proposed, static fn (WestMarches $marches, self $test): Outing => $marches->joinWaitingList('busy', 'd', $test->minutes(3))];
        yield 'leaveWaitingList' => ['saveOuting', OutingStatus::Proposed, static fn (WestMarches $marches): Outing => $marches->leaveWaitingList('busy', 'b')];
        yield 'withdraw' => ['saveOuting', OutingStatus::Proposed, static fn (WestMarches $marches): Outing => $marches->withdraw('busy', 'a')];
        yield 'take' => ['saveOuting', OutingStatus::Proposed, static fn (WestMarches $marches, self $test): Outing => $marches->take('busy', 'gm1', $test->minutes(9))];
        yield 'handOver' => ['saveOuting', OutingStatus::Scheduled, static fn (WestMarches $marches): Outing => $marches->handOver('busy', 'gm2')];
        yield 'reschedule' => ['saveOuting', OutingStatus::Scheduled, static fn (WestMarches $marches, self $test): Outing => $marches->reschedule('busy', $test->minutes(9))];
        yield 'cancel' => ['saveOuting', OutingStatus::Scheduled, static fn (WestMarches $marches): Outing => $marches->cancel('busy', 'gm1')];
        yield 'report' => ['saveReport', OutingStatus::Scheduled, static fn (WestMarches $marches, self $test): Outing => $marches->report(new OutingReport('busy', 'gm1', $test->minutes(9), 'S', [new CharacterOutcome('a', 5)]))];
    }

    public function testTheLastSeatGoesToOneOfTwoSignups(): void
    {
        $this->marches->propose(new Outing('small', 'c', 'pa', 'Small', $this->minutes(0), maxPlayers: 1));
        $this->interrupted->before('saveSignup', fn (): Outing => $this->marches->signUp('small', 'b', $this->minutes(1)));

        $this->conflict(fn (): mixed => $this->late->signUp('small', 'a', $this->minutes(1)), $this->changed('small'));

        self::assertSame(['b'], $this->marches->outing('small')->characters());
        self::assertSame(1, $this->marches->character('a')->revision);
    }

    public function testACharacterNeverJoinsTwoOutingsAtOnce(): void
    {
        $this->propose('o2', 1);
        $this->interrupted->before('saveSignup', fn (): Outing => $this->marches->signUp('o1', 'a', $this->minutes(1)));

        $this->conflict(fn (): mixed => $this->late->signUp('o2', 'a', $this->minutes(1)), $this->changed('a'));

        self::assertSame([[], 1], [$this->marches->outing('o2')->characters(), $this->marches->outing('o2')->revision]);
        self::assertSame(['a'], $this->marches->outing('o1')->characters());
    }

    public function testTheLastSeatGoesToOneOfTwoAdmissions(): void
    {
        $this->fullOuting('busy', OutingStatus::Proposed);
        $this->marches->joinWaitingList('busy', 'd', $this->minutes(3));
        $this->marches->withdraw('busy', 'a');

        $this->interrupted->before('saveSignup', fn (): Outing => $this->marches->admit('busy', 'd', 'gm1', $this->minutes(4)));

        $this->conflict(fn (): mixed => $this->late->admit('busy', 'b', 'gm2', $this->minutes(4)), $this->changed('busy'));

        self::assertSame([['d'], ['b']], [$this->marches->outing('busy')->characters(), $this->marches->outing('busy')->waitingCharacters()]);
    }

    public function testACharacterIsNeverAdmittedInTwoOutingsAtOnce(): void
    {
        foreach (['one', 'two'] as $index => $id) {
            $this->marches->propose(new Outing($id, 'c', 'pa', $id, $this->minutes(0), maxPlayers: 1));
            $this->marches->signUp($id, ['a', 'd'][$index], $this->minutes(1));
            $this->marches->joinWaitingList($id, 'b', $this->minutes(2));
            $this->marches->withdraw($id, ['a', 'd'][$index]);
        }

        $this->interrupted->before('saveSignup', fn (): Outing => $this->marches->admit('one', 'b', 'gm1', $this->minutes(3)));

        $this->conflict(fn (): mixed => $this->late->admit('two', 'b', 'gm1', $this->minutes(3)), $this->changed('b'));

        self::assertSame([[], ['b']], [$this->marches->outing('two')->characters(), $this->marches->outing('two')->waitingCharacters()]);
    }

    /**
     * @param Closure(WestMarches): mixed     $joins
     * @param Closure(WestMarches): Character $leaves
     */
    #[DataProvider('joinsAndLeaves')]
    public function testACharacterNeverJoinsWhileItRetiresOrChangesHands(string $outing, Closure $joins, Closure $leaves): void
    {
        $this->fullOuting('busy', OutingStatus::Proposed);

        $this->interrupted->before('saveCharacter', fn (): mixed => $joins($this->marches));
        $this->conflict(fn (): mixed => $leaves($this->late), $this->changed('d'));
        self::assertSame([CharacterStatus::Active, 'pd', 2], [$this->marches->character('d')->status, $this->marches->character('d')->player, $this->marches->character('d')->revision]);

        'busy' === $outing ? $this->marches->leaveWaitingList('busy', 'd') : $this->marches->withdraw('o1', 'd');
        $before = $this->marches->outing($outing);
        $this->interrupted->before('saveSignup', fn (): mixed => $leaves($this->marches));
        $this->conflict(fn (): mixed => $joins($this->late), $this->changed('d'));
        self::assertSame($before, $this->marches->outing($outing));
        self::assertSame(3, $this->marches->character('d')->revision);
    }

    /**
     * @return iterable<string, array{string, Closure(WestMarches): mixed, Closure(WestMarches): Character}>
     */
    public static function joinsAndLeaves(): iterable
    {
        $signsUp = static fn (WestMarches $marches): Outing => $marches->signUp('o1', 'd', new DateTimeImmutable('2026-12-10 18:05 UTC'));
        $waits = static fn (WestMarches $marches): Outing => $marches->joinWaitingList('busy', 'd', new DateTimeImmutable('2026-12-10 18:05 UTC'));
        $retires = static fn (WestMarches $marches): Character => $marches->retireCharacter('d');
        $changesHands = static fn (WestMarches $marches): Character => $marches->transferCharacter('d', 'pz', 'gm1');

        yield 'signs up, retires' => ['o1', $signsUp, $retires];
        yield 'signs up, changes hands' => ['o1', $signsUp, $changesHands];
        yield 'waits, retires' => ['busy', $waits, $retires];
        yield 'waits, changes hands' => ['busy', $waits, $changesHands];
    }

    public function testTwoCorrectionsAtOnceKeepTheFirst(): void
    {
        $this->fullOuting('busy', OutingStatus::Scheduled);
        $this->marches->report(new OutingReport('busy', 'gm1', $this->minutes(9), 'S', [new CharacterOutcome('a', 5)]));

        $this->interrupted->before('saveCharacter', fn (): mixed => $this->marches->correctCharacter('b', 'gm1', 2, 'First'));
        $this->conflict(fn (): mixed => $this->late->correctCharacter('b', 'gm2', 2, 'Second'), $this->changed('b'));
        self::assertSame('First', $this->marches->character('b')->name);

        $this->interrupted->before('saveRegion', fn (): mixed => $this->marches->correctRegion('north', 'gm1', 1, secret: 'First'));
        $this->conflict(fn (): mixed => $this->late->correctRegion('north', 'gm2', 1, 'Second'), $this->changed('north'));
        self::assertEquals(new Region('north', 'c', 'The north', 'Pines.', 'First', 2), $this->marches->region('north'));

        $this->interrupted->before('saveOuting', fn (): mixed => $this->marches->correctOuting('o1', 'gm1', 1, 'First'));
        $this->conflict(fn (): mixed => $this->late->correctOuting('o1', 'gm2', 1, goal: 'Second'), $this->changed('o1'));
        self::assertSame(['First', ''], [$this->marches->outing('o1')->title, $this->marches->outing('o1')->goal]);

        $this->interrupted->before('saveCorrectedReport', fn (): mixed => $this->marches->correctReport('busy', 'gm1', 1, notes: 'First'));
        $this->conflict(fn (): mixed => $this->late->correctReport('busy', 'gm2', 1, 'Second'), $this->changed('busy'));
        $kept = $this->store->report('busy');
        self::assertSame(['S', 'First', 2], [$kept?->summary, $kept?->notes, $kept?->revision]);
    }

    public function testARegionAddedTwiceAtOnceKeepsTheFirst(): void
    {
        $first = new Region('east', 'other', 'First');
        $this->interrupted->before('saveRegion', fn (): Region => $this->marches->addRegion($first));

        $this->conflict(fn (): mixed => $this->late->addRegion(new Region('east', 'c', 'Second')), $this->changed('east'));

        self::assertSame(['other', 'First'], [$this->marches->region('east')->campaign, $this->marches->region('east')->name]);
    }

    /** An outing of one seat, "a" in it and "b" waiting. */
    private function fullOuting(string $id, OutingStatus $status): void
    {
        $this->marches->propose(new Outing($id, 'c', 'pa', 'Busy', $this->minutes(0), maxPlayers: 1));
        $this->marches->signUp($id, 'a', $this->minutes(1));
        $this->marches->joinWaitingList($id, 'b', $this->minutes(2));

        if (OutingStatus::Scheduled === $status) {
            $this->marches->take($id, 'gm1', $this->minutes(8));
        }
    }

    private function changed(string $id): string
    {
        return \sprintf('"%s" has changed since it was read: reload it and try again.', $id);
    }
}
