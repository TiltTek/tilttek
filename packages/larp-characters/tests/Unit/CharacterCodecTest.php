<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\CharacterCodec;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\Section;
use Tilttek\LarpCharacters\SetAside;
use Tilttek\LarpCharacters\SheetTemplate;
use Tilttek\LarpCharacters\Stored;
use Tilttek\LarpCharacters\Tests\Unit\Fixture\Passes;

#[CoversClass(CharacterCodec::class)]
#[CoversClass(Stored::class)]
final class CharacterCodecTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function stored(): array
    {
        return [
            'version' => 1,
            'game' => 'passes',
            'template' => 1,
            'id' => 'aldric',
            'name' => 'Aldric',
            'player' => 'Marie',
            'values' => ['faction' => 'North', 'hit-points' => 3, 'killable' => true, 'skills' => ['Herbalism', 'Sword'], 'contacts' => ['Brienne']],
        ];
    }

    public function testACharacterIsWrittenAndReadBack(): void
    {
        $codec = new CharacterCodec();
        $character = $codec->fromArray(self::stored(), Passes::template());

        self::assertSame('aldric', $character->id);
        self::assertSame('Aldric', $character->name);
        self::assertSame('Marie', $character->player);
        self::assertSame(self::stored(), $codec->toArray($character));

        $uncast = [...self::stored(), 'player' => null, 'values' => []];
        self::assertSame($uncast, $codec->toArray($codec->fromArray($uncast, Passes::template())));
    }

    public function testAFieldWhoseKeyIsADigitReadsBack(): void
    {
        $template = SheetTemplate::of('g', 1, Section::of('s', 'S', Field::number('7', 'Seven')));
        $codec = new CharacterCodec();
        $data = json_decode((string) json_encode($codec->toArray($template->character('a', 'A')->with('7', 7))), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);

        self::assertSame(7, $codec->fromArray($data, $template)->value('7'));
        self::assertSame(7, $codec->rebase($data, $template)->character->value('7'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refusedForms(): iterable
    {
        $data = self::stored();
        $missing = $data;
        unset($missing['values']);

        yield 'missing key' => [$missing, 'character: the keys are version, game, template, id, name, player, values; missing values.'];
        yield 'unknown key' => [[...$data, 'extra' => 1], 'character: the keys are version, game, template, id, name, player, values; unknown extra.'];
        yield 'version' => [[...$data, 'version' => 0], 'version: the stored form is version 1.'];
        yield 'game' => [[...$data, 'game' => 'other'], 'game: the character is read with the template of "passes".'];
        yield 'values not a map' => [[...$data, 'values' => 'x'], 'values: a map.'];
        yield 'template' => [[...$data, 'template' => 2], 'template: the character was written against another version than 1: rebase it.'];
        yield 'template as text' => [[...$data, 'template' => '1'], 'template: the character was written against another version than 1: rebase it.'];
        yield 'id' => [[...$data, 'id' => 1], 'id: a text.'];
        yield 'name' => [[...$data, 'name' => null], 'name: a text.'];
        yield 'player' => [[...$data, 'player' => 1], 'player: a text.'];
        yield 'id refused' => [[...$data, 'id' => ''], 'character: A character identifier is'];
        yield 'unknown value' => [[...$data, 'values' => ['class' => 'Mage']], 'values.class: the sheet template of "passes" declares no such field.'];
        yield 'value refused' => [[...$data, 'values' => ['hit-points' => 11]], 'values.hit-points: Field "hit-points" holds a whole number from 1 to 10.'];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('refusedForms')]
    public function testAFormOutOfItsShapeIsRefusedWithItsPlace(array $data, string $message): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains($message);

        new CharacterCodec()->fromArray($data, Passes::template());
    }

    public function testAnOlderFormIsRebased(): void
    {
        $newer = SheetTemplate::of('passes', 2, Section::of('identity', 'Identity', Field::choice('faction', 'Faction', ['North']), Field::number('hit-points', 'Hit points', 1, 2)));
        $rebase = new CharacterCodec()->rebase(self::stored(), $newer);

        self::assertSame(['faction' => 'North'], $rebase->character->values());
        self::assertSame('Marie', $rebase->character->player);
        self::assertSame('Aldric', $rebase->character->name);
        self::assertSame('aldric', $rebase->character->id);
        self::assertSame($newer, $rebase->character->template);
        self::assertEquals([
            new SetAside('hit-points', 3, 'Field "hit-points" holds a whole number from 1 to 2.'),
            new SetAside('killable', true, 'The sheet template of "passes" declares no field "killable".'),
            new SetAside('skills', ['Herbalism', 'Sword'], 'The sheet template of "passes" declares no field "skills".'),
            new SetAside('contacts', ['Brienne'], 'The sheet template of "passes" declares no field "contacts".'),
        ], $rebase->setAside);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function refusedRebases(): iterable
    {
        $data = self::stored();

        yield 'keys' => [[...$data, 'extra' => 1], 'character: the keys are'];
        yield 'version' => [[...$data, 'version' => 2], 'version: the stored form is version 1.'];
        yield 'game' => [[...$data, 'game' => 'other'], 'game: the character is read with the template of "passes".'];
        yield 'template' => [[...$data, 'template' => '2'], 'template: a whole number.'];
        yield 'values' => [[...$data, 'values' => null], 'values: a map.'];
        yield 'name' => [[...$data, 'name' => 3], 'name: a text.'];
    }

    /**
     * @param array<string, mixed> $data
     */
    #[DataProvider('refusedRebases')]
    public function testARebaseChecksTheForm(array $data, string $message): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains($message);

        new CharacterCodec()->rebase($data, Passes::template(3));
    }

    public function testAPlaceAlreadyNamedIsNotNamedTwice(): void
    {
        try {
            Stored::wrapped('values.x', static fn (): never => throw InvalidLarpCharacters::at('values.x', 'a text.'));
        } catch (InvalidLarpCharacters $invalidLarpCharacters) {
            self::assertSame('values.x: a text.', $invalidLarpCharacters->getMessage());
        }

        $this->expectExceptionMessageIsOrContains('values.y: Field "y" is wrong.');

        Stored::wrapped('values.y', static fn (): never => throw InvalidLarpCharacters::because('Field "y" is wrong.'));
    }

    public function testWrappedGivesTheValueBuilt(): void
    {
        self::assertSame(3, Stored::wrapped('x', static fn (): int => 3));
    }
}
