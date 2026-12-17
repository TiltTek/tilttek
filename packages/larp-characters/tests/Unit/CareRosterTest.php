<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Batch;
use Tilttek\LarpCharacters\CareLine;
use Tilttek\LarpCharacters\CareNote;
use Tilttek\LarpCharacters\CareRoster;
use Tilttek\LarpCharacters\Character;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Exception\NotResponsible;
use Tilttek\LarpCharacters\Responsibility;
use Tilttek\LarpCharacters\Stewards;
use Tilttek\LarpCharacters\Tests\Unit\Fixture\Passes;
use Tilttek\LarpCharacters\Tests\Unit\Fixture\RecordedCareNotes;

#[CoversClass(CareRoster::class)]
#[CoversClass(CareLine::class)]
#[CoversClass(CareNote::class)]
#[CoversClass(Stewards::class)]
#[CoversClass(Responsibility::class)]
#[CoversClass(NotResponsible::class)]
final class CareRosterTest extends TestCase
{
    private function notes(): RecordedCareNotes
    {
        return new RecordedCareNotes();
    }

    /**
     * @return list<Character>
     */
    private function cast(): array
    {
        $template = Passes::template();

        return [
            $template->character('elan', 'Élan', 'Zoé'),
            $template->character('aldric', 'aldric', 'Marie'),
            $template->character('brenna', 'Brenna'),
            $template->character('dara', 'Dara', 'Sam'),
        ];
    }

    private function stewards(): Stewards
    {
        return Stewards::of('passes')->with('chef', Responsibility::Kitchen)->with('medic', Responsibility::Safety, Responsibility::Safety)->with('lead', Responsibility::Kitchen, Responsibility::Safety);
    }

    public function testTheKitchenReadsTheDietsOnlyByCharacterName(): void
    {
        $roster = CareRoster::draw($this->stewards(), 'chef', Responsibility::Kitchen, $this->notes(), $this->cast());

        self::assertSame('chef', $roster->reader);
        self::assertSame(Responsibility::Kitchen, $roster->responsibility);
        self::assertEquals([
            new CareLine('aldric', 'aldric', 'Marie', 'Vegetarian'),
            new CareLine('elan', 'Élan', 'Zoé', 'No nuts.'),
        ], $roster->lines);
    }

    public function testTheSafetyTeamReadsTheSafetyNotesOnly(): void
    {
        $roster = CareRoster::draw($this->stewards(), 'medic', Responsibility::Safety, $this->notes(), $this->cast(), 'fr-CA');

        self::assertEquals([
            new CareLine('aldric', 'aldric', 'Marie', 'Asthma: inhaler in the left pocket.'),
            new CareLine('brenna', 'Brenna', null, 'Epilepsy: no strobe.'),
        ], $roster->lines);
    }

    public function testAMemberWithoutTheResponsibilityReadsNothing(): void
    {
        $notes = $this->notes();

        try {
            CareRoster::draw($this->stewards(), 'chef', Responsibility::Safety, $notes, $this->cast());
            self::fail('The roster was drawn.');
        } catch (NotResponsible $notResponsible) {
            self::assertSame('"chef" does not answer for safety at "passes": the care roster is not drawn.', $notResponsible->getMessage());
        }

        self::assertSame([], $notes->asked);
    }

    public function testAStrangerReadsNothing(): void
    {
        $this->expectException(NotResponsible::class);

        CareRoster::draw($this->stewards(), 'aldric', Responsibility::Kitchen, $this->notes(), $this->cast());
    }

    public function testACharacterOfAnotherGameIsRefused(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A care roster of "mountains" lists the characters of that game only.');

        CareRoster::draw(Stewards::of('mountains')->with('chef', Responsibility::Kitchen), 'chef', Responsibility::Kitchen, $this->notes(), $this->cast());
    }

    public function testACharacterTwiceIsRefused(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('The care roster holds the character "elan" twice.');

        CareRoster::draw($this->stewards(), 'chef', Responsibility::Kitchen, $this->notes(), [...$this->cast(), $this->cast()[0]]);
    }

    public function testTooManyCharactersAreRefused(): void
    {
        $template = Passes::template();
        $cast = array_map(static fn (int $index): Character => $template->character('c'.$index, 'C'), range(1, Batch::MAX_CHARACTERS));
        $notes = $this->notes();

        self::assertSame([], CareRoster::draw($this->stewards(), 'chef', Responsibility::Kitchen, $notes, $cast)->lines);
        self::assertCount(Batch::MAX_CHARACTERS, $notes->asked);

        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A care roster lists 5000 characters at most.');

        CareRoster::draw($this->stewards(), 'chef', Responsibility::Kitchen, $notes, [...$cast, $template->character('extra', 'E')]);
    }

    public function testTheStewardsAreKeptByIdentifier(): void
    {
        $stewards = $this->stewards();

        self::assertSame('passes', $stewards->game);
        self::assertSame(['chef' => [Responsibility::Kitchen], 'medic' => [Responsibility::Safety], 'lead' => [Responsibility::Kitchen, Responsibility::Safety]], $stewards->all());
        self::assertTrue($stewards->holds('lead', Responsibility::Safety));
        self::assertFalse($stewards->holds('chef', Responsibility::Safety));
        self::assertFalse($stewards->holds('nobody', Responsibility::Kitchen));
        self::assertSame(['lead' => [Responsibility::Kitchen, Responsibility::Safety]], Stewards::of('passes')->with('lead', Responsibility::Kitchen, Responsibility::Kitchen, Responsibility::Safety)->all());
        self::assertSame(['chef' => [Responsibility::Safety]], Stewards::of('passes')->with('chef', Responsibility::Kitchen)->with('chef', Responsibility::Safety)->all());
        self::assertSame(['medic' => [Responsibility::Safety], 'lead' => [Responsibility::Kitchen, Responsibility::Safety]], $stewards->without('chef')->all());
        self::assertSame($stewards->all(), $stewards->without('nobody')->all());
    }

    public function testTheStewardsAreBounded(): void
    {
        $stewards = Stewards::of('passes');

        foreach (range(1, Stewards::MAX_STEWARDS) as $index) {
            $stewards = $stewards->with('s'.$index, Responsibility::Kitchen);
        }

        self::assertCount(Stewards::MAX_STEWARDS, $stewards->with('s1', Responsibility::Safety)->all());

        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A game has 100 stewards at most.');

        $stewards->with('extra', Responsibility::Kitchen);
    }

    public function testAStewardIsAnIdentifier(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A steward identifier');

        Stewards::of('passes')->with('le chef', Responsibility::Kitchen);
    }

    public function testAGameIsAnIdentifier(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A game identifier');

        Stewards::of('');
    }

    public function testACareNoteIsBounded(): void
    {
        $note = new CareNote(str_repeat('é', CareNote::MAX_TEXT), 'S');

        self::assertSame(str_repeat('é', CareNote::MAX_TEXT), $note->for(Responsibility::Kitchen));
        self::assertSame('S', $note->for(Responsibility::Safety));
        self::assertNull(new CareNote()->for(Responsibility::Kitchen));
        self::assertNull(new CareNote()->for(Responsibility::Safety));
    }

    public function testABlankDietIsRefused(): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains('A care note is 1 to 2000 characters, not blank.');

        new CareNote(' ');
    }

    public function testALongSafetyNoteIsRefused(): void
    {
        $this->expectException(InvalidLarpCharacters::class);

        new CareNote(null, str_repeat('a', CareNote::MAX_TEXT + 1));
    }
}
