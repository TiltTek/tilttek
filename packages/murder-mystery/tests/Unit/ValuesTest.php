<?php

declare(strict_types=1);

namespace Tilttek\MurderMystery\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\MurderMystery\Accusation;
use Tilttek\MurderMystery\Booklet;
use Tilttek\MurderMystery\Character;
use Tilttek\MurderMystery\Clue;
use Tilttek\MurderMystery\Exception\InvalidMystery;
use Tilttek\MurderMystery\Exception\MysteryConflict;
use Tilttek\MurderMystery\Exception\MysteryNotFound;
use Tilttek\MurderMystery\Exception\PartyNotFound;
use Tilttek\MurderMystery\Internal\Guard;
use Tilttek\MurderMystery\Mystery;
use Tilttek\MurderMystery\Party;
use Tilttek\MurderMystery\PartyStage;
use Tilttek\MurderMystery\Reveal;
use Tilttek\MurderMystery\Tests\Unit\Fixture\Manor;
use Tilttek\PuzzleBuilder\Answer\AnswerKey;
use Tilttek\PuzzleBuilder\Exception\InvalidAnswer;
use Tilttek\PuzzleBuilder\GuessOutcome;
use Tilttek\PuzzleBuilder\Puzzle;

#[CoversClass(Guard::class)]
#[CoversClass(Character::class)]
#[CoversClass(Clue::class)]
#[CoversClass(Accusation::class)]
#[CoversClass(Mystery::class)]
#[CoversClass(Party::class)]
#[CoversClass(Booklet::class)]
#[CoversClass(Reveal::class)]
#[CoversClass(InvalidMystery::class)]
#[CoversClass(MysteryConflict::class)]
#[CoversClass(MysteryNotFound::class)]
#[CoversClass(PartyNotFound::class)]
final class ValuesTest extends TestCase
{
    private const string IDENTIFIER = ' is 1 to 64 lower-case letters, digits, inner "-" or "_", starting with a letter.';

    public function testAnIdentifierHasTheShapeOfAPuzzleBuilderIdentifier(): void
    {
        foreach (['a', 'a1', 'a-b_c', 'a'.str_repeat('b', 63)] as $id) {
            self::assertSame($id, Guard::identifier($id, 'x'));
        }

        foreach (['', 'A', '1a', 'a-', 'a_', 'a|b', 'a@b', 'a'.str_repeat('b', 64), "a\n", 'é'] as $id) {
            $this->fails(static fn (): string => Guard::identifier($id, 'a clue'), InvalidMystery::class, 'The identifier of a clue'.self::IDENTIFIER);
        }
    }

    public function testATextIsBoundedAndHasNoControlCharacter(): void
    {
        self::assertSame(str_repeat('é', 5), Guard::text(str_repeat('é', 5), 10, 'x'));
        self::assertSame("a\tb\r\nc", Guard::text("a\tb\r\nc", 10, 'x', lines: true));

        foreach ([str_repeat('é', 5).'e', '   ', "a\nb", "a\tb", "\x00", "\xff"] as $text) {
            $this->fails(static fn (): string => Guard::text($text, 10, 'A name'), InvalidMystery::class, 'A name is UTF-8 text without control characters, 10 bytes at most, not blank.');
        }

        foreach (["a\x00b", "\n\t", "\xff\n"] as $text) {
            $this->fails(static fn (): string => Guard::text($text, 10, 'A part', lines: true), InvalidMystery::class, 'A part is UTF-8 text without control characters, 10 bytes at most, not blank.');
        }
    }

    public function testARangeAndAListOfIdentifiers(): void
    {
        self::assertSame(1, Guard::range(1, 1, 2, 'x'));
        self::assertSame(2, Guard::range(2, 1, 2, 'x'));
        $this->fails(static fn (): int => Guard::range(0, 1, 2, 'The rounds'), InvalidMystery::class, 'The rounds is between 1 and 2.');
        $this->fails(static fn (): int => Guard::range(3, 1, 2, 'The rounds'), InvalidMystery::class, 'The rounds is between 1 and 2.');

        Guard::unique(['a', 'b'], 'x');
        $this->fails(static fn () => Guard::unique(['a', 'b', 'a'], 'The clues'), InvalidMystery::class, 'The clues name each one once.');
    }

