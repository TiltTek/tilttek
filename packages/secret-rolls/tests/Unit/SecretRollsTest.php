<?php

declare(strict_types=1);

namespace Tilttek\SecretRolls\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Xoshiro256StarStar;
use Random\Randomizer;
use RoundingMode;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Tilttek\Dice\DiceRoller;
use Tilttek\Dice\Exception\InvalidExpression;
use Tilttek\Dice\Fairness\Seed;
use Tilttek\SecretRolls\Encoding;
use Tilttek\SecretRolls\Exception\InvalidSecretRoll;
use Tilttek\SecretRolls\Exception\SecretRollRefused;
use Tilttek\SecretRolls\HiddenRoll;
use Tilttek\SecretRolls\Journal\EntryKind;
use Tilttek\SecretRolls\Journal\JournalEntry;
use Tilttek\SecretRolls\Journal\SceneJournal;
use Tilttek\SecretRolls\RollCommitment;
use Tilttek\SecretRolls\RollMode;
use Tilttek\SecretRolls\RollOpening;
use Tilttek\SecretRolls\RollVerifier;
use Tilttek\SecretRolls\SecretRolls;
use Tilttek\SecretRolls\Store\InMemorySecretRollStore;
use Tilttek\SecretRolls\Tests\Unit\Fixture\HeadOnlyStore;
use Tilttek\SecretRolls\Tests\Unit\Fixture\Table;

#[CoversClass(SecretRolls::class)]
final class SecretRollsTest extends TestCase
{
    use ClockSensitiveTrait;

    public function testARollIsSealedAndOnlyItsCommitmentIsPublished(): void
    {
        $table = new Table();
        $hidden = $table->rolls->roll('cave', '1d20+3', 'gm-1', 'Perception of the goblins', at: Table::at());

        self::assertSame(Encoding::rollId('cave', 1), $hidden->roll());
        self::assertSame('cave', $hidden->scene());
        self::assertSame(1, $hidden->opening->position);
        self::assertSame('1d20+3', $hidden->opening->expression);
        self::assertSame('NegativeInfinity', $hidden->opening->rounding);
        self::assertSame('Perception of the goblins', $hidden->opening->context);
        self::assertSame('gm-1', $hidden->roller);
        self::assertEquals(Table::at(), $hidden->rolledAt);
        self::assertSame($hidden, $table->rolls->hidden($hidden->roll()));

        [$entry] = $table->published;
        self::assertSame(EntryKind::Committed, $entry->kind);
        self::assertSame($hidden->commitment()->hex, $entry->commitment);
        self::assertSame(JournalEntry::GENESIS, $entry->previous);
        self::assertNull($entry->opening);
        self::assertSame([$entry], $table->rolls->journal('cave')->entries);
        self::assertTrue(new RollVerifier()->verify($hidden->opening, RollCommitment::fromHex($hidden->commitment()->hex)));
    }

    public function testTheMomentsAreReadOnTheClockGiven(): void
    {
        $clock = new MockClock(Table::at());
        $rolls = new SecretRolls(new InMemorySecretRollStore(), clock: $clock);

        $hidden = $rolls->roll('cave', '1d6');
        self::assertEquals(Table::at(), $hidden->rolledAt);
        self::assertEquals(Table::at('2026-11-12 19:00:00'), $rolls->roll('cave', '1d6', at: Table::at('2026-11-12 19:00:00'))->rolledAt);

        $clock->modify('+5 minutes');
        [$reveal] = $rolls->reveal('cave', $hidden->roll());
        self::assertEquals(Table::at('2026-11-12 20:05:00'), $reveal->at);

        $clock->modify('+5 minutes');
        [$closing] = $rolls->close('cave');
        self::assertEquals(Table::at('2026-11-12 20:10:00'), $closing->at);
    }

