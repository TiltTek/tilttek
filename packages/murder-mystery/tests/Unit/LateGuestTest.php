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
use Tilttek\MurderMystery\Exception\NotAllowed;
use Tilttek\MurderMystery\Exception\PartyNotFound;
use Tilttek\MurderMystery\MurderMystery;
use Tilttek\MurderMystery\Party;
use Tilttek\MurderMystery\PartyStage;
use Tilttek\MurderMystery\Store\InMemoryMysteryStore;
use Tilttek\MurderMystery\Tests\Unit\Fixture\Manor;

#[CoversClass(MurderMystery::class)]
#[CoversClass(Party::class)]
final class LateGuestTest extends TestCase
{
    private const string OUTSIDE = 'A latecomer or a replacement joins between the first round and the reveal.';

    private MurderMystery $mysteries;

    #[Override]
    protected function setUp(): void
    {
        $this->mysteries = new MurderMystery(new InMemoryMysteryStore());
        $this->mysteries->addMystery(Manor::mystery());
        $this->mysteries->plan(new Party('evening', 'manor', 'host', ['ana' => 'cook', 'bob' => 'butler']));
    }

    public function testALatecomerTakesAnOptionalCharacterNobodyPlays(): void
    {
        $this->mysteries->start('evening', 'host');
        $this->mysteries->handOut('evening', 'letter', 'host');

        $party = $this->mysteries->castLate('evening', 'dan', 'heir', 'host');

        self::assertSame(['ana' => 'cook', 'bob' => 'butler', 'dan' => 'heir'], $party->cast);
        self::assertSame([PartyStage::Playing, 1, 4], [$party->stage, $party->round, $party->revision]);
        self::assertSame(['You arrived late.'], $this->mysteries->booklet('evening', 'dan', 'dan')->parts);
        self::assertSame(['will', 'letter'], $this->clues('dan'));
    }

    public function testALatecomerMayStillComeDuringTheAccusations(): void
    {
        $this->accusing();
        $this->mysteries->castLate('evening', 'dan', 'heir', 'host');

        self::assertSame('cook|rope|greed', $this->mysteries->accuse('evening', new Accusation('cook', 'rope', 'greed'), 'dan')->guess());
    }

    public function testALatecomerTakesNoOtherCharacterAndNoSecondRole(): void
    {
        $this->fails(fn (): Party => $this->mysteries->castLate('evening', 'dan', 'heir', 'host'), MysteryConflict::class, self::OUTSIDE);
        $this->mysteries->start('evening', 'host');

        $this->fails(fn (): Party => $this->mysteries->castLate('evening', 'dan', 'heir', 'ana'), NotAllowed::class, 'Only the host runs the party.');
        $this->fails(fn (): Party => $this->mysteries->castLate('evening', 'dan', 'heir', 'dan'), PartyNotFound::class, 'No party "evening".');
        $this->fails(fn (): Party => $this->mysteries->castLate('evening', 'dan', 'gardener', 'host'), InvalidMystery::class, 'No character "gardener" in the mystery.');
        $this->fails(fn (): Party => $this->mysteries->castLate('evening', 'dan', 'cook', 'host'), MysteryConflict::class, 'The character "cook" is not optional: only a replacement takes it once the evening has started.');
        $this->fails(fn (): Party => $this->mysteries->castLate('evening', 'ana', 'heir', 'host'), MysteryConflict::class, '"ana" already plays a role.');
        $this->fails(fn (): Party => $this->mysteries->castLate('evening', 'host', 'heir', 'host'), InvalidMystery::class, 'The host of a party plays no role.');

        $this->mysteries->castLate('evening', 'dan', 'heir', 'host');
        $this->fails(fn (): Party => $this->mysteries->castLate('evening', 'eve', 'heir', 'host'), MysteryConflict::class, '"dan" already plays the character "heir".');
        $this->fails(fn (): Party => $this->mysteries->castLate('evening', 'dan', 'heir', 'host'), MysteryConflict::class, '"dan" already plays the character "heir".');
    }