    public function testACharacterHasABookletOfOneToTenParts(): void
    {
        $character = new Character('cook', 'Mrs. Pike', "Rules\nthe kitchen.", ['', "You hid\nthe rope."], optional: true);
        self::assertSame(['cook', 'Mrs. Pike', "Rules\nthe kitchen.", ['', "You hid\nthe rope."], true], [$character->id, $character->name, $character->introduction, $character->booklet, $character->optional]);
        self::assertFalse(new Character('cook', 'n', 'i', ['p'])->optional);
        self::assertCount(10, new Character('cook', str_repeat('n', 200), str_repeat('i', 2_000), array_fill(0, 10, str_repeat('p', 20_000)))->booklet);

        $this->fails(static fn (): Character => new Character('Cook', 'n', 'i', ['p']), InvalidMystery::class, 'The identifier of a character'.self::IDENTIFIER);
        $this->fails(static fn (): Character => new Character('cook', str_repeat('n', 201), 'i', ['p']), InvalidMystery::class, 'The name of a character is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->fails(static fn (): Character => new Character('cook', "n\n", 'i', ['p']), InvalidMystery::class, 'The name of a character is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->fails(static fn (): Character => new Character('cook', 'n', str_repeat('i', 2_001), ['p']), InvalidMystery::class, 'The introduction of a character is UTF-8 text without control characters, 2000 bytes at most, not blank.');
        $this->fails(static fn (): Character => new Character('cook', 'n', "i\x07", ['p']), InvalidMystery::class, 'The introduction of a character is UTF-8 text without control characters, 2000 bytes at most, not blank.');
        $this->fails(static fn (): Character => new Character('cook', 'n', 'i', []), InvalidMystery::class, 'The parts of a booklet is between 1 and 10.');
        $this->fails(static fn (): Character => new Character('cook', 'n', 'i', array_fill(0, 11, 'p')), InvalidMystery::class, 'The parts of a booklet is between 1 and 10.');
        $this->fails(static fn (): Character => new Character('cook', 'n', 'i', ['p', str_repeat('p', 20_001)]), InvalidMystery::class, 'A part of a booklet is UTF-8 text without control characters, 20000 bytes at most, not blank.');
        $this->fails(static fn (): Character => new Character('cook', 'n', 'i', [' ']), InvalidMystery::class, 'A part of a booklet is UTF-8 text without control characters, 20000 bytes at most, not blank.');
    }

    public function testAClueGoesOutInARoundOrByTheHostToOneCharacterOrToAll(): void
    {
        $clue = new Clue('will', "The will.\nSigned.", 10, 'heir');
        self::assertSame(['will', "The will.\nSigned.", 10, 'heir'], [$clue->id, $clue->text, $clue->round, $clue->character]);
        self::assertFalse($clue->isHandedOutByHost());
        self::assertTrue($clue->isFor('heir'));
        self::assertFalse($clue->isFor('cook'));

        $public = new Clue('footprint', str_repeat('t', 2_000));
        self::assertSame([null, null], [$public->round, $public->character]);
        self::assertTrue($public->isHandedOutByHost());
        self::assertTrue($public->isFor('cook'));
        self::assertSame(1, new Clue('c', 't', 1)->round);

        $this->fails(static fn (): Clue => new Clue('Will', 't'), InvalidMystery::class, 'The identifier of a clue'.self::IDENTIFIER);
        $this->fails(static fn (): Clue => new Clue('will', str_repeat('t', 2_001)), InvalidMystery::class, 'The text of a clue is UTF-8 text without control characters, 2000 bytes at most, not blank.');
        $this->fails(static fn (): Clue => new Clue('will', "t\x00"), InvalidMystery::class, 'The text of a clue is UTF-8 text without control characters, 2000 bytes at most, not blank.');
        $this->fails(static fn (): Clue => new Clue('will', 't', 0), InvalidMystery::class, 'The round of a clue is between 1 and 10.');
        $this->fails(static fn (): Clue => new Clue('will', 't', 11), InvalidMystery::class, 'The round of a clue is between 1 and 10.');
        $this->fails(static fn (): Clue => new Clue('will', 't', character: 'Heir'), InvalidMystery::class, 'The identifier of a character'.self::IDENTIFIER);
    }

    public function testAnAccusationIsWrittenAsAGuessAndReadBack(): void
    {
        $full = new Accusation('cook', 'rope', 'revenge');
        self::assertSame('cook|rope|revenge', $full->guess());
        self::assertEquals($full, Accusation::fromGuess('cook|rope|revenge'));

        $culprit = new Accusation('cook');
        self::assertSame([null, null], [$culprit->weapon, $culprit->motive]);
        self::assertSame('cook||', $culprit->guess());
        self::assertEquals($culprit, Accusation::fromGuess('cook||'));
        self::assertSame('cook||greed', new Accusation('cook', motive: 'greed')->guess());

        $this->fails(static fn (): Accusation => new Accusation('Cook'), InvalidMystery::class, 'The identifier of a culprit'.self::IDENTIFIER);
        $this->fails(static fn (): Accusation => new Accusation('cook', 'Rope'), InvalidMystery::class, 'The identifier of a weapon'.self::IDENTIFIER);
        $this->fails(static fn (): Accusation => new Accusation('cook', null, 'Greed'), InvalidMystery::class, 'The identifier of a motive'.self::IDENTIFIER);

        foreach (['cook', 'cook|rope', 'cook|rope|revenge|', ''] as $guess) {
            $this->fails(static fn (): Accusation => Accusation::fromGuess($guess), InvalidAnswer::class, 'An accusation names a culprit, a weapon and a motive, separated by "|".');
        }

        try {
            Accusation::fromGuess('|rope|');
            self::fail('A guess without a culprit is read.');
        } catch (InvalidAnswer $invalidAnswer) {
            self::assertSame('The identifier of a culprit'.self::IDENTIFIER, $invalidAnswer->getMessage());
            self::assertInstanceOf(InvalidMystery::class, $invalidAnswer->getPrevious());
        }
    }

    public function testAnAccusationChecksAGuessAgainstTheSolution(): void
    {
        $solution = new Accusation('cook', 'rope', 'revenge');
        self::assertSame(GuessOutcome::Correct, $solution->check('cook|rope|revenge')->outcome);
        self::assertNull($solution->check('cook|rope|revenge')->message);
        self::assertSame(GuessOutcome::Wrong, $solution->check('butler|rope|revenge')->outcome);

        foreach (['cook|candlestick|revenge', 'cook|rope|greed', 'cook||revenge', 'cook|rope|'] as $guess) {
            $verdict = $solution->check($guess);
            self::assertSame(GuessOutcome::Partial, $verdict->outcome);
            self::assertSame('The culprit is right; the weapon or the motive is not.', $verdict->message);
        }

        $culprit = new Accusation('cook');
        self::assertSame(GuessOutcome::Correct, $culprit->check('cook|rope|greed')->outcome);
        self::assertSame(GuessOutcome::Correct, $culprit->check('cook||')->outcome);
        self::assertSame(GuessOutcome::Correct, new Accusation('cook', motive: 'greed')->check('cook|rope|greed')->outcome);
        self::assertSame(GuessOutcome::Partial, new Accusation('cook', 'rope')->check('cook|knife|')->outcome);
        $this->fails(static fn (): mixed => $solution->check('cook'), InvalidAnswer::class, 'An accusation names a culprit, a weapon and a motive, separated by "|".');
    }

    public function testAMysteryHoldsItsScriptByIdentifier(): void
    {
        $mystery = Manor::mystery();

        self::assertSame(['manor', 'Death at the Manor', 3], [$mystery->id, $mystery->title, $mystery->rounds]);
        self::assertSame(['butler', 'cook', 'heir'], array_keys($mystery->characters));
        self::assertSame('Mrs. Pike', $mystery->character('cook')?->name);
        self::assertNull($mystery->character('gardener'));
        self::assertSame(['will', 'note', 'footprint', 'letter'], array_keys($mystery->clues));
        self::assertSame('butler', $mystery->clue('note')?->character);
        self::assertNull($mystery->clue('knife'));
        self::assertSame(['candlestick', 'rope'], array_keys($mystery->weapons));
        self::assertSame(['greed', 'revenge'], array_keys($mystery->motives));
        self::assertSame('cook', $mystery->solution->culprit);
    }

    public function testAMysteryIsAPuzzleBuilderScenarioWhoseFinaleIsTheAccusation(): void
    {
        $riddle = new Puzzle('safe', 'The safe', new AnswerKey(['1912']));
        $mystery = new Mystery('manor', 'Death at the Manor', 1, [$this->character('a'), $this->character('b')], new Accusation('a'), puzzles: [$riddle]);
        $scenario = $mystery->scenario;

        self::assertSame(['manor', 'accusation'], [$scenario->id, $scenario->finale]);
        self::assertSame(['safe', 'accusation'], array_map(static fn (Puzzle $puzzle): string => $puzzle->id, $scenario->puzzles()));
        $accusation = $scenario->puzzle(Mystery::ACCUSATION);
        self::assertSame('Death at the Manor', $accusation->title);
        self::assertSame($mystery->solution, $accusation->answer);
        self::assertSame([], $accusation->hints);
        self::assertTrue($accusation->unlock->manual);
        self::assertSame($riddle, $scenario->puzzle('safe'));

        $this->fails(fn (): Mystery => new Mystery('manor', 't', 1, [$this->character('a'), $this->character('b')], new Accusation('a'), puzzles: [new Puzzle('accusation', 'A riddle', new AnswerKey(['x']))]), InvalidMystery::class, 'The puzzle "accusation" is given twice.');
    }

    public function testAMysteryIsBounded(): void
    {
        $two = [$this->character('a'), $this->character('b')];
        $fifty = array_map(fn (int $i): Character => $this->character('c'.$i), range(1, 50));
        $solution = new Accusation('a');

        self::assertCount(50, new Mystery('m', str_repeat('t', 200), 10, $fifty, new Accusation('c1'))->characters);
        self::assertCount(200, new Mystery('m', 't', 1, $two, $solution, clues: array_map(static fn (int $i): Clue => new Clue('c'.$i, 't', 1), range(1, 200)))->clues);
        $choices = array_combine(array_map(static fn (int $i): string => 'w'.$i, range(1, 50)), array_fill(0, 50, str_repeat('l', 200)));
        self::assertCount(50, new Mystery('m', 't', 1, $two, $solution, $choices, $choices)->weapons);

        $this->fails(static fn (): Mystery => new Mystery('Manor', 't', 1, $two, $solution), InvalidMystery::class, 'The identifier of a mystery'.self::IDENTIFIER);
        $this->fails(static fn (): Mystery => new Mystery('m', str_repeat('t', 201), 1, $two, $solution), InvalidMystery::class, 'The title of a mystery is UTF-8 text without control characters, 200 bytes at most, not blank.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 0, $two, $solution), InvalidMystery::class, 'The rounds of a mystery is between 1 and 10.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 11, $two, $solution), InvalidMystery::class, 'The rounds of a mystery is between 1 and 10.');
        $this->fails(fn (): Mystery => new Mystery('m', 't', 1, [$this->character('a')], $solution), InvalidMystery::class, 'The characters of a mystery is between 2 and 50.');
        $this->fails(fn (): Mystery => new Mystery('m', 't', 1, [...$fifty, $this->character('a')], $solution), InvalidMystery::class, 'The characters of a mystery is between 2 and 50.');
        $this->fails(fn (): Mystery => new Mystery('m', 't', 1, [...$two, $this->character('a')], $solution), InvalidMystery::class, 'The characters of a mystery name each one once.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 1, [new Character('a', 'n', 'i', ['p', 'q']), new Character('b', 'n', 'i', ['p'])], new Accusation('a')), InvalidMystery::class, 'The parts of the booklet of "a" is between 1 and 1.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 1, $two, $solution, clues: array_map(static fn (int $i): Clue => new Clue('c'.$i, 't'), range(1, 201))), InvalidMystery::class, 'The clues of a mystery is between 0 and 200.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 1, $two, $solution, [...$choices, 'w51' => 'l']), InvalidMystery::class, 'The weapons of a mystery is between 0 and 50.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 1, $two, $solution, motives: [...$choices, 'w51' => 'l']), InvalidMystery::class, 'The motives of a mystery is between 0 and 50.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 1, $two, $solution, ['Rope' => 'l']), InvalidMystery::class, 'The identifier of a weapon'.self::IDENTIFIER);
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 1, $two, $solution, motives: ['greed' => str_repeat('l', 201)]), InvalidMystery::class, 'The label of a motive is UTF-8 text without control characters, 200 bytes at most, not blank.');
    }

    public function testTheCluesAndTheSolutionFitTheScript(): void
    {
        $two = [$this->character('a'), $this->character('b')];
        $solution = new Accusation('a');

        self::assertSame(2, new Mystery('m', 't', 2, $two, $solution, clues: [new Clue('c', 't', 2, 'b')])->clue('c')?->round);
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 2, $two, $solution, clues: [new Clue('c', 't', 3)]), InvalidMystery::class, 'The round of the clue "c" is between 1 and 2.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 2, $two, $solution, clues: [new Clue('c', 't', character: 'z')]), InvalidMystery::class, 'The clue "c" goes to no character of the mystery.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 2, $two, $solution, clues: [new Clue('c', 't'), new Clue('c', 'u')]), InvalidMystery::class, 'The clues of a mystery name each one once.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 2, $two, new Accusation('z')), InvalidMystery::class, 'No character "z" in the mystery.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 2, $two, new Accusation('a', 'rope')), InvalidMystery::class, 'No weapon "rope" in the mystery.');
        $this->fails(static fn (): Mystery => new Mystery('m', 't', 2, $two, new Accusation('a', null, 'greed')), InvalidMystery::class, 'No motive "greed" in the mystery.');
    }

    public function testAMysteryChecksAnAccusationAgainstWhatItHolds(): void
    {
        $mystery = Manor::mystery();
        $accusation = new Accusation('butler', 'candlestick', 'greed');
        self::assertSame($accusation, $mystery->check($accusation));

        $this->fails(static fn (): Accusation => $mystery->check(new Accusation('gardener', 'rope', 'greed')), InvalidMystery::class, 'No character "gardener" in the mystery.');
        $this->fails(static fn (): Accusation => $mystery->check(new Accusation('cook', 'knife', 'greed')), InvalidMystery::class, 'No weapon "knife" in the mystery.');
        $this->fails(static fn (): Accusation => $mystery->check(new Accusation('cook', 'rope', 'envy')), InvalidMystery::class, 'No motive "envy" in the mystery.');
        $this->fails(static fn (): Accusation => $mystery->check(new Accusation('cook', null, 'greed')), InvalidMystery::class, 'The accusation names a weapon.');
        $this->fails(static fn (): Accusation => $mystery->check(new Accusation('cook', 'rope')), InvalidMystery::class, 'The accusation names a motive.');

        $plain = new Mystery('m', 't', 1, [$this->character('a'), $this->character('b')], new Accusation('a'), ['rope' => 'Rope']);
        $guess = new Accusation('b');
        self::assertSame($guess, $plain->check($guess));
        self::assertSame(GuessOutcome::Wrong, $plain->solution->check($guess->guess())->outcome);
        $optional = new Accusation('b', 'rope');
        self::assertSame($optional, $plain->check($optional));
    }

    public function testAPartyKeepsItsCastItsRoundsItsCluesAndItsAccusations(): void
    {
        $party = new Party('evening', 'manor', 'host', ['ana' => 'cook', 'bob' => 'butler'], PartyStage::Accusing, 3, ['footprint'], ['ana' => 'cook|rope|revenge'], 4);

        self::assertSame(['evening', 'manor', 'host', ['ana' => 'cook', 'bob' => 'butler'], PartyStage::Accusing, 3, ['footprint'], ['ana' => 'cook|rope|revenge'], 4], [$party->id, $party->mystery, $party->host, $party->cast, $party->stage, $party->round, $party->handedOut, $party->accusations, $party->revision]);
        self::assertTrue($party->isGuest('ana'));
        self::assertFalse($party->isGuest('host'));
        self::assertTrue($party->isSeenBy('host'));
        self::assertTrue($party->isSeenBy('bob'));
        self::assertFalse($party->isSeenBy('eve'));

        $new = new Party('evening', 'manor', 'host');
        self::assertSame([[], PartyStage::Casting, 0, [], [], 0], [$new->cast, $new->stage, $new->round, $new->handedOut, $new->accusations, $new->revision]);

        self::assertSame(5, $party->saved()->revision);
        self::assertSame(['ana' => 'heir'], $party->withAccusation('ana', new Accusation('cook'))->withCast(['ana' => 'heir'])->cast);
        $moved = $party->at(PartyStage::Revealed, 2);
        self::assertSame([PartyStage::Revealed, 2, $party->cast, 4], [$moved->stage, $moved->round, $moved->cast, $moved->revision]);
        self::assertSame(['footprint', 'letter', 'will'], $party->withHandedOut('letter')->withHandedOut('will')->handedOut);
        self::assertSame(['ana' => 'butler||', 'bob' => 'cook||'], $party->withAccusation('bob', new Accusation('cook'))->withAccusation('ana', new Accusation('butler'))->accusations);
    }

    public function testAPartyRefusesWhatDoesNotFit(): void
    {
        $fifty = array_combine(array_map(static fn (int $i): string => 'g'.$i, range(1, 50)), array_map(static fn (int $i): string => 'c'.$i, range(1, 50)));
        self::assertCount(50, new Party('p', 'm', 'h', $fifty, round: 10, handedOut: array_map(static fn (int $i): string => 'c'.$i, range(1, 200)), revision: \PHP_INT_MAX)->cast);

        $this->fails(static fn (): Party => new Party('P', 'm', 'h'), InvalidMystery::class, 'The identifier of a party'.self::IDENTIFIER);
        $this->fails(static fn (): Party => new Party('p', 'M', 'h'), InvalidMystery::class, 'The identifier of a mystery'.self::IDENTIFIER);
        $this->fails(static fn (): Party => new Party('p', 'm', 'H'), InvalidMystery::class, 'The identifier of a host'.self::IDENTIFIER);
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', [...$fifty, 'g51' => 'c51']), InvalidMystery::class, 'The guests of a party is between 0 and 50.');
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', ['Ana' => 'cook']), InvalidMystery::class, 'The identifier of a guest'.self::IDENTIFIER);
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', ['ana' => 'Cook']), InvalidMystery::class, 'The identifier of a character'.self::IDENTIFIER);
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', ['ana' => 'cook', 'bob' => 'cook']), InvalidMystery::class, 'The roles of a party name each one once.');
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', ['h' => 'cook']), InvalidMystery::class, 'The host of a party plays no role.');
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', round: -1), InvalidMystery::class, 'The round of a party is between 0 and 10.');
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', round: 11), InvalidMystery::class, 'The round of a party is between 0 and 10.');
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', handedOut: array_map(static fn (int $i): string => 'c'.$i, range(1, 201))), InvalidMystery::class, 'The clues handed out is between 0 and 200.');
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', handedOut: ['Note']), InvalidMystery::class, 'The identifier of a clue'.self::IDENTIFIER);
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', handedOut: ['note', 'note']), InvalidMystery::class, 'The clues handed out name each one once.');
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', ['ana' => 'cook'], accusations: ['bob' => 'cook||']), InvalidMystery::class, 'Only a guest with a role accuses, not "bob".');
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', ['ana' => 'cook'], accusations: ['ana' => 'cook']), InvalidAnswer::class, 'An accusation names a culprit, a weapon and a motive, separated by "|".');
        $this->fails(static fn (): Party => new Party('p', 'm', 'h', revision: -1), InvalidMystery::class, 'The revision of a party is between 0 and '.\PHP_INT_MAX.'.');
    }

    public function testABookletShowsThePartsOpenedAndARevealWhoWasRight(): void
    {
        $character = new Character('cook', 'Mrs. Pike', 'Rules the kitchen.', ['One', '', 'Three']);
        $booklet = Booklet::of($character, 2);
        self::assertSame(['cook', 'Mrs. Pike', 'Rules the kitchen.', ['One', '']], [$booklet->character, $booklet->name, $booklet->introduction, $booklet->parts]);
        self::assertSame([], Booklet::of($character, 0)->parts);
        self::assertSame(['One', '', 'Three'], Booklet::of($character, 10)->parts);

        $reveal = new Reveal(new Accusation('cook'), ['bob' => GuessOutcome::Correct, 'ana' => GuessOutcome::Partial, 'eve' => GuessOutcome::Wrong, 'dan' => GuessOutcome::Correct]);
        self::assertSame(['bob', 'dan'], $reveal->rightGuests());
        self::assertSame('cook', $reveal->solution->culprit);
        self::assertSame([], new Reveal(new Accusation('cook'), [])->rightGuests());
    }

    public function testTheExceptionsNameWhatTheyMiss(): void
    {
        self::assertSame('No mystery "manor".', MysteryNotFound::withId('manor')->getMessage());
        self::assertSame('No party "evening".', PartyNotFound::withId('evening')->getMessage());
        self::assertSame('Taken.', MysteryConflict::because('Taken.')->getMessage());
    }

    private function character(string $id): Character
    {
        return new Character($id, 'n', 'i', ['p']);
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
