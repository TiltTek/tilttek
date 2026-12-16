<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Tests\Unit;

use Closure;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\MurderMystery\Accusation;
use Tilttek\MurderMystery\Booklet;
use Tilttek\MurderMystery\Clue;
use Tilttek\MurderMystery\Exception\InvalidMystery;
use Tilttek\MurderMystery\Exception\MysteryConflict;
use Tilttek\MurderMystery\Exception\MysteryNotFound;
use Tilttek\MurderMystery\Exception\NotAllowed;
use Tilttek\MurderMystery\Exception\PartyNotFound;
use Tilttek\MurderMystery\MurderMystery;
use Tilttek\MurderMystery\Mystery;
use Tilttek\MurderMystery\Party;
use Tilttek\MurderMystery\PartyStage;
use Tilttek\MurderMystery\Reveal;
use Tilttek\MurderMystery\Store\InMemoryMysteryStore;
use Tilttek\MurderMystery\Tests\Unit\Fixture\Manor;
use Tilttek\PuzzleBuilder\GuessOutcome;

#[CoversClass(MurderMystery::class)]
#[CoversClass(InMemoryMysteryStore::class)]
#[CoversClass(NotAllowed::class)]
final class MurderMysteryTest extends TestCase
{
    private InMemoryMysteryStore $store;

