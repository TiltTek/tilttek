<?php

declare(strict_types=1);

namespace Tilttek\WestMarches\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tilttek\WestMarches\Character;
use Tilttek\WestMarches\CharacterOutcome;
use Tilttek\WestMarches\CharacterStatus;
use Tilttek\WestMarches\Exception\CharacterNotFound;
use Tilttek\WestMarches\Exception\OutingNotFound;
use Tilttek\WestMarches\Outing;
use Tilttek\WestMarches\OutingReport;
use Tilttek\WestMarches\OutingStatus;
use Tilttek\WestMarches\Signup;
use Tilttek\WestMarches\Tests\Unit\Fixture\InterruptedStore;
use Tilttek\WestMarches\Tests\Unit\Fixture\MarchesTestCase;
use Tilttek\WestMarches\WaitingCharacter;
use Tilttek\WestMarches\WestMarches;

/**
 * The outing "small" has two seats, taken by "a" and "b"; "d", then "e", wait or not as each test says.
 */
#[CoversClass(WestMarches::class)]
#[CoversClass(WaitingCharacter::class)]
final class WaitingListTest extends MarchesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->marches->addCharacter(new Character('e', 'c', 'pe', 'Hero e'));
        $this->marches->propose(new Outing('small', 'c', 'pa', 'Small', $this->minutes(0), maxPlayers: 2));
        $this->marches->signUp('small', 'a', $this->minutes(1));
        $this->marches->signUp('small', 'b', $this->minutes(1));
    }

    public function testACharacterWaitsOnceThePartyIsFull(): void
    {
        $this->marches->withdraw('small', 'b');
        $this->conflict(fn (): mixed => $this->marches->joinWaitingList('small', 'd', $this->minutes(2)), 'The outing "small" has a free seat: sign up for it.');
        $this->marches->signUp('small', 'b', $this->minutes(2));

        $waiting = $this->marches->joinWaitingList('small', 'd', $this->minutes(3));
        self::assertEquals([new Signup('d', 'pd', $this->minutes(3))], $waiting->waiting);
        self::assertSame(['a', 'b'], $waiting->characters());
        self::assertSame($waiting, $this->marches->outing('small'));
        self::assertSame(2, $this->marches->character('d')->revision);

        $this->marches->withdraw('small', 'a');
        self::assertSame(['d', 'e'], $this->marches->joinWaitingList('small', 'e', $this->minutes(4))->waitingCharacters(), 'A free seat does not let a newcomer pass who waits already.');
    }

    public function testTheWaitingListRefusesWhoCannotPlay(): void
    {
        $this->marches->addCharacter(new Character('a2', 'c', 'pa', 'Second of pa'));
        $this->marches->addCharacter(new Character('d2', 'c', 'pd', 'Second of pd'));
        $this->marches->addCharacter(new Character('gmc', 'c', 'gm1', 'Played by gm1'));
        $this->marches->addCharacter(new Character('foreign', 'other', 'px', 'X'));
        $this->marches->retireCharacter('e');
        $this->marches->take('small', 'gm1', $this->minutes(9));
        $this->marches->joinWaitingList('small', 'd', $this->minutes(2));

        foreach ([
            'foreign' => 'The character "foreign" belongs to another campaign.',
            'e' => 'The character "e" is retired.',
            'a' => '"pa" already has a character in the party.',
            'a2' => '"pa" already has a character in the party.',
            'd' => '"pd" already has a character on the waiting list.',
            'd2' => '"pd" already has a character on the waiting list.',
            'gmc' => '"gm1" runs the outing and plays no character in it.',
        ] as $character => $message) {
            $this->conflict(fn (): mixed => $this->marches->joinWaitingList('small', $character, $this->minutes(3)), $message);
        }

        self::assertSame(['d'], $this->marches->outing('small')->waitingCharacters());

        $this->marches->cancel('small', 'gm1');
        $this->conflict(fn (): mixed => $this->marches->joinWaitingList('small', 'd', $this->minutes(3)), 'The outing "small" is cancelled.');
        $this->conflict(fn (): mixed => $this->marches->leaveWaitingList('small', 'd'), 'The outing "small" is cancelled.');
        $this->conflict(fn (): mixed => $this->marches->admit('small', 'd', 'gm1', $this->minutes(3)), 'The outing "small" is cancelled.');

        $this->expectException(CharacterNotFound::class);
        $this->marches->joinWaitingList('o1', 'ghost', $this->minutes(3));
    }

    public function testAWaitingListHoldsFiftyCharacters(): void
    {
        for ($i = 1; $i <= 51; ++$i) {
            $this->marches->addCharacter(new Character('x'.$i, 'c', 'px'.$i, 'X'));
        }

        for ($i = 1; $i <= 50; ++$i) {
            $this->marches->joinWaitingList('small', 'x'.$i, $this->minutes(2));
        }

        self::assertCount(50, $this->marches->waitingList('small'));
        $this->conflict(fn (): mixed => $this->marches->joinWaitingList('small', 'x51', $this->minutes(2)), 'The waiting list of the outing "small" is full.');
        self::assertSame(1, $this->marches->character('x51')->revision);
    }

    public function testWaitingHoldsNobodyBack(): void
    {
        $this->marches->propose(new Outing('other', 'c', 'pa', 'Other', $this->minutes(0), maxPlayers: 1));
        $this->marches->signUp('other', 'e', $this->minutes(1));
        $this->marches->joinWaitingList('small', 'd', $this->minutes(2));
        $this->marches->joinWaitingList('other', 'd', $this->minutes(2));

        self::assertSame(['d'], $this->marches->signUp('o1', 'd', $this->minutes(3))->characters());
        self::assertSame(['d', 'e'], $this->marches->joinWaitingList('small', 'e', $this->minutes(3))->waitingCharacters(), 'A character out on an outing waits for a seat in another.');
        self::assertSame(['d'], $this->marches->outing('other')->waitingCharacters());
    }

    public function testNobodySignsUpPastThoseWhoWait(): void
    {
        $this->marches->joinWaitingList('small', 'd', $this->minutes(2));
        $this->conflict(fn (): mixed => $this->marches->signUp('small', 'e', $this->minutes(3)), 'The party of the outing "small" is full.');
        $this->marches->withdraw('small', 'b');

        $this->conflict(fn (): mixed => $this->marches->signUp('small', 'e', $this->minutes(3)), 'Others wait for a seat in the outing "small": join its waiting list.');
        $this->conflict(fn (): mixed => $this->marches->signUp('small', 'd', $this->minutes(3)), '"pd" already has a character on the waiting list.');

        $left = $this->marches->leaveWaitingList('small', 'd');
        self::assertSame([[], ['a']], [$left->waiting, $left->characters()]);
        self::assertSame($left, $this->marches->outing('small'));
        $this->conflict(fn (): mixed => $this->marches->leaveWaitingList('small', 'd'), 'The character "d" is not on the waiting list of the outing "small".');
        self::assertSame(['a', 'e'], $this->marches->signUp('small', 'e', $this->minutes(4))->characters());
    }

    public function testTheGameMasterOfTheOutingChoosesWhoeverTheyWant(): void
    {
        $this->marches->joinWaitingList('small', 'd', $this->minutes(2));
        $this->marches->joinWaitingList('small', 'e', $this->minutes(3));
        $this->marches->take('small', 'gm1', $this->minutes(9));
        $this->conflict(fn (): mixed => $this->marches->admit('small', 'e', 'gm1', $this->minutes(4)), 'The party of the outing "small" is full.');
        $this->marches->withdraw('small', 'a');

        $this->denied(fn (): mixed => $this->marches->admit('small', 'e', 'gm2', $this->minutes(4)), 'Only "gm1", who runs the outing "small", admits a character from its waiting list.');
        $this->conflict(fn (): mixed => $this->marches->admit('small', 'a', 'gm1', $this->minutes(4)), 'The character "a" is not on the waiting list of the outing "small".');

        $admitted = $this->marches->admit('small', 'e', 'gm1', $this->minutes(4));
        self::assertEquals([new Signup('b', 'pb', $this->minutes(1)), new Signup('e', 'pe', $this->minutes(4))], $admitted->party);
        self::assertSame(['d'], $admitted->waitingCharacters());
        self::assertSame($admitted, $this->marches->outing('small'));
        self::assertSame(3, $this->marches->character('e')->revision);

        $this->expectException(OutingNotFound::class);
        $this->marches->admit('ghost', 'e', 'gm1', $this->minutes(4));
    }

    public function testAnyActiveGameMasterChoosesWhileNobodyHasTakenTheOuting(): void
    {
        $this->marches->joinWaitingList('small', 'd', $this->minutes(2));
        $this->marches->withdraw('small', 'a');
        $this->denied(fn (): mixed => $this->marches->admit('small', 'd', 'pa', $this->minutes(4)), '"pa" is not an active game master of the campaign.');
        self::assertSame(['b', 'd'], $this->marches->admit('small', 'd', 'gm2', $this->minutes(4))->characters());
    }

    public function testNobodyGoneOrDeadIsAdmitted(): void
    {
        $this->marches->joinWaitingList('small', 'd', $this->minutes(2));
        $this->marches->withdraw('small', 'a');
        $this->marches->signUp('o1', 'd', $this->minutes(3));
        $this->conflict(fn (): mixed => $this->marches->admit('small', 'd', 'gm1', $this->minutes(4)), 'The character "d" is signed up for the outing "o1".');

        $this->marches->take('o1', 'gm2', $this->minutes(5));
        $this->marches->report(new OutingReport('o1', 'gm2', $this->minutes(5), 'S', [new CharacterOutcome('d', died: true)]));
        $this->conflict(fn (): mixed => $this->marches->admit('small', 'd', 'gm1', $this->minutes(6)), 'The character "d" is dead.');
        self::assertFalse($this->marches->waitingList('small')[0]->available);
        $this->conflict(fn (): mixed => $this->marches->signUp('small', 'e', $this->minutes(6)), 'Others wait for a seat in the outing "small": join its waiting list.');

        $this->marches->leaveWaitingList('small', 'd');
        self::assertSame(['b', 'e'], $this->marches->signUp('small', 'e', $this->minutes(6))->characters());
    }

    public function testTheListTellsWhenEachPlayerLastPlayed(): void
    {
        self::assertSame([], $this->marches->waitingList('small'));

        // "pd" plays "d", then "d2"; "d2" goes to "pe", whose own outings alone count for "pe". The reports are written
        // out of order.
        $this->marches->addCharacter(new Character('d2', 'c', 'pd', 'Second of pd'));
        $this->play('late', 'd2', 50);
        $this->play('early', 'd', 20);
        $this->marches->transferCharacter('d2', 'pe', 'gm1');
        $this->marches->joinWaitingList('small', 'd2', $this->minutes(60));
        $this->marches->joinWaitingList('small', 'd', $this->minutes(61));

        self::assertEquals([
            new WaitingCharacter($this->marches->character('d2'), $this->minutes(60), null, true),
            new WaitingCharacter($this->marches->character('d'), $this->minutes(61), $this->minutes(50), true),
        ], $this->marches->waitingList('small'));

        $this->play('since', 'd', 70, levels: 3);
        $this->marches->signUp('o1', 'd2', $this->minutes(71));
        [$busy, $risen] = $this->marches->waitingList('small');
        self::assertSame([false, 'd2'], [$busy->available, $busy->character->id]);
        self::assertSame([true, 4], [$risen->available, $risen->character->level]);
        self::assertEquals($this->minutes(70), $risen->lastPlayedAt);

        $this->expectException(OutingNotFound::class);
        $this->marches->waitingList('ghost');
    }

    public function testAnEmptyListReadsNoHistory(): void
    {
        $store = new InterruptedStore($this->store);
        $store->before('outings', static fn (): never => self::fail('Every outing of the campaign was read for nothing.'));

        self::assertSame([], new WestMarches($store)->waitingList('small'));
    }

    public function testAGameMasterWhoWaitsForASeatCannotRunTheOuting(): void
    {
        $this->marches->addCharacter(new Character('gmc', 'c', 'gm1', 'Played by gm1'));
        $this->marches->joinWaitingList('small', 'gmc', $this->minutes(2));

        $message = '"gm1" waits for a seat in the outing "small" and cannot run it.';
        $this->conflict(fn (): mixed => $this->marches->take('small', 'gm1', $this->minutes(9)), $message);
        $this->marches->take('small', 'gm2', $this->minutes(9));
        $this->conflict(fn (): mixed => $this->marches->handOver('small', 'gm1'), $message);

        $this->marches->leaveWaitingList('small', 'gmc');
        self::assertSame('gm1', $this->marches->handOver('small', 'gm1')->gameMaster);
    }

    public function testACharacterLeavesTheListBeforeItRetiresOrChangesHands(): void
    {
        $this->propose('o2', 1);
        $this->marches->joinWaitingList('small', 'd', $this->minutes(2));
        $this->conflict(fn (): mixed => $this->marches->retireCharacter('d'), 'The character "d" is on the waiting list of the outing "small".');
        $this->conflict(fn (): mixed => $this->marches->transferCharacter('d', 'pz', 'gm1'), 'The character "d" is on the waiting list of the outing "small".');

        $this->marches->leaveWaitingList('small', 'd');
        self::assertSame('pz', $this->marches->transferCharacter('d', 'pz', 'gm1')->player);
        self::assertSame(CharacterStatus::Retired, $this->marches->retireCharacter('d')->status);
    }

    public function testTheListIsEmptiedOnceTheOutingCloses(): void
    {
        $this->marches->joinWaitingList('small', 'd', $this->minutes(2));
        $this->marches->take('small', 'gm1', $this->minutes(9));
        self::assertSame(['d'], $this->marches->reschedule('small', $this->minutes(10))->waitingCharacters());
        $played = $this->marches->report(new OutingReport('small', 'gm1', $this->minutes(9), 'S', [new CharacterOutcome('a'), new CharacterOutcome('b')]));
        self::assertSame([OutingStatus::Played, [], ['a', 'b']], [$played->status, $played->waiting, $played->characters()]);
        self::assertSame([], $this->marches->waitingList('small'));
        self::assertSame(CharacterStatus::Retired, $this->marches->retireCharacter('d')->status);
    }

    /**
     * @param array{int|null, int|null} $levels
     */
    #[DataProvider('levels')]
    public function testLevelsAdvisedRefuseNobody(array $levels, bool $suits): void
    {
        $kept = $this->marches->propose(new Outing('advised', 'c', 'pa', 'Advised', $this->minutes(0), minLevel: $levels[0], maxLevel: $levels[1]));

        self::assertSame($levels, [$kept->minLevel, $kept->maxLevel]);
        self::assertSame($suits, $kept->suits($this->marches->character('d')->level));
        self::assertSame(['d'], $this->marches->signUp('advised', 'd', $this->minutes(1))->characters());
    }

    /**
     * @return iterable<string, array{array{int|null, int|null}, bool}>
     */
    public static function levels(): iterable
    {
        yield 'none' => [[null, null], true];
        yield 'too high for it' => [[2, 5], false];
        yield 'up to its own' => [[null, 1], true];
    }

    private function play(string $outing, string $character, int $minutes, int $levels = 0): void
    {
        $this->propose($outing, 1);
        $this->marches->signUp($outing, $character, $this->minutes(1));
        $this->marches->take($outing, 'gm1', $this->minutes($minutes));
        $this->marches->report(new OutingReport($outing, 'gm1', $this->minutes($minutes), 'S', [new CharacterOutcome($character, levels: $levels)]));
    }
}
