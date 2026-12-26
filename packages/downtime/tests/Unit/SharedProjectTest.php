<?php

declare(strict_types=1);

namespace Tilttek\Downtime\Tests\Unit;

use Closure;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Downtime\Contract\EntryStore;
use Tilttek\Downtime\Contribution;
use Tilttek\Downtime\Downtime;
use Tilttek\Downtime\Entry;
use Tilttek\Downtime\Event\DowntimeEvent;
use Tilttek\Downtime\Event\ProjectJoined;
use Tilttek\Downtime\Event\ProjectLeft;
use Tilttek\Downtime\Exception\DowntimeConflict;
use Tilttek\Downtime\Exception\DowntimeRefused;
use Tilttek\Downtime\Exception\InvalidDowntime;
use Tilttek\Downtime\Rules\InMemoryRuleBook;
use Tilttek\Downtime\Stage;
use Tilttek\Downtime\Store\InMemoryEntryStore;
use Tilttek\Downtime\SystemRules;
use Tilttek\Downtime\Tests\Unit\Fixture\Interleaved;
use Tilttek\Downtime\Tests\Unit\Fixture\Observed;
use Tilttek\Downtime\Tests\Unit\Fixture\Rules;
use Tilttek\Downtime\Tests\Unit\Fixture\Table;

#[CoversClass(Contribution::class)]
#[CoversClass(Entry::class)]
#[CoversClass(Downtime::class)]
#[CoversClass(InMemoryEntryStore::class)]
#[CoversClass(ProjectJoined::class)]
#[CoversClass(ProjectLeft::class)]
final class SharedProjectTest extends TestCase
{
    private const string CAMPAIGN = 'campaign-1';

    private const string GM = 'member-1';

    private const string ARIA = 'member-2';

    private const string BRAM = 'member-3';

    private InMemoryEntryStore $store;

    private Observed $observed;