    public function testWithoutAClockTheGlobalClockIsRead(): void
    {
        $rolls = new SecretRolls(new InMemorySecretRollStore());

        self::mockTime(Table::at('2026-11-12 21:00:00'));
        $hidden = $rolls->roll('cave', '1d6');
        self::assertEquals(Table::at('2026-11-12 21:00:00'), $hidden->rolledAt);

        self::mockTime(Table::at('2026-11-12 21:30:00'));
        self::assertEquals(Table::at('2026-11-12 21:30:00'), $rolls->reveal('cave', $hidden->roll())[0]->at);
        self::assertEquals(Table::at('2026-11-12 21:30:00'), $rolls->close('cave')[0]->at);
    }

    public function testTheResultIsRolledFromTheSeedWithTheRollAsClientSeed(): void
    {
        $table = new Table();
        $hidden = $table->rolls->roll('cave', '4d6', rounding: RoundingMode::PositiveInfinity);
        $again = new DiceRoller()->rollVerifiable(new DiceRoller()->parse('4d6'), Seed::fromHex($hidden->opening->seed), $hidden->roll(), 0, RoundingMode::PositiveInfinity);

        self::assertSame('PositiveInfinity', $hidden->opening->rounding);
        self::assertSame($again->result->toArray(), $hidden->opening->result);
        self::assertSame(64, \strlen($hidden->opening->seed));
    }

    public function testAnInputIsReadInTheNotationOfItsLocale(): void
    {
        $table = new Table();

        self::assertSame('2d6', $table->rolls->roll('cave', '2d6', locale: 'en')->opening->expression);
        self::assertSame('1d8', $table->rolls->roll('cave', new DiceRoller()->parse('1d8'))->opening->expression);
    }

    public function testEachRollChainsOnTheLastEntry(): void
    {
        $table = new Table();
        $first = $table->rolls->roll('cave', '1d6');
        $second = $table->rolls->roll('cave', '1d6');
        $journal = $table->rolls->journal('cave');

        self::assertSame(2, $second->opening->position);
        self::assertSame(Encoding::rollId('cave', 2), $second->roll());
        self::assertSame($journal->entries[0]->hash, $journal->entries[1]->previous);
        self::assertNotSame($first->opening->seed, $second->opening->seed);
        self::assertTrue($journal->holds());
    }

    public function testARollReadsTheHeadOfTheJournalNeverTheWholeJournal(): void
    {
        $table = new Table();
        $rolls = new SecretRolls(new HeadOnlyStore($table->store), $table, secure: new Randomizer(new Xoshiro256StarStar(7)));

        for ($roll = 1; $roll <= 50; ++$roll) {
            self::assertSame($roll, $rolls->roll('cave', '1d20')->opening->position);
        }

        $journal = $table->rolls->journal('cave');
        self::assertCount(50, $journal->entries);
        self::assertTrue($journal->holds());
        self::assertSame($journal->head(), $table->store->head('cave')->hash);
    }

    public function testARevealPublishesTheOpeningsInTheOrderGivenOnce(): void
    {
        $table = new Table();
        $first = $table->rolls->roll('cave', '1d6');
        $second = $table->rolls->roll('cave', '1d6');

        $entries = $table->rolls->reveal('cave', $second->roll(), $first->roll(), $second->roll());

        self::assertCount(2, $entries);
        self::assertSame([3, 4], [$entries[0]->position, $entries[1]->position]);
        self::assertEquals($second->opening, $entries[0]->opening);
        self::assertEquals($first->opening, $entries[1]->opening);
        self::assertSame($entries[0]->hash, $entries[1]->previous);
        self::assertSame($table->rolls->journal('cave')->entries[1]->hash, $entries[0]->previous);
        self::assertSame($entries, \array_slice($table->published, 2));
        self::assertTrue($table->rolls->journal('cave')->holds());
    }

    public function testARollIsRevealedOnce(): void
    {
        $table = new Table();
        $roll = $table->rolls->roll('cave', '1d6')->roll();
        $table->rolls->reveal('cave', $roll);

        $this->expectException(SecretRollRefused::class);
        $this->expectExceptionMessageIsOrContains('revealed already');

        $table->rolls->reveal('cave', $roll);
    }

