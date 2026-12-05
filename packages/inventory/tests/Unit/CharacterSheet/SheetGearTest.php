<?php

declare(strict_types=1);

namespace Tilttek\Inventory\Tests\Unit\CharacterSheet;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CharacterSheet\CharacterSheet;
use Tilttek\CharacterSheet\Exception\InvalidSheet;
use Tilttek\CharacterSheet\Item as SheetItem;
use Tilttek\Inventory\Burden;
use Tilttek\Inventory\CharacterSheet\SheetGear;
use Tilttek\Inventory\Container;
use Tilttek\Inventory\Item;
use Tilttek\Inventory\Place;

#[CoversClass(SheetGear::class)]
final class SheetGearTest extends TestCase
{
    private ResourceReference $ada;

    private ResourceReference $bo;

    private SheetGear $gear;

    protected function setUp(): void
    {
        $this->ada = ResourceReference::of('character', '12');
        $this->bo = ResourceReference::of('character', '13');
        $this->gear = new SheetGear([
            'mail' => ['armour' => 5, 'stealth' => -1],
            'boots' => ['stealth' => 1],
            'arrows' => ['ammunition' => 1],
            'pack' => ['carry' => 2],
            'ring' => [],
        ]);
    }

    public function testOnlyWhatTheCarrierHasEquippedWithBonusesBecomesSheetItems(): void
    {
        $items = $this->gear->items($this->ada, [
            $this->item('mail', 'Chain mail', Place::carriedBy($this->ada), equipped: true),
            $this->item('rope', 'Hempen rope', Place::carriedBy($this->ada), equipped: true),
            $this->item('boots', 'Soft boots', Place::carriedBy($this->ada)),
            $this->item('arrows', 'Arrows', Place::carriedBy($this->bo), 20, equipped: true),
            $this->item('ring', 'Plain ring', Place::carriedBy($this->ada), equipped: true),
            $this->item('pack', 'Backpack', Place::carriedBy($this->ada), equipped: true, container: new Container(maxWeight: 30)),
            $this->item('boots.spare', 'Spare boots', Place::inside('pack')),
        ]);

        self::assertSame([
            ['inventory.mail', 'Chain mail', 1, true, ['armour' => 5, 'stealth' => -1]],
            ['inventory.pack', 'Backpack', 1, true, ['carry' => 2]],
        ], array_map(static fn (SheetItem $item): array => [$item->id, $item->name, $item->quantity, $item->equipped, $item->bonuses], $items));
    }

    public function testTheQuantityIsKeptUpToTheMostASheetItemHolds(): void
    {
        $items = $this->gear->items($this->bo, [
            $this->item('arrows', 'Arrows', Place::carriedBy($this->bo), 20, equipped: true),
            $this->item('mail', 'Chain mail', Place::carriedBy($this->bo), SheetItem::MAX_QUANTITY + 1, equipped: true),
        ]);

        self::assertSame([20, SheetItem::MAX_QUANTITY], array_map(static fn (SheetItem $item): int => $item->quantity, $items));
    }

    public function testTheGearGoesOntoTheSheetAfterItsOwnItemsInPlaceOfTheGearPutBefore(): void
    {
        $sheet = new CharacterSheet('sheet-1', 'member-1', 'lanterns', 'Wren', ['str' => 14], items: [
            new SheetItem('shield', 'Shield', equipped: true, bonuses: ['armour' => 2]),
            new SheetItem('inventory.boots', 'Old boots', equipped: true, bonuses: ['stealth' => 3]),
            new SheetItem('torch', 'Torch'),
        ], version: 4);

        $geared = $this->gear->onto($sheet, $this->ada, [
            $this->item('mail', 'Chain mail', Place::carriedBy($this->ada), equipped: true),
        ]);

        self::assertSame(['shield', 'torch', 'inventory.mail'], array_keys($geared->items));
        self::assertSame(['str' => 14], $geared->attributes);
        self::assertSame(4, $geared->version);
        self::assertSame(['shield', 'inventory.boots', 'torch'], array_keys($sheet->items));
        self::assertSame(['shield', 'torch'], array_keys($this->gear->onto($geared, $this->ada, [])->items));
    }

    public function testAnItemNameASheetRefusesIsRefused(): void
    {
        $this->expectException(InvalidSheet::class);
        $this->gear->items($this->ada, [$this->item('mail', "Chain\u{200B}mail", Place::carriedBy($this->ada), equipped: true)]);
    }

    public function testBonusesBeyondTheBoundsOfASheetItemAreRefused(): void
    {
        $this->expectException(InvalidSheet::class);
        $this->expectExceptionMessageIsOrContains('An item gives -1000 to 1000 to a stat.');
        new SheetGear(['mail' => ['armour' => 1_001]]);
    }

    public function testAKeyStartingWithADigitMakesAnIdentifierOnceThePrefixComesBeforeIt(): void
    {
        $gear = new SheetGear(['10-ft-pole' => ['reach' => 1]]);

        $items = $gear->items($this->ada, [$this->item('10-ft-pole', 'Ten-foot pole', Place::carriedBy($this->ada), equipped: true)]);

        self::assertSame(['inventory.10-ft-pole'], array_map(static fn (SheetItem $item): string => $item->id, $items));
    }

    public function testAKeyThatMakesNoIdentifierIsRefused(): void
    {
        $this->expectException(InvalidSheet::class);
        new SheetGear(['chain mail' => ['armour' => 5]]);
    }

    private function item(string $key, string $name, Place $place, int $quantity = 1, bool $equipped = false, ?Container $container = null): Item
    {
        return new Item(ResourceReference::of('inventory', '7'), $key, $name, $quantity, new Burden(1), $place, new DateTimeImmutable('2026-11-25 10:00:00'), $container, $equipped);
    }
}