    private MurderMystery $mysteries;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryMysteryStore();
        $this->mysteries = new MurderMystery($this->store);
        $this->mysteries->addMystery(Manor::mystery());
    }

    public function testAMysteryIsAddedOnceAndReadWhole(): void
    {
        $other = Manor::mystery('chateau');
        self::assertSame($other, $this->mysteries->addMystery($other));
        self::assertSame($other, $this->mysteries->mystery('chateau'));
        self::assertSame($other, $this->store->mystery('chateau'));

        $this->fails(fn (): Mystery => $this->mysteries->addMystery(Manor::mystery()), MysteryConflict::class, 'A mystery "manor" already exists.');
        $this->fails(fn (): Mystery => $this->mysteries->mystery('abbey'), MysteryNotFound::class, 'No mystery "abbey".');
    }

    public function testAPartyIsPlannedNewOnAMystery(): void
    {
        $party = $this->mysteries->plan(new Party('evening', 'manor', 'host', ['ana' => 'cook']));
        self::assertSame(1, $party->revision);
        self::assertSame($party, $this->store->party('evening'));
        self::assertSame($party, $this->mysteries->party('evening', 'host'));

        $this->fails(fn (): Party => $this->mysteries->plan(new Party('evening', 'manor', 'host')), MysteryConflict::class, 'A party "evening" already exists.');
        $this->fails(fn (): Party => $this->mysteries->plan(new Party('other', 'abbey', 'host')), MysteryNotFound::class, 'No mystery "abbey".');
        $this->fails(fn (): Party => $this->mysteries->plan(new Party('other', 'manor', 'host', ['ana' => 'gardener'])), InvalidMystery::class, 'No character "gardener" in the mystery.');

        $notNew = 'A party is planned new: never saved, at its casting, nothing handed out nor accused.';
        $this->fails(fn (): Party => $this->mysteries->plan(new Party('other', 'manor', 'host', revision: 1)), InvalidMystery::class, $notNew);
        $this->fails(fn (): Party => $this->mysteries->plan(new Party('other', 'manor', 'host', stage: PartyStage::Playing)), InvalidMystery::class, $notNew);
        $this->fails(fn (): Party => $this->mysteries->plan(new Party('other', 'manor', 'host', round: 1)), InvalidMystery::class, $notNew);
        $this->fails(fn (): Party => $this->mysteries->plan(new Party('other', 'manor', 'host', handedOut: ['footprint'])), InvalidMystery::class, $notNew);
        $this->fails(fn (): Party => $this->mysteries->plan(new Party('other', 'manor', 'host', ['ana' => 'cook'], accusations: ['ana' => 'cook||'])), InvalidMystery::class, $notNew);
        self::assertNull($this->store->party('other'));
    }

    public function testAPartyShowsOnlyToItsHostAndItsGuests(): void
    {
        $this->plan();

        self::assertSame(PartyStage::Casting, $this->mysteries->stage('evening', 'ana'));
        self::assertSame(PartyStage::Casting, $this->mysteries->stage('evening', 'host'));
        self::assertSame(['ana' => 'cook', 'bob' => 'butler'], $this->mysteries->roles('evening', 'bob'));

        $this->fails(fn (): PartyStage => $this->mysteries->stage('evening', 'eve'), PartyNotFound::class, 'No party "evening".');
        $this->fails(fn (): array => $this->mysteries->roles('nowhere', 'host'), PartyNotFound::class, 'No party "nowhere".');
        $this->fails(fn (): Party => $this->mysteries->party('evening', 'ana'), NotAllowed::class, 'Only the host runs the party.');
        $this->fails(fn (): Party => $this->mysteries->party('evening', 'eve'), PartyNotFound::class, 'No party "evening".');
    }

    public function testTheHostHandsOutTheRolesBeforeTheFirstRound(): void
    {
        $this->plan();

        self::assertSame(['ana' => 'heir', 'bob' => 'butler'], $this->mysteries->cast('evening', 'ana', 'heir', 'host')->cast);
        self::assertSame(['ana' => 'heir', 'bob' => 'butler', 'dan' => 'cook'], $this->mysteries->cast('evening', 'dan', 'cook', 'host')->cast);
        self::assertSame(['ana' => 'heir', 'bob' => 'butler', 'dan' => 'cook'], $this->mysteries->cast('evening', 'dan', 'cook', 'host')->cast);
        self::assertSame(['ana' => 'heir', 'dan' => 'cook'], $this->mysteries->uncast('evening', 'bob', 'host')->cast);
        self::assertSame(['ana' => 'heir', 'dan' => 'cook'], $this->mysteries->uncast('evening', 'eve', 'host')->cast);
        self::assertSame(6, $this->store->party('evening')?->revision);

        $this->fails(fn (): Party => $this->mysteries->cast('evening', 'eve', 'cook', 'host'), MysteryConflict::class, '"dan" already plays the character "cook".');
        $this->fails(fn (): Party => $this->mysteries->cast('evening', 'eve', 'gardener', 'host'), InvalidMystery::class, 'No character "gardener" in the mystery.');
        $this->fails(fn (): Party => $this->mysteries->cast('evening', 'host', 'butler', 'host'), InvalidMystery::class, 'The host of a party plays no role.');
        $this->fails(fn (): Party => $this->mysteries->cast('evening', 'eve', 'butler', 'ana'), NotAllowed::class, 'Only the host runs the party.');
        $this->fails(fn (): Party => $this->mysteries->uncast('evening', 'ana', 'dan'), NotAllowed::class, 'Only the host runs the party.');

        $this->mysteries->cast('evening', 'bob', 'butler', 'host');
        $this->mysteries->start('evening', 'host');
        $this->fails(fn (): Party => $this->mysteries->cast('evening', 'eve', 'heir', 'host'), MysteryConflict::class, 'The roles are handed out before the first round.');
        $this->fails(fn (): Party => $this->mysteries->uncast('evening', 'ana', 'host'), MysteryConflict::class, 'The roles are handed out before the first round.');
    }

    public function testTheGuestsWishesSuggestTheirRoles(): void
    {
        $this->plan(['ana' => 'butler']);

        self::assertSame(
            ['bob' => 'cook', 'dan' => 'heir'],
            $this->mysteries->suggest('evening', ['bob' => ['cook', 'heir'], 'dan' => ['cook', 'butler', 'heir'], 'eve' => ['cook'], 'ana' => ['heir']], 'host'),
        );
        self::assertSame(['dan' => 'cook', 'bob' => 'heir'], $this->mysteries->suggest('evening', ['dan' => ['cook'], 'bob' => ['cook', 'heir']], 'host'));
        self::assertSame(['eve' => 'heir'], $this->mysteries->suggest('evening', ['eve' => ['butler', 'heir']], 'host'));
        self::assertSame(['dan' => 'cook'], $this->mysteries->suggest('evening', ['bob' => ['butler'], 'dan' => ['cook']], 'host'));
        self::assertSame([], $this->mysteries->suggest('evening', ['eve' => []], 'host'));
        self::assertSame([], $this->mysteries->suggest('evening', [], 'host'));
        self::assertSame(['ana' => 'butler'], $this->store->party('evening')?->cast);

        $guests = array_combine(array_map(static fn (int $i): string => 'g'.$i, range(1, 50)), array_fill(0, 50, ['heir']));
        self::assertSame(['g1' => 'heir'], $this->mysteries->suggest('evening', $guests, 'host'));
        self::assertSame(['g1' => 'heir'], $this->mysteries->suggest('evening', ['g1' => array_fill(0, 50, 'heir')], 'host'));

        $this->fails(fn (): array => $this->mysteries->suggest('evening', [...$guests, 'g51' => ['heir']], 'host'), InvalidMystery::class, 'A party has 50 guests at most, each wishing for as many characters at most.');
        $this->fails(fn (): array => $this->mysteries->suggest('evening', ['g1' => array_fill(0, 51, 'heir')], 'host'), InvalidMystery::class, 'A party has 50 guests at most, each wishing for as many characters at most.');
        $this->fails(fn (): array => $this->mysteries->suggest('evening', ['bob' => ['gardener']], 'host'), InvalidMystery::class, 'No character "gardener" in the mystery.');
        $this->fails(fn (): array => $this->mysteries->suggest('evening', ['host' => ['heir']], 'host'), InvalidMystery::class, 'The host of a party plays no role.');
        $this->fails(fn (): array => $this->mysteries->suggest('evening', [], 'ana'), NotAllowed::class, 'Only the host runs the party.');
    }

    public function testTheEveningStartsOnceEveryNeededCharacterIsPlayed(): void
    {
        $this->plan(['ana' => 'cook']);

        $this->fails(fn (): Party => $this->mysteries->start('evening', 'host'), MysteryConflict::class, 'Nobody plays the character "butler" yet.');
        $this->fails(fn (): Party => $this->mysteries->start('evening', 'ana'), NotAllowed::class, 'Only the host runs the party.');
        $this->mysteries->cast('evening', 'bob', 'butler', 'host');

        $started = $this->mysteries->start('evening', 'host');
        self::assertSame([PartyStage::Playing, 1], [$started->stage, $started->round]);
        $this->fails(fn (): Party => $this->mysteries->start('evening', 'host'), MysteryConflict::class, 'The roles are handed out before the first round.');
    }

    public function testTheRoundsOpenOneAfterTheOtherThenTheAccusations(): void
    {
        $this->plan();
        $this->fails(fn (): Party => $this->mysteries->nextRound('evening', 'host'), MysteryConflict::class, 'The rounds move on while they are played.');
        $this->mysteries->start('evening', 'host');

        $this->fails(fn (): Party => $this->mysteries->nextRound('evening', 'ana'), NotAllowed::class, 'Only the host runs the party.');
        self::assertSame([PartyStage::Playing, 2], $this->at($this->mysteries->nextRound('evening', 'host')));
        self::assertSame([PartyStage::Playing, 3], $this->at($this->mysteries->nextRound('evening', 'host')));
        self::assertSame([PartyStage::Accusing, 3], $this->at($this->mysteries->nextRound('evening', 'host')));
        $this->fails(fn (): Party => $this->mysteries->nextRound('evening', 'host'), MysteryConflict::class, 'The rounds move on while they are played.');
    }

    public function testEachGuestReadsTheirOwnBookletAsFarAsTheEveningOpenedIt(): void
    {
        $this->plan();

        self::assertEquals(new Booklet('cook', 'Mrs. Pike', 'Rules the kitchen.', []), $this->mysteries->booklet('evening', 'ana', 'ana'));
        $this->mysteries->start('evening', 'host');
        self::assertSame(['You were in the kitchen.'], $this->mysteries->booklet('evening', 'ana', 'ana')->parts);
        self::assertSame(['You polished the silver.'], $this->mysteries->booklet('evening', 'bob', 'host')->parts);
        $this->mysteries->nextRound('evening', 'host');
        self::assertSame(['You polished the silver.', ''], $this->mysteries->booklet('evening', 'bob', 'bob')->parts);
        $this->mysteries->nextRound('evening', 'host');
        $this->mysteries->nextRound('evening', 'host');
        self::assertSame(['You were in the kitchen.', 'You hid the rope.', 'You did it.'], $this->mysteries->booklet('evening', 'ana', 'ana')->parts);
        $this->mysteries->reveal('evening', 'host');
        self::assertCount(3, $this->mysteries->booklet('evening', 'ana', 'ana')->parts);

        $this->fails(fn (): Booklet => $this->mysteries->booklet('evening', 'ana', 'bob'), NotAllowed::class, 'A guest reads their own booklet only.');
        $this->fails(fn (): Booklet => $this->mysteries->booklet('evening', 'eve', 'host'), PartyNotFound::class, 'No party "evening".');
        $this->fails(fn (): Booklet => $this->mysteries->booklet('evening', 'eve', 'eve'), PartyNotFound::class, 'No party "evening".');
    }

    public function testTheHostPrintsEveryBookletWhole(): void
    {
        $this->plan();

        $booklets = $this->mysteries->booklets('evening', 'host');
        self::assertSame(['butler', 'cook', 'heir'], array_map(static fn (Booklet $booklet): string => $booklet->character, $booklets));
        self::assertSame(['You polished the silver.', '', 'You saw the cook in the garden.'], $booklets[0]->parts);
        self::assertSame(['You arrived late.'], $booklets[2]->parts);
        $this->fails(fn (): array => $this->mysteries->booklets('evening', 'ana'), NotAllowed::class, 'Only the host runs the party.');
    }

    public function testTheCluesComeWithTheirRoundOrFromTheHostToWhomTheyAreFor(): void
    {
        $this->plan(['ana' => 'cook', 'bob' => 'butler', 'dan' => 'heir']);

        self::assertSame([], $this->clues('host'));
        $this->fails(fn (): Party => $this->mysteries->handOut('evening', 'footprint', 'host'), MysteryConflict::class, 'Clues are handed out between the first round and the reveal.');
        $this->mysteries->start('evening', 'host');
        self::assertSame(['will'], $this->clues('ana'));
        self::assertSame(['will'], $this->clues('bob'));

        $this->mysteries->nextRound('evening', 'host');
        self::assertSame(['will'], $this->clues('ana'));
        self::assertSame(['will', 'note'], $this->clues('bob'));
        self::assertSame(['will', 'note'], $this->clues('host'));

        self::assertSame(['letter'], $this->mysteries->handOut('evening', 'letter', 'host')->handedOut);
        self::assertSame(['will', 'letter'], $this->clues('dan'));
        self::assertSame(['will'], $this->clues('ana'));
        self::assertSame(['will', 'note', 'letter'], $this->clues('host'));
        $this->fails(fn (): Party => $this->mysteries->handOut('evening', 'letter', 'host'), MysteryConflict::class, 'The clue "letter" is already handed out.');
        $this->fails(fn (): Party => $this->mysteries->handOut('evening', 'will', 'host'), InvalidMystery::class, 'The mystery leaves no clue "will" to the host.');
        $this->fails(fn (): Party => $this->mysteries->handOut('evening', 'knife', 'host'), InvalidMystery::class, 'The mystery leaves no clue "knife" to the host.');
        $this->fails(fn (): Party => $this->mysteries->handOut('evening', 'footprint', 'ana'), NotAllowed::class, 'Only the host runs the party.');
        $this->fails(fn (): array => $this->mysteries->clues('evening', 'eve'), PartyNotFound::class, 'No party "evening".');

        $this->mysteries->nextRound('evening', 'host');
        $this->mysteries->nextRound('evening', 'host');
        self::assertSame(['letter', 'footprint'], $this->mysteries->handOut('evening', 'footprint', 'host')->handedOut);
        self::assertSame(['will', 'footprint'], $this->clues('ana'));
        $this->mysteries->reveal('evening', 'host');
        $this->fails(fn (): Party => $this->mysteries->handOut('evening', 'footprint', 'host'), MysteryConflict::class, 'Clues are handed out between the first round and the reveal.');
    }

    public function testTheGuestsAccuseThenTheHostReveals(): void
    {
        $this->plan(['ana' => 'cook', 'bob' => 'butler', 'dan' => 'heir']);
        $this->fails(fn (): Accusation => $this->mysteries->accuse('evening', new Accusation('cook', 'rope', 'revenge'), 'bob'), MysteryConflict::class, 'The accusations open once every round is played, and close at the reveal.');
        $this->fails(fn (): Reveal => $this->mysteries->reveal('evening', 'host'), MysteryConflict::class, 'The host reveals the solution once every round is played.');
        $this->mysteries->start('evening', 'host');
        $this->mysteries->nextRound('evening', 'host');
        $this->mysteries->nextRound('evening', 'host');
        $this->fails(fn (): Accusation => $this->mysteries->accuse('evening', new Accusation('cook', 'rope', 'revenge'), 'bob'), MysteryConflict::class, 'The accusations open once every round is played, and close at the reveal.');
        $this->mysteries->nextRound('evening', 'host');

        $this->mysteries->accuse('evening', new Accusation('butler', 'rope', 'revenge'), 'bob');
        $this->mysteries->accuse('evening', new Accusation('cook', 'candlestick', 'revenge'), 'ana');

        $kept = $this->mysteries->accuse('evening', new Accusation('cook', 'rope', 'revenge'), 'bob');
        self::assertEquals(new Accusation('cook', 'rope', 'revenge'), $kept, "A guest reads back their own accusation, never the others'.");
        self::assertSame(['bob' => 'cook|rope|revenge', 'ana' => 'cook|candlestick|revenge'], $this->mysteries->party('evening', 'host')->accusations);

        $this->fails(fn (): Accusation => $this->mysteries->accuse('evening', new Accusation('cook', 'rope', 'revenge'), 'host'), NotAllowed::class, 'Only a guest with a role accuses.');
        $this->fails(fn (): Accusation => $this->mysteries->accuse('evening', new Accusation('cook', 'rope', 'revenge'), 'eve'), PartyNotFound::class, 'No party "evening".');
        $this->fails(fn (): Accusation => $this->mysteries->accuse('evening', new Accusation('cook', 'knife', 'revenge'), 'dan'), InvalidMystery::class, 'No weapon "knife" in the mystery.');
        $this->fails(fn (): Reveal => $this->mysteries->result('evening', 'host'), MysteryConflict::class, 'The solution stays hidden until the host reveals it.');
        $this->fails(fn (): Reveal => $this->mysteries->reveal('evening', 'ana'), NotAllowed::class, 'Only the host runs the party.');

        $reveal = $this->mysteries->reveal('evening', 'host');
        self::assertSame(['bob' => GuessOutcome::Correct, 'ana' => GuessOutcome::Partial], $reveal->outcomes);
        self::assertSame(['bob'], $reveal->rightGuests());
        self::assertSame('cook', $reveal->solution->culprit);
        self::assertEquals($reveal, $this->mysteries->result('evening', 'dan'));
        self::assertSame([PartyStage::Revealed, 3], $this->at($this->mysteries->party('evening', 'host')));
        $this->fails(fn (): Reveal => $this->mysteries->reveal('evening', 'host'), MysteryConflict::class, 'The host reveals the solution once every round is played.');
        $this->fails(fn (): Accusation => $this->mysteries->accuse('evening', new Accusation('cook', 'rope', 'revenge'), 'dan'), MysteryConflict::class, 'The accusations open once every round is played, and close at the reveal.');
        $this->fails(fn (): Reveal => $this->mysteries->result('evening', 'eve'), PartyNotFound::class, 'No party "evening".');
    }

    public function testTheStoreSavesAPartyOnlyOverTheRevisionItRead(): void
    {
        $party = $this->plan();
        $this->mysteries->cast('evening', 'dan', 'heir', 'host');

        $this->fails(fn () => $this->store->saveParty($party->saved()), MysteryConflict::class, 'The party "evening" has changed since it was read: reload it and try again.');
        $this->fails(fn () => $this->store->saveParty(new Party('new', 'manor', 'host', revision: 2)), MysteryConflict::class, 'The party "new" has changed since it was read: reload it and try again.');
        self::assertSame(2, $this->store->party('evening')?->revision);
        self::assertNull($this->store->party('new'));
    }

    /**
     * @param array<string, string> $cast
     */
    private function plan(array $cast = ['ana' => 'cook', 'bob' => 'butler']): Party
    {
        return $this->mysteries->plan(new Party('evening', 'manor', 'host', $cast));
    }

    /**
     * @return list<string>
     */
    private function clues(string $viewer): array
    {
        return array_map(static fn (Clue $clue): string => $clue->id, $this->mysteries->clues('evening', $viewer));
    }

    /**
     * @return array{PartyStage, int}
     */
    private function at(Party $party): array
    {
        return [$party->stage, $party->round];
    }

    /**
     * @param Closure(): mixed        $act
     * @param class-string<Throwable> $class
     */
    private function fails(Closure $act, string $class, string $message): void
    {
        try {
            $act();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable);
            self::assertSame($message, $throwable->getMessage());

            return;
        }

        self::fail('Expected: '.$message);
    }
}