    public function testOnlyARollOfTheSceneIsRevealed(): void
    {
        $table = new Table();
        $roll = $table->rolls->roll('cave', '1d6')->roll();

        $this->expectException(SecretRollRefused::class);
        $this->expectExceptionMessageIsOrContains('The scene forest committed no roll');

        $table->rolls->reveal('forest', $roll);
    }

    public function testARollWhoseOpeningTheStoreLostIsNotRevealed(): void
    {
        $store = new InMemorySecretRollStore();
        $table = new Table();
        $hidden = $table->rolls->roll('cave', '1d6');
        $store->append($table->published[0]);

        $this->expectException(SecretRollRefused::class);
        $this->expectExceptionMessageIsOrContains('no sealed roll');

        new SecretRolls($store)->reveal('cave', $hidden->roll());
    }

    public function testNothingIsAppendedWhenOneRollOfARevealIsRefused(): void
    {
        $table = new Table();
        $roll = $table->rolls->roll('cave', '1d6')->roll();

        try {
            $table->rolls->reveal('cave', $roll, 'ffffffffffffffffffffffffffffffff');
            self::fail('The unknown roll was revealed.');
        } catch (SecretRollRefused) {
            self::assertCount(1, $table->rolls->journal('cave')->entries);
        }
    }

    public function testClosingRevealsTheRollsChosenAndWithholdsTheOthers(): void
    {
        $table = new Table();
        $shown = $table->rolls->roll('cave', '1d6')->roll();
        $kept = $table->rolls->roll('cave', '1d6')->roll();

        $entries = $table->rolls->close('cave', $shown);
        $journal = $table->rolls->journal('cave');

        self::assertSame([EntryKind::Revealed, EntryKind::Closed], array_map(static fn (JournalEntry $entry): EntryKind => $entry->kind, $entries));
        self::assertSame(4, $entries[1]->position);
        self::assertSame($entries[0]->hash, $entries[1]->previous);
        self::assertSame($entries[1], $table->published[3]);
        self::assertTrue($journal->isClosed());
        self::assertSame([$kept], array_map(static fn (JournalEntry $entry): ?string => $entry->roll, $journal->withheld()));
        self::assertTrue($journal->holds());
    }

    public function testClosingWithoutARollRevealsNone(): void
    {
        $table = new Table();
        $table->rolls->roll('cave', '1d6');

        $entries = $table->rolls->close('cave');

        self::assertCount(1, $entries);
        self::assertSame(EntryKind::Closed, $entries[0]->kind);
        self::assertSame(2, $entries[0]->position);
    }

    public function testAWithheldRollIsStillRevealedAfterTheScene(): void
    {
        $table = new Table();
        $roll = $table->rolls->roll('cave', '1d6')->roll();
        $table->rolls->close('cave');

        $table->rolls->reveal('cave', $roll);

        self::assertSame([], $table->rolls->journal('cave')->withheld());
        self::assertTrue($table->rolls->journal('cave')->holds());
    }

    public function testClosingRevealingAllRevealsEveryRollLeft(): void
    {
        $table = new Table();
        $first = $table->rolls->roll('cave', '1d6')->roll();
        $second = $table->rolls->roll('cave', '1d6')->roll();
        $table->rolls->reveal('cave', $first);

        $entries = $table->rolls->closeRevealingAll('cave');

        self::assertCount(2, $entries);
        self::assertSame($second, $entries[0]->roll);
        self::assertSame([], $table->rolls->journal('cave')->withheld());
        self::assertTrue($table->rolls->journal('cave')->holds());
    }

    public function testAClosedSceneTakesNoRollNorASecondClosing(): void
    {
        $table = new Table();
        $table->rolls->close('cave');

        try {
            $table->rolls->roll('cave', '1d6');
            self::fail('A closed scene took a roll.');
        } catch (SecretRollRefused $secretRollRefused) {
            self::assertStringContainsString('The scene cave is closed', $secretRollRefused->getMessage());
        }

        $this->expectException(SecretRollRefused::class);

        $table->rolls->close('cave');
    }

    public function testAFullSceneTakesNoRoll(): void
    {
        $store = $this->filled(SceneJournal::MAX_ROLLS);

        $this->expectException(SecretRollRefused::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('holds %d entries', SceneJournal::MAX_ROLLS));

        new SecretRolls($store)->roll('cave', '1d6');
    }