    public function testANewcomerTakesOverTheRoleOfAGuestWhoLeftAndNothingElse(): void
    {
        $this->mysteries->start('evening', 'host');
        $this->mysteries->nextRound('evening', 'host');

        $party = $this->mysteries->replace('evening', 'ana', 'dan', 'host');

        self::assertSame(['dan' => 'cook', 'bob' => 'butler'], $party->cast);
        self::assertSame([PartyStage::Playing, 2, 4], [$party->stage, $party->round, $party->revision]);
        self::assertSame(['You were in the kitchen.', 'You hid the rope.'], $this->mysteries->booklet('evening', 'dan', 'dan')->parts);
        self::assertSame(['will'], $this->clues('dan'));
        self::assertSame(['will', 'note'], $this->clues('bob'));
        $this->fails(fn (): Booklet => $this->mysteries->booklet('evening', 'bob', 'dan'), NotAllowed::class, 'A guest reads their own booklet only.');
        $this->fails(fn (): Booklet => $this->mysteries->booklet('evening', 'ana', 'ana'), PartyNotFound::class, 'No party "evening".');
        $this->fails(fn (): PartyStage => $this->mysteries->stage('evening', 'ana'), PartyNotFound::class, 'No party "evening".');
    }

    public function testTheAccusationOfTheGuestWhoLeftGoesWithThem(): void
    {
        $this->accusing();
        $this->mysteries->accuse('evening', new Accusation('cook', 'rope', 'revenge'), 'ana');
        $this->mysteries->accuse('evening', new Accusation('butler', 'rope', 'greed'), 'bob');

        self::assertSame(['bob' => 'butler|rope|greed'], $this->mysteries->replace('evening', 'ana', 'dan', 'host')->accusations);
        self::assertSame(['bob'], array_keys($this->mysteries->reveal('evening', 'host')->outcomes));
    }

    public function testAReplacementIsRefusedWhereItWouldMixRoles(): void
    {
        $this->fails(fn (): Party => $this->mysteries->replace('evening', 'ana', 'dan', 'host'), MysteryConflict::class, self::OUTSIDE);
        $this->accusing();

        $this->fails(fn (): Party => $this->mysteries->replace('evening', 'ana', 'dan', 'bob'), NotAllowed::class, 'Only the host runs the party.');
        $this->fails(fn (): Party => $this->mysteries->replace('evening', 'eve', 'dan', 'host'), MysteryConflict::class, '"eve" plays no role to take over.');
        $this->fails(fn (): Party => $this->mysteries->replace('evening', 'ana', 'bob', 'host'), MysteryConflict::class, '"bob" already plays a role.');
        $this->fails(fn (): Party => $this->mysteries->replace('evening', 'ana', 'ana', 'host'), MysteryConflict::class, '"ana" already plays a role.');
        $this->fails(fn (): Party => $this->mysteries->replace('evening', 'ana', 'host', 'host'), InvalidMystery::class, 'The host of a party plays no role.');

        $this->mysteries->reveal('evening', 'host');
        $this->fails(fn (): Party => $this->mysteries->replace('evening', 'ana', 'dan', 'host'), MysteryConflict::class, self::OUTSIDE);
        $this->fails(fn (): Party => $this->mysteries->castLate('evening', 'dan', 'heir', 'host'), MysteryConflict::class, self::OUTSIDE);
    }

    private function accusing(): void
    {
        $this->mysteries->start('evening', 'host');

        for ($round = 1; $round <= 3; ++$round) {
            $this->mysteries->nextRound('evening', 'host');
        }
    }

    /**
     * @return list<string>
     */
    private function clues(string $viewer): array
    {
        return array_map(static fn (Clue $clue): string => $clue->id, $this->mysteries->clues('evening', $viewer));
    }

    /**
     * @param Closure(): mixed        $call
     * @param class-string<Throwable> $exception
     */
    private function fails(Closure $call, string $exception, string $message): void
    {
        try {
            $call();
        } catch (Throwable $throwable) {
            self::assertSame([$exception, $message], [$throwable::class, $throwable->getMessage()]);

            return;
        }

        self::fail('Expected: '.$message);
    }
}
