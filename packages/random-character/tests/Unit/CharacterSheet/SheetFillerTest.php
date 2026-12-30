<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacter\Tests\Unit\CharacterSheet;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\CharacterSheet\Exception\SheetRefused;
use Tilttek\CharacterSheet\Rules\StaticRuleBook;
use Tilttek\CharacterSheet\SheetRules;
use Tilttek\CharacterSheet\Store\InMemorySheetStore;
use Tilttek\RandomCharacter\CharacterSheet\SheetFiller;
use Tilttek\RandomCharacter\Exception\InvalidEdit;
use Tilttek\RandomCharacter\RandomCharacter;
use Tilttek\RandomCharacter\Tests\Unit\Fixture;

#[CoversClass(SheetFiller::class)]
final class SheetFillerTest extends TestCase
{
    private InMemorySheetStore $store;

    private SheetFiller $filler;

    protected function setUp(): void
    {
        $this->store = new InMemorySheetStore();
        $system = Fixture::systems()->get('test');
        $this->filler = new SheetFiller(new CharacterSheets($this->store, new StaticRuleBook(new SheetRules($system, ['str_mod' => '(str - 10) / 2'], maxLevel: 5))));
    }

    public function testTheCharacterFillsANewSheetOfItsSystem(): void
    {
        $sheet = $this->filler->create($this->character(), 'sheet-1', 'member-1', level: 2, defaults: ['luck' => 0]);

        self::assertSame(['sheet-1', 'member-1', 'test', 'Aerin', 2, 1], [$sheet->id, $sheet->owner, $sheet->system, $sheet->name, $sheet->level, $sheet->version]);
        self::assertSame(['luck' => 0, 'str' => 14, 'dex' => 9], $sheet->attributes);
        self::assertSame($sheet, $this->store->sheet('sheet-1'));
    }

    public function testAValueTheCharacterHasWinsOverItsDefaultAndTheLevelIsOneUnlessGiven(): void
    {
        $sheet = $this->filler->create($this->character(), 'sheet-1', 'member-1', defaults: ['str' => 10, 'luck' => 3]);

        self::assertSame(['str' => 14, 'luck' => 3, 'dex' => 9], $sheet->attributes);
        self::assertSame(1, $sheet->level);
    }

    public function testAnAttributeWhoseKeyIsMadeOfDigitsKeepsIt(): void
    {
        $filler = new SheetFiller(new CharacterSheets($this->store, new StaticRuleBook(new SheetRules(Fixture::digits()->get('digits'), []))));
        $character = new RandomCharacter('heroes', 'digits', 'seed-1', Fixture::values(4, '7'), ['name' => 'Aerin']);
        $sheet = $filler->create($character, 'sheet-1', 'member-1', defaults: Fixture::values(2, '1', '7'));

        self::assertSame('{"1":2,"7":4}', json_encode($sheet->attributes));
    }

    public function testTheNameGivenWinsOverTheNameField(): void
    {
        $character = new RandomCharacter('heroes', 'test', 'seed-1', ['str' => 14, 'dex' => 9, 'luck' => 1]);

        self::assertSame('Wren', $this->filler->create($character, 'sheet-1', 'member-1', 'Wren')->name);
    }

    public function testTheNameComesFromTheFieldTheFillerIsGiven(): void
    {
        $system = Fixture::systems()->get('test');
        $filler = new SheetFiller(new CharacterSheets($this->store, new StaticRuleBook(new SheetRules($system, []))), 'title');
        $character = new RandomCharacter('heroes', 'test', 'seed-1', ['str' => 14, 'dex' => 9, 'luck' => 1], ['title' => 'The Lamplighter', 'name' => 'Aerin']);

        self::assertSame('The Lamplighter', $filler->create($character, 'sheet-1', 'member-1')->name);
    }

    public function testANameFieldThatIsNotATextIsRefused(): void
    {
        $character = new RandomCharacter('heroes', 'test', 'seed-1', ['str' => 14, 'dex' => 9, 'luck' => 1], ['name' => ['Aerin', 'Sael']]);

        $this->expectException(InvalidEdit::class);
        $this->expectExceptionMessageIsOrContains('The field "name" of the character is not a text to name its sheet.');
        $this->filler->create($character, 'sheet-1', 'member-1');
    }

    public function testACharacterWithoutNameFieldNeedsAName(): void
    {
        $character = new RandomCharacter('heroes', 'test', 'seed-1', ['str' => 14, 'dex' => 9, 'luck' => 1]);

        $this->expectException(InvalidEdit::class);
        $this->expectExceptionMessageIsOrContains('The character has no field "name".');
        $this->filler->create($character, 'sheet-1', 'member-1');
    }

    public function testAnAttributeTheRulesDoNotFillNeedsADefault(): void
    {
        $this->expectException(SheetRefused::class);
        $this->expectExceptionMessageIsOrContains('The sheet sheet-1 has no value for the attribute "luck" of its system.');
        $this->filler->create($this->character(), 'sheet-1', 'member-1');
    }

    private function character(): RandomCharacter
    {
        return new RandomCharacter('heroes', 'test', 'seed-1', ['str' => 14, 'dex' => 9], ['name' => 'Aerin', 'kin' => 'elf']);
    }
}