    public function testASceneOneBelowTheLimitStillTakesARoll(): void
    {
        $store = $this->filled(SceneJournal::MAX_ROLLS - 1);

        self::assertSame(SceneJournal::MAX_ROLLS, new SecretRolls($store)->roll('cave', '1d6')->opening->position);
    }

    public function testTheSceneTheRollerAndTheContextAreChecked(): void
    {
        $table = new Table();

        foreach ([['bad scene', null, null], ['cave', '', null], ['cave', null, "two\nlines"], ['cave', null, str_repeat('a', Encoding::MAX_CONTEXT + 1)], ['cave', str_repeat('a', Encoding::MAX_ROLLER + 1), null]] as [$scene, $roller, $context]) {
            try {
                $table->rolls->roll($scene, '1d6', $roller, $context);
                self::fail('A roll was taken with a value the library refuses.');
            } catch (InvalidSecretRoll) {
                self::assertSame([], $table->rolls->journal('cave')->entries);
            }
        }

        self::assertSame(str_repeat('a', Encoding::MAX_CONTEXT), $table->rolls->roll('cave', '1d6', str_repeat('r', Encoding::MAX_ROLLER), str_repeat('a', Encoding::MAX_CONTEXT))->opening->context);
    }

    public function testAnInputThatDoesNotReadIsRefusedBeforeAnythingIsKept(): void
    {
        $table = new Table();

        try {
            $table->rolls->roll('cave', '1d');
            self::fail('An input that does not read was rolled.');
        } catch (InvalidExpression) {
            self::assertSame([], $table->published);
        }
    }

    public function testARollWithoutATimeIsDatedNow(): void
    {
        $before = new DateTimeImmutable('-1 second');
        $hidden = new Table()->rolls->roll('cave', '1d6');

        self::assertGreaterThanOrEqual($before, $hidden->rolledAt);
        self::assertLessThanOrEqual(new DateTimeImmutable('+1 second'), $hidden->rolledAt);
    }

    public function testTheDefaultsRollFromASecureSourceAndPublishNothing(): void
    {
        $store = new InMemorySecretRollStore();
        $hidden = new SecretRolls($store)->roll('cave', '1d6');

        self::assertSame($hidden, $store->hidden($hidden->roll()));
        self::assertNull(new SecretRolls($store)->hidden('ffffffffffffffffffffffffffffffff'));
    }

    private function filled(int $count): InMemorySecretRollStore
    {
        $store = new InMemorySecretRollStore();
        $previous = JournalEntry::GENESIS;

        for ($position = 1; $position <= $count; ++$position) {
            $opening = new RollOpening(Encoding::rollId('cave', $position), 'cave', $position, '1d2', 'NegativeInfinity', str_repeat('0', 64), [['total' => 1]], null);
            $entry = JournalEntry::committed(new HiddenRoll($opening, null, Table::at()), $previous);
            $store->append($entry);
            $previous = $entry->hash;
        }

        return $store;
    }

    public function testABlindRollIsSeenByNoOneBeforeItsReveal(): void
    {
        $table = new Table();
        $hidden = $table->rolls->roll('cave', '1d20', 'seat:2', 'Is the floor trapped?', mode: RollMode::Blind);

        self::assertNull($table->rolls->view($hidden->roll(), 'seat:2'), 'The player who rolled does not see a blind roll.');
        self::assertNull($table->rolls->view($hidden->roll(), 'seat:gm', gameMaster: true), 'The game master does not see a blind roll.');
        self::assertNull($table->rolls->view($hidden->roll(), 'seat:2', gameMaster: true), 'A game master who rolled blind does not see it either.');
        self::assertNull($table->rolls->view($hidden->roll(), 'seat:3'));
        self::assertNull($table->rolls->view($hidden->roll()));

        [$entry] = $table->published;
        self::assertSame(RollMode::Blind, $entry->mode, 'The table knows a blind roll was made.');
        self::assertNull($entry->opening);

        $table->rolls->reveal('cave', $hidden->roll());

        foreach ([[null, false], ['seat:2', false], ['seat:gm', true], ['seat:3', false]] as [$viewer, $gameMaster]) {
            self::assertSame($hidden->opening, $table->rolls->view($hidden->roll(), $viewer, $gameMaster));
        }

        self::assertSame([], $table->rolls->journal('cave')->problems());
    }

