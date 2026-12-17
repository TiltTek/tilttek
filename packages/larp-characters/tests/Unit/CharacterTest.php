<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Throwable;
use Tilttek\LarpCharacters\Character;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Exception\UnknownField;
use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\Section;
use Tilttek\LarpCharacters\SetAside;
use Tilttek\LarpCharacters\SheetTemplate;
use Tilttek\LarpCharacters\Tests\Unit\Fixture\Passes;

#[CoversClass(Character::class)]
final class CharacterTest extends TestCase
{
    public function testTheValuesAreCheckedAndKeptInTheOrderOfTheTemplate(): void
    {
        $character = Character::of(Passes::template(), 'aldric', 'Aldric')
            ->with('skills', ['Sword', 'Herbalism'])
            ->with('hit-points', 3)
            ->with('faction', 'North')
            ->with('killable', false);

        self::assertSame(['faction' => 'North', 'hit-points' => 3, 'killable' => false, 'skills' => ['Herbalism', 'Sword']], $character->values());
        self::assertSame(3, $character->value('hit-points'));
        self::assertFalse($character->value('killable'));
        self::assertNull($character->value('title'));
        self::assertSame(['faction' => 'North', 'hit-points' => 3, 'killable' => false], $character->without('skills')->values());
        self::assertSame(['Herbalism', 'Sword'], $character->value('skills'));
        self::assertSame(4, $character->with('hit-points', 4)->value('hit-points'));
    }

    public function testTheWithersGiveANewCharacter(): void
    {
        $character = Character::of(Passes::template(), 'aldric', 'Aldric', 'Marie')->with('faction', 'North');
        $renamed = $character->withName('Aldric the Grey')->withPlayer('Sam');

        self::assertSame('Aldric', $character->name);
        self::assertSame('Marie', $character->player);
        self::assertSame('Aldric the Grey', $renamed->name);
        self::assertSame('Sam', $renamed->player);
        self::assertSame('aldric', $renamed->id);
        self::assertSame(['faction' => 'North'], $renamed->values());
        self::assertNull($renamed->withPlayer(null)->player);
        self::assertSame('Aldric the Grey', $renamed->withPlayer(null)->name);
        self::assertSame(['faction' => 'North'], $renamed->withPlayer(null)->values());
        self::assertSame('Sam', $renamed->without('faction')->player);
        self::assertSame('Aldric the Grey', $renamed->with('title', 'Lord')->name);
    }

    public function testACharacterIsCompleteWhenEveryRequiredFieldHasItsValue(): void
    {
        $character = Character::of(Passes::template(), 'aldric', 'Aldric');

        self::assertSame(['faction', 'hit-points'], array_map(static fn (Field $field): string => $field->key, $character->missing()));
        self::assertFalse($character->isComplete());
        self::assertSame(['hit-points'], array_map(static fn (Field $field): string => $field->key, $character->with('faction', 'North')->missing()));
        self::assertTrue($character->with('faction', 'North')->with('hit-points', 1)->isComplete());
    }

    /**
     * @return iterable<string, array{Closure(): mixed, class-string<Throwable>, string}>
     */
    public static function refusals(): iterable
    {
        $character = Character::of(Passes::template(), 'aldric', 'Aldric');

        yield 'identifier' => [static fn (): Character => Character::of(Passes::template(), 'a b', 'A'), InvalidLarpCharacters::class, 'A character identifier is'];
        yield 'name' => [static fn (): Character => Character::of(Passes::template(), 'a', ''), InvalidLarpCharacters::class, 'The name of a character is one line of 1 to 200 characters, not blank.'];
        yield 'new name' => [static fn (): Character => $character->withName(str_repeat('n', 201)), InvalidLarpCharacters::class, 'The name of a character is'];
        yield 'player' => [static fn (): Character => Character::of(Passes::template(), 'a', 'A', ' '), InvalidLarpCharacters::class, 'The name of a player is one line of 1 to 200 characters, not blank.'];
        yield 'new player' => [static fn (): Character => $character->withPlayer("a\nb"), InvalidLarpCharacters::class, 'The name of a player is'];
        yield 'value' => [static fn (): Character => $character->with('faction', 'West'), InvalidLarpCharacters::class, 'Field "faction" holds one of its options.'];
        yield 'unknown with' => [static fn (): Character => $character->with('class', 'Mage'), UnknownField::class, 'The sheet template of "passes" declares no field "class".'];
        yield 'unknown without' => [static fn (): Character => $character->without('class'), UnknownField::class, 'declares no field "class"'];
        yield 'unknown value' => [static fn (): mixed => $character->value('class'), UnknownField::class, 'declares no field "class"'];
        yield 'other game' => [static fn (): mixed => $character->rebasedOn(SheetTemplate::of('other', 1, Section::of('s', 'S', Field::yesNo('y', 'Y')))), InvalidLarpCharacters::class, 'Character "aldric" is of the game "passes", not "other".'];
    }

    /**
     * @param Closure(): mixed        $build
     * @param class-string<Throwable> $class
     */
    #[DataProvider('refusals')]
    public function testWhatTheCharacterRefuses(Closure $build, string $class, string $message): void
    {
        $this->expectException($class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    public function testACharacterMovesToAnotherVersionOfItsTemplate(): void
    {
        $character = Character::of(Passes::template(), 'aldric', 'Aldric', 'Marie')
            ->with('faction', 'Free cities')
            ->with('title', 'Lord')
            ->with('hit-points', 8);
        $newer = SheetTemplate::of(
            'passes',
            2,
            Section::of('identity', 'Identity', Field::choice('faction', 'Faction', ['North', 'South']), Field::number('hit-points', 'Hit points', 1, 10)),
        );

        $rebase = $character->rebasedOn($newer);

        self::assertSame(['hit-points' => 8], $rebase->character->values());
        self::assertSame('Marie', $rebase->character->player);
        self::assertSame('Aldric', $rebase->character->name);
        self::assertSame('aldric', $rebase->character->id);
        self::assertSame($newer, $rebase->character->template);
        self::assertEquals([
            new SetAside('faction', 'Free cities', 'Field "faction" holds one of its options.'),
            new SetAside('title', 'Lord', 'The sheet template of "passes" declares no field "title".'),
        ], $rebase->setAside);
    }
}
