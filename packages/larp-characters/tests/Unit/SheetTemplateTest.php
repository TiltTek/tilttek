<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters\Tests\Unit;

use Closure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Exception\UnknownField;
use Tilttek\LarpCharacters\Field;
use Tilttek\LarpCharacters\Rebase;
use Tilttek\LarpCharacters\Section;
use Tilttek\LarpCharacters\SetAside;
use Tilttek\LarpCharacters\SheetTemplate;
use Tilttek\LarpCharacters\Tests\Unit\Fixture\Passes;

#[CoversClass(SheetTemplate::class)]
#[CoversClass(Section::class)]
#[CoversClass(Rebase::class)]
#[CoversClass(SetAside::class)]
#[CoversClass(UnknownField::class)]
final class SheetTemplateTest extends TestCase
{
    public function testATemplateKeepsItsSectionsAndFieldsInOrder(): void
    {
        $template = Passes::template(3);

        self::assertSame('passes', $template->game);
        self::assertSame(3, $template->version);
        self::assertSame(['identity', 'story', 'team'], array_map(static fn (Section $section): string => $section->key, $template->sections));
        self::assertSame('Identity', $template->sections[0]->title);
        self::assertSame(['faction', 'title', 'hit-points', 'killable', 'background', 'skills', 'contacts', 'secret'], array_map(static fn (Field $field): string => $field->key, $template->fields()));
        self::assertSame('Hit points', $template->field('hit-points')->label);
        self::assertTrue($template->has('secret'));
        self::assertFalse($template->has('nope'));
    }

    public function testAnUnknownFieldIsNamed(): void
    {
        $this->expectException(UnknownField::class);
        $this->expectExceptionMessageIsOrContains('The sheet template of "passes" declares no field "nope".');

        Passes::template()->field('nope');
    }

    public function testTheSameTemplateIsTheSameGameAtTheSameVersion(): void
    {
        $template = Passes::template(2);
        $other = SheetTemplate::of('other', 2, Section::of('s', 'S', Field::yesNo('y', 'Y')));

        self::assertTrue($template->isSameAs(Passes::template(2)));
        self::assertFalse($template->isSameAs(Passes::template(3)));
        self::assertFalse($template->isSameAs($other));
    }

    /**
     * @return iterable<string, array{Closure(): mixed, string}>
     */
    public static function refusedTemplates(): iterable
    {
        $section = Section::of('s', 'S', Field::yesNo('y', 'Y'));

        yield 'game' => [static fn (): SheetTemplate => SheetTemplate::of('', 1, $section), 'A game identifier is'];
        yield 'version 0' => [static fn (): SheetTemplate => SheetTemplate::of('g', 0, $section), 'The version of a sheet template is 1 to 1000000.'];
        yield 'version above' => [static fn (): SheetTemplate => SheetTemplate::of('g', 1_000_001, $section), 'The version of a sheet template is 1 to 1000000.'];
        yield 'no section' => [static fn (): SheetTemplate => SheetTemplate::of('g', 1), 'A sheet template holds 1 to 50 sections.'];
        yield '51 sections' => [static fn (): SheetTemplate => SheetTemplate::of('g', 1, ...array_map(static fn (int $i): Section => Section::of('s'.$i, 'S', Field::yesNo('y'.$i, 'Y')), range(1, 51))), 'A sheet template holds 1 to 50 sections.'];
        yield 'section twice' => [static fn (): SheetTemplate => SheetTemplate::of('g', 1, $section, Section::of('s', 'T', Field::yesNo('z', 'Z'))), 'The sheet template of "g" has the section "s" twice.'];
        yield 'field twice' => [static fn (): SheetTemplate => SheetTemplate::of('g', 1, $section, Section::of('t', 'T', Field::text('y', 'Y'))), 'The sheet template of "g" has the field "y" twice.'];
        yield '301 fields' => [static fn (): SheetTemplate => SheetTemplate::of('g', 1, Section::of('s', 'S', ...array_map(static fn (int $i): Field => Field::yesNo('y'.$i, 'Y'), range(1, 301)))), 'A sheet template holds 300 fields at most.'];
        yield 'section key' => [static fn (): Section => Section::of('_', 'S', Field::yesNo('y', 'Y')), 'A section key is'];
        yield 'section title' => [static fn (): Section => Section::of('s', '', Field::yesNo('y', 'Y')), 'The title of section "s" is one line of 1 to 200 characters, not blank.'];
        yield 'empty section' => [static fn (): Section => Section::of('s', 'S'), 'Section "s" holds at least one field.'];
    }

    /**
     * @param Closure(): mixed $build
     */
    #[DataProvider('refusedTemplates')]
    public function testATemplateOutOfItsShapeIsRefused(Closure $build, string $message): void
    {
        $this->expectException(InvalidLarpCharacters::class);
        $this->expectExceptionMessageIsOrContains($message);

        $build();
    }

    public function testTheLastAllowedShapes(): void
    {
        self::assertSame(1_000_000, SheetTemplate::of('g', 1_000_000, Section::of('s', 'S', Field::yesNo('y', 'Y')))->version);
        self::assertCount(50, SheetTemplate::of('g', 1, ...array_map(static fn (int $i): Section => Section::of('s'.$i, 'S', Field::yesNo('y'.$i, 'Y')), range(1, 50)))->sections);
        self::assertCount(300, SheetTemplate::of('g', 1, Section::of('s', 'S', ...array_map(static fn (int $i): Field => Field::yesNo('y'.$i, 'Y'), range(1, 300))))->fields());
        self::assertSame(['s1', 's2'], array_map(static fn (Section $section): string => $section->key, SheetTemplate::of('g', 1, ...['a' => Section::of('s1', 'S', Field::yesNo('a', 'A')), 'b' => Section::of('s2', 'S', Field::yesNo('b', 'B'))])->sections));
        self::assertSame(['a', 'b'], array_map(static fn (Field $field): string => $field->key, Section::of('s', 'S', ...['x' => Field::yesNo('a', 'A'), 'y' => Field::yesNo('b', 'B')])->fields));
    }

    public function testACharacterOfTheGameStartsWithoutValues(): void
    {
        $character = Passes::template()->character('aldric', 'Aldric', 'Marie');

        self::assertSame('aldric', $character->id);
        self::assertSame('Aldric', $character->name);
        self::assertSame('Marie', $character->player);
        self::assertSame([], $character->values());
        self::assertNull(Passes::template()->character('b', 'B')->player);
    }

    public function testARebaseKeepsWhatTheTemplateHoldsAndSetsTheRestAside(): void
    {
        $rebase = Passes::template(2)->rebase('aldric', 'Aldric', null, [
            'faction' => 'North',
            'class' => 'Mage',
            'hit-points' => 12,
            'title' => 'Lord',
            7 => 'seven',
        ]);

        self::assertSame(['faction' => 'North', 'title' => 'Lord'], $rebase->character->values());
        self::assertSame(2, $rebase->character->template->version);
        self::assertFalse($rebase->isLossless());
        self::assertEquals([
            new SetAside('class', 'Mage', 'The sheet template of "passes" declares no field "class".'),
            new SetAside('hit-points', 12, 'Field "hit-points" holds a whole number from 1 to 10.'),
            new SetAside('7', 'seven', 'The sheet template of "passes" declares no field "7".'),
        ], $rebase->setAside);

        $lossless = Passes::template()->rebase('b', 'B', 'Marie', ['faction' => 'South']);
        self::assertTrue($lossless->isLossless());
        self::assertSame('Marie', $lossless->character->player);
        self::assertSame('B', $lossless->character->name);
        self::assertSame('b', $lossless->character->id);
    }
}