    public function testAGameMasterRollIsSeenByTheGameMasterAndWhoeverRolled(): void
    {
        $table = new Table();
        $roll = $table->rolls->roll('cave', '1d20', 'seat:2', mode: RollMode::GameMaster)->roll();

        self::assertNotNull($table->rolls->view($roll, 'seat:2'));
        self::assertNotNull($table->rolls->view($roll, 'seat:gm', gameMaster: true));
        self::assertNull($table->rolls->view($roll, 'seat:3'));
        self::assertNull($table->rolls->view($roll));
        self::assertSame(RollMode::GameMaster, $table->rolls->roll('cave', '1d6')->mode, "A roll is the game master's unless told otherwise.");
    }

    public function testARollForOneselfIsSeenByWhoeverRolledAlone(): void
    {
        $table = new Table();
        $roll = $table->rolls->roll('cave', '1d20', 'seat:2', mode: RollMode::SelfOnly)->roll();

        self::assertNotNull($table->rolls->view($roll, 'seat:2'));
        self::assertNull($table->rolls->view($roll, 'seat:gm', gameMaster: true));
        self::assertNull($table->rolls->view($roll, 'seat:3'));

        $table->rolls->close('cave', $roll);
        self::assertNotNull($table->rolls->view($roll, 'seat:gm', gameMaster: true), 'Revealed at the closing, everyone sees it.');
    }

    public function testARollForOneselfNamesItsRoller(): void
    {
        $table = new Table();

        try {
            $table->rolls->roll('cave', '1d20', mode: RollMode::SelfOnly);
            self::fail('A roll for oneself without a roller was made.');
        } catch (InvalidSecretRoll $invalidSecretRoll) {
            self::assertSame('A roll for oneself names its roller, the only one to see it.', $invalidSecretRoll->getMessage());
        }

        self::assertSame([], $table->published);
    }

    public function testAPublicRollIsRevealedAtOnceAndChecksOut(): void
    {
        $table = new Table();
        $first = $table->rolls->roll('cave', '1d6');
        $hidden = $table->rolls->roll('cave', '1d20+2', 'seat:2', at: Table::at(), mode: RollMode::Public);

        [, $committed, $revealed] = $table->published;
        self::assertSame(EntryKind::Committed, $committed->kind);
        self::assertSame(RollMode::Public, $committed->mode);
        self::assertSame(EntryKind::Revealed, $revealed->kind);
        self::assertSame(3, $revealed->position);
        self::assertSame($committed->hash, $revealed->previous);
        self::assertEquals(Table::at(), $revealed->at);
        self::assertSame($hidden->opening, $revealed->opening);
        self::assertSame($hidden->opening, $table->rolls->view($hidden->roll(), 'seat:3'));
        self::assertNull($table->rolls->view($first->roll(), 'seat:3'));
        self::assertSame([], $table->rolls->journal('cave')->problems());
        self::assertTrue(new RollVerifier()->verifyPublished($revealed->opening->toArray(), (string) $committed->commitment));

        $this->expectException(SecretRollRefused::class);
        $table->rolls->reveal('cave', $hidden->roll());
    }

    public function testAPublicRollReadsOnlyTheHeadOfItsScene(): void
    {
        $store = new HeadOnlyStore(new InMemorySecretRollStore());
        $rolls = new SecretRolls($store);

        $rolls->roll('cave', '1d6', mode: RollMode::Public);
        $rolls->roll('cave', '1d6', mode: RollMode::Public);

        self::assertSame(4, $store->head('cave')->length);
    }

    public function testARollTheStoreDoesNotKeepShowsNothing(): void
    {
        self::assertNull(new Table()->rolls->view(str_repeat('a', 32), 'seat:2', gameMaster: true));
    }
}