    private Downtime $downtime;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryEntryStore();
        $this->observed = new Observed();
        $this->downtime = $this->service($this->store);
    }

    private function service(EntryStore $store, int $days = 5): Downtime
    {
        return new Downtime(
            $store,
            new InMemoryRuleBook(new SystemRules(Rules::SYSTEM, [Rules::crafting($days), Rules::training()])),
            new Table([self::CAMPAIGN => self::GM], ['aria' => self::ARIA, 'bram' => self::BRAM, 'cleo' => 'member-4']),
            observer: $this->observed,
        );
    }

    private function choose(string $id, string $character = 'aria', bool $shared = true, string $activity = 'crafting'): Entry
    {
        $entry = $this->downtime->choose($id, self::CAMPAIGN, $character, Rules::SYSTEM, $activity, self::GM, $shared);
        $this->observed->take();

        return $entry;
    }

    /**
     * @return array<string, int> the days each character spent, by its identifier
     */
    private function days(Entry $entry): array
    {
        return array_column($entry->contributions, 'days', 'character');
    }

    /**
     * @param list<Contribution> $contributions
     */
    private static function project(array $contributions, int $progress = 0, Stage $stage = Stage::Queued): Entry
    {
        return new Entry('lair', self::CAMPAIGN, 'aria', self::ARIA, Rules::SYSTEM, Rules::crafting(), $stage, $progress, contributions: $contributions);
    }

    public function testAnActivityIsNotSharedUnlessChosenSo(): void
    {
        $private = $this->downtime->choose('sword', self::CAMPAIGN, 'aria', Rules::SYSTEM, 'crafting', self::ARIA);

        self::assertFalse($private->isShared());
        self::assertSame(['aria'], $private->contributors());
        self::assertTrue($private->concerns('aria'));
        self::assertFalse($private->concerns('bram'));
        $this->assertRefused('Only a shared project is joined. The entry sword is queued.', fn (): Entry => $this->downtime->join('sword', 'bram', self::BRAM));

        $advanced = $private->advancedBy(2);
        self::assertSame([2, 0], [$advanced->spentBy('aria'), $advanced->spentBy('bram')]);
        self::assertSame([], $advanced->contributions);
    }

    public function testCharactersJoinASharedProjectAndSpendTheirDaysOnIt(): void
    {
        $shared = $this->choose('lair');
        self::assertTrue($shared->isShared());
        self::assertSame(['aria'], $shared->contributors());

        $joined = $this->downtime->join('lair', 'bram', self::BRAM);
        self::assertSame(['aria', 'bram'], $joined->contributors());
        self::assertSame(2, $joined->version);
        self::assertSame([[ProjectJoined::class, 'lair', self::CAMPAIGN, 'bram']], $this->facts());

        [$advanced] = $this->downtime->advance(self::CAMPAIGN, 2, self::GM);
        self::assertSame(['aria' => 2, 'bram' => 2], $this->days($advanced));
        self::assertSame([4, Stage::Queued], [$advanced->progress, $advanced->stage]);
        self::assertSame([2, 2, 0], [$advanced->spentBy('aria'), $advanced->spentBy('bram'), $advanced->spentBy('cleo')]);
    }

    public function testTheDaysAProjectDoesNotNeedGoToTheNextEntryOfEachCharacter(): void
    {
        $this->choose('lair');
        $this->downtime->join('lair', 'bram', self::BRAM);
        $this->choose('aria-training', 'aria', false, 'training');
        $this->choose('bram-sword', 'bram', false);

        $changed = $this->downtime->advance(self::CAMPAIGN, 4, self::GM);

        self::assertSame(['lair', 'aria-training', 'bram-sword'], array_map(static fn (Entry $entry): string => $entry->id, $changed));
        self::assertSame(['aria' => 3, 'bram' => 2], $this->days($changed[0]));
        self::assertSame(Stage::AwaitingRoll, $changed[0]->stage);
        self::assertSame([1, 2], [$changed[1]->progress, $changed[2]->progress]);
    }

    public function testACharacterWhoseDaysAreSpentLeavesTheProjectToTheOthers(): void
    {
        $this->choose('bram-sword', 'bram', false);
        $this->choose('lair');
        $this->downtime->join('lair', 'bram', self::BRAM);
        $this->choose('aria-late', 'aria', false);

        $changed = $this->downtime->advance(self::CAMPAIGN, 3, self::GM);

        self::assertCount(2, $changed);
        self::assertSame(['aria' => 3, 'bram' => 0], $this->days($changed[1]));
    }

    public function testACharacterWhoLeavesItsDaysInTheProjectMayComeBack(): void
    {
        $this->choose('lair');
        $this->downtime->join('lair', 'bram', self::BRAM);
        $this->downtime->advance(self::CAMPAIGN, 1, self::GM);

        $this->observed->take();

        $left = $this->downtime->leave('lair', 'bram', self::BRAM);
        self::assertSame(['aria'], $left->contributors());
        self::assertSame([1, 2], [$left->spentBy('bram'), $left->progress]);
        self::assertTrue($left->concerns('bram'));
        self::assertSame([[ProjectLeft::class, 'lair', self::CAMPAIGN, 'bram']], $this->facts());
        self::assertSame([], $this->store->openOf(self::CAMPAIGN, 'bram', 8));
        self::assertCount(1, $this->downtime->log(self::CAMPAIGN, 'bram', self::BRAM));

        [$advanced] = $this->downtime->advance(self::CAMPAIGN, 1, self::GM);
        self::assertSame(['aria' => 2, 'bram' => 1], $this->days($advanced));

        $back = $this->downtime->join('lair', 'bram', self::BRAM);
        self::assertSame(['aria', 'bram'], $back->contributors());
        self::assertSame(['aria' => 2, 'bram' => 1], $this->days($back));
    }

    public function testAProjectStandsInTheQueueAndTheLogOfEachOfItsCharacters(): void
    {
        $this->choose('lair');
        $this->downtime->join('lair', 'bram', self::BRAM);

        self::assertCount(1, $this->store->openOf(self::CAMPAIGN, 'aria', 8));
        self::assertCount(1, $this->store->openOf(self::CAMPAIGN, 'bram', 8));
        self::assertSame([], $this->store->openOf(self::CAMPAIGN, 'cleo', 8));
        self::assertSame([], $this->store->entriesOf(self::CAMPAIGN, 'cleo', 8));
        self::assertSame([], $this->store->entriesOf('campaign-2', 'bram', 8));
        self::assertSame([], $this->store->openOf('campaign-2', 'bram', 8));
    }

    public function testAnAdvanceMadeWhileSomeoneJoinsKeepsNothingAndIsMadeAgainWithoutLosingADay(): void
    {
        $this->choose('lair');
        $store = new Interleaved($this->store);
        $downtime = $this->service($store);
        $store->meanwhile = fn (): Entry => $this->downtime->join('lair', 'bram', self::BRAM);

        try {
            $downtime->advance(self::CAMPAIGN, 1, self::GM);
            self::fail('The project changed meanwhile.');
        } catch (DowntimeConflict) {
            self::assertSame(['aria' => 0, 'bram' => 0], $this->days($this->downtime->entry('lair')));
        }

        self::assertSame(['aria' => 1, 'bram' => 1], $this->days($downtime->advance(self::CAMPAIGN, 1, self::GM)[0]));
    }

    public function testTwoAdvancesMadeAtOnceNeverCountADayTwice(): void
    {
        $this->choose('lair');
        $this->downtime->join('lair', 'bram', self::BRAM);
        $this->choose('bram-sword', 'bram', false);
        $store = new Interleaved($this->store);
        $store->meanwhile = fn (): array => $this->downtime->advance(self::CAMPAIGN, 3, self::GM);

        try {
            $this->service($store)->advance(self::CAMPAIGN, 3, self::GM);
            self::fail('The project changed meanwhile.');
        } catch (DowntimeConflict) {
        }

        self::assertSame(['aria' => 3, 'bram' => 2], $this->days($this->downtime->entry('lair')));
        self::assertSame(1, $this->downtime->entry('bram-sword')->progress);
    }

    public function testTwoCharactersWhoJoinAtOnceAreBothKeptOnceTheSecondTriesAgain(): void
    {
        $this->choose('lair');
        $store = new Interleaved($this->store);
        $downtime = $this->service($store);
        $store->meanwhile = fn (): Entry => $this->downtime->join('lair', 'bram', self::BRAM);

        try {
            $downtime->join('lair', 'cleo', 'member-4');
            self::fail('The project changed meanwhile.');
        } catch (DowntimeConflict) {
        }

        self::assertSame(['aria', 'bram', 'cleo'], $downtime->join('lair', 'cleo', 'member-4')->contributors());
    }

    public function testOnlyThePlayerOrTheGameMasterPutsACharacterToWork(): void
    {
        $this->choose('lair');

        $this->assertRefused('Only the player of the character bram, or the game master of the campaign campaign-1, does that.', fn (): Entry => $this->downtime->join('lair', 'bram', self::ARIA));
        self::assertSame(['aria', 'bram'], $this->downtime->join('lair', 'bram', self::GM)->contributors());
        $this->assertRefused('Only the player of the character bram, or the game master of the campaign campaign-1, does that.', fn (): Entry => $this->downtime->leave('lair', 'bram', self::ARIA));
    }

    public function testACharacterWithAFullQueueJoinsNothing(): void
    {
        $this->choose('lair');

        for ($i = 1; $i <= Downtime::MAX_QUEUE; ++$i) {
            $this->choose('sword-'.$i, 'bram', false);
        }

        $this->assertRefused('The character bram has 8 open entries already.', fn (): Entry => $this->downtime->join('lair', 'bram', self::BRAM));
        self::assertSame(1, $this->downtime->entry('lair')->version);
    }

    public function testJoiningAndLeavingAreRefusedOutOfPlace(): void
    {
        $this->choose('lair');
        $this->downtime->join('lair', 'bram', self::BRAM);

        $this->assertRefused('The character bram works on the project already. The entry lair is queued.', fn (): Entry => $this->downtime->join('lair', 'bram', self::BRAM));
        $this->assertRefused('The character a project was chosen for does not leave it: it is cancelled instead. The entry lair is queued.', fn (): Entry => $this->downtime->leave('lair', 'aria', self::ARIA));
        $this->assertRefused('The character cleo does not work on the project. The entry lair is queued.', fn (): Entry => $this->downtime->leave('lair', 'cleo', 'member-4'));

        $this->downtime->advance(self::CAMPAIGN, 5, self::GM);
        $this->assertRefused('Only a queued project is joined. The entry lair is awaiting_roll.', fn (): Entry => $this->downtime->join('lair', 'cleo', 'member-4'));
        $this->assertRefused('Only a queued project is left. The entry lair is awaiting_roll.', fn (): Entry => $this->downtime->leave('lair', 'bram', self::BRAM));
    }

    public function testAProjectKeepsItsCharactersToItsEnd(): void
    {
        $this->choose('lair');
        $this->downtime->join('lair', 'bram', self::BRAM);
        $this->downtime->advance(self::CAMPAIGN, 5, self::GM);
        $this->downtime->record('lair', 12, self::ARIA);

        $confirmed = $this->downtime->confirm('lair', self::GM);

        self::assertSame(['aria' => 3, 'bram' => 2], $this->days($confirmed));
        self::assertSame(['made'], $this->store->confirmedOutcomes(self::CAMPAIGN, 'bram', Rules::SYSTEM, 'crafting'));
        self::assertSame([], $this->store->confirmedOutcomes(self::CAMPAIGN, 'cleo', Rules::SYSTEM, 'crafting'));
    }

    public function testAProjectHasAtMostTwentyCharacters(): void
    {
        $project = self::project([new Contribution('aria')]);

        for ($i = 2; $i <= Entry::MAX_CONTRIBUTORS; ++$i) {
            $project = $project->joinedBy('helper-'.$i);
        }

        self::assertCount(20, $project->contributors());
        self::assertTrue($project->leftBy('helper-2')->joinedBy('helper-2')->contributions[1]->active);
        $this->assertRefused('A project has at most 20 characters. The entry lair is queued.', static fn (): Entry => $project->joinedBy('helper-21'));

        $this->expectException(InvalidDowntime::class);
        $this->expectExceptionMessageIsOrContains('A project has at most 20 characters.');
        self::project([...$project->contributions, new Contribution('helper-21')]);
    }

    public function testOnlyTheDaysOfTheCharactersAtWorkAreSpent(): void
    {
        $project = self::project([new Contribution('aria', 1), new Contribution('bram', 1, false), new Contribution('cleo')], 2);

        self::assertSame(['aria' => 2, 'bram' => 1, 'cleo' => 0], $this->days($project->advancedWith(['aria' => 1, 'bram' => 5, 'cleo' => 0, 'dora' => 5])));
        self::assertSame(['aria' => 2, 'bram' => 1, 'cleo' => 0], $this->days($project->advancedBy(1)));

        $this->expectException(InvalidDowntime::class);
        $this->expectExceptionMessageIsOrContains('An entry advances by 1 day or more.');
        $project->advancedWith(['bram' => 5, 'aria' => 0, 'cleo' => -1]);
    }

    public function testAnAdvanceSpendsExactlyTheDaysTheCharactersHave(): void
    {
        for ($days = 1; $days <= 12; ++$days) {
            $this->setUp();
            $this->downtime = $this->service($this->store, 7);
            $this->choose('lair');
            $this->downtime->join('lair', 'bram', self::BRAM);
            $this->choose('tower', 'bram');
            $this->downtime->join('tower', 'aria', self::ARIA);

            $this->downtime->advance(self::CAMPAIGN, $days, self::GM);

            foreach (['aria', 'bram'] as $character) {
                $spent = $this->downtime->entry('lair')->spentBy($character) + $this->downtime->entry('tower')->spentBy($character);
                self::assertSame(min($days, 7), $spent, \sprintf('%s, %d days', $character, $days));
            }
        }
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('badProjects')]
    public function testAProjectIsChecked(Closure $build, string $message): void
    {
        $this->expectException(InvalidDowntime::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function badProjects(): iterable
    {
        yield 'another first' => [static fn (): Entry => self::project([new Contribution('bram'), new Contribution('aria')]), 'The first character of a project is the one it was chosen for, still at work: lair has another.'];
        yield 'first gone' => [static fn (): Entry => self::project([new Contribution('aria', 0, false)]), 'still at work: lair has another.'];
        yield 'twice' => [static fn (): Entry => self::project([new Contribution('aria'), new Contribution('bram'), new Contribution('bram')]), 'The character bram comes twice in the project lair.'];
        yield 'days lost' => [static fn (): Entry => self::project([new Contribution('aria', 1), new Contribution('bram', 1)], 3), 'The days spent on the project lair are those of its characters.'];
        yield 'negative days' => [static fn (): Contribution => new Contribution('aria', -1), 'A character spends 0 to 365 days on a project.'];
        yield 'too many days' => [static fn (): Contribution => new Contribution('aria', 366), 'A character spends 0 to 365 days on a project.'];
        yield 'no identifier' => [static fn (): Contribution => new Contribution('7'), 'The identifier of a character is'];
    }

    public function testACharacterMaySpendEveryDayOfTheLongestProject(): void
    {
        self::assertSame(365, new Contribution('aria', 365)->days);
    }

    /**
     * @return list<array{class-string, string, string, string}>
     */
    private function facts(): array
    {
        return array_map(static fn (DowntimeEvent $event): array => [$event::class, $event->entry, $event->campaign, $event->character], $this->observed->take());
    }

    /**
     * @param Closure(): mixed $act
     */
    private function assertRefused(string $message, Closure $act): void
    {
        try {
            $act();
            self::fail('The change was not refused.');
        } catch (DowntimeRefused $downtimeRefused) {
            self::assertSame($message, $downtimeRefused->getMessage());
        }
    }
}
