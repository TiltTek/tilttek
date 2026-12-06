<?php

declare(strict_types=1);

namespace Tilttek\Inventory\Tests\Unit\CharacterSheet;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\CharacterSheet\CharacterSheets;
use Tilttek\CharacterSheet\Exception\InvalidFormula;
use Tilttek\CharacterSheet\Rules\StaticRuleBook as SheetRuleBook;
use Tilttek\CharacterSheet\SheetRules;
use Tilttek\CharacterSheet\Store\InMemorySheetStore;
use Tilttek\Inventory\Burden;
use Tilttek\Inventory\CarryRules;
use Tilttek\Inventory\CharacterSheet\SheetCapacity;
use Tilttek\Inventory\Inventories;
use Tilttek\Inventory\Inventory;
use Tilttek\Inventory\LoadBand;
use Tilttek\Inventory\Measure;
use Tilttek\Inventory\Place;
use Tilttek\Inventory\Rules\StaticRuleBook;
use Tilttek\Inventory\Store\InMemoryInventoryStore;
use Tilttek\RpgSystems\Attribute;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Licence;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Translations;

#[CoversClass(SheetCapacity::class)]
final class SheetCapacityTest extends TestCase
{
    private CharacterSheets $sheets;

    private CarryRules $rules;

    private Inventory $inventory;

    /** @var array<string, string> sheet identifiers by carrier reference */
    private array $sheetOf = [];

    protected function setUp(): void
    {
        $source = new Provenance('Lanterns', Licence::Owned);
        $lanterns = new GameSystem('lanterns', new Translations(['en' => 'Lanterns']), $source, attributes: [
            new Attribute('str', new Translations(['en' => 'Strength']), $source, minimum: 0, maximum: 20),
        ]);
        $broken = new GameSystem('broken', new Translations(['en' => 'Broken']), $source, attributes: [
            new Attribute('str', new Translations(['en' => 'Strength']), $source, minimum: 0, maximum: 20),
        ]);
        $this->sheets = new CharacterSheets(new InMemorySheetStore(), new SheetRuleBook(
            new SheetRules($lanterns, ['carry' => 'str * 15', 'load' => 'str * 2']),
            new SheetRules($broken, ['carry' => '150 / str']),
        ));
        $this->sheets->create('sheet-ada', 'member-1', 'lanterns', 'Ada', ['str' => 14]);
        $this->sheets->create('sheet-bo', 'member-2', 'lanterns', 'Bo', ['str' => 0]);
        $this->sheets->create('sheet-cy', 'member-3', 'broken', 'Cy', ['str' => 0]);

        $this->sheetOf = ['character:12' => 'sheet-ada', 'character:13' => 'sheet-bo', 'character:14' => 'sheet-cy', 'character:15' => 'sheet-gone'];

        $this->rules = new CarryRules(Measure::Weight, 150, [new LoadBand('unencumbered', 1)]);
        $this->inventory = new Inventory(ResourceReference::of('inventory', '7'), ResourceReference::of('party', '3'), 'Party', 'lanterns', new DateTimeImmutable('2026-12-05 10:00:00'));
    }

    public function testTheCapacityIsTheCarryValueOfTheCarriersSheet(): void
    {
        self::assertSame('carry', SheetCapacity::VALUE);
        self::assertSame(210, $this->capacity()->capacity($this->inventory, ResourceReference::of('character', '12'), $this->rules));
        self::assertSame(0, $this->capacity()->capacity($this->inventory, ResourceReference::of('character', '13'), $this->rules));
    }

    public function testAnotherValueOfTheSheetMayBeRead(): void
    {
        $carrier = ResourceReference::of('character', '12');

        self::assertSame(28, $this->capacity('load')->capacity($this->inventory, $carrier, $this->rules));
        self::assertSame(14, $this->capacity('str')->capacity($this->inventory, $carrier, $this->rules));
        self::assertSame(1, $this->capacity('level')->capacity($this->inventory, $carrier, $this->rules));
    }

    public function testACarrierWithoutASheetHasTheRulesDefault(): void
    {
        self::assertSame(150, $this->capacity()->capacity($this->inventory, ResourceReference::of('character', '99'), $this->rules));
    }

    public function testACarrierWhoseSheetIsNotFoundHasTheRulesDefault(): void
    {
        self::assertSame(150, $this->capacity()->capacity($this->inventory, ResourceReference::of('character', '15'), $this->rules));
    }

    public function testACarrierWhoseSystemHasNoRulesHasTheRulesDefault(): void
    {
        $store = new InMemorySheetStore();
        new CharacterSheets($store, new SheetRuleBook(new SheetRules(new GameSystem('lanterns', new Translations(['en' => 'Lanterns']), new Provenance('Lanterns', Licence::Owned)))))
            ->create('sheet-ada', 'member-1', 'lanterns', 'Ada', []);
        $capacity = new SheetCapacity(new CharacterSheets($store, new SheetRuleBook()), static fn (ResourceReference $carrier): string => 'sheet-ada');

        self::assertSame(150, $capacity->capacity($this->inventory, ResourceReference::of('character', '12'), $this->rules));
    }

    public function testASheetWithoutTheValueGivesTheRulesDefault(): void
    {
        self::assertSame(150, $this->capacity('gear.carry')->capacity($this->inventory, ResourceReference::of('character', '12'), $this->rules));
    }

    public function testAFormulaThatCannotBeComputedIsNotHidden(): void
    {
        $this->expectException(InvalidFormula::class);

        $this->capacity()->capacity($this->inventory, ResourceReference::of('character', '14'), $this->rules);
    }

    public function testTheInventoriesWeighACarrierAgainstItsSheet(): void
    {
        $inventories = new Inventories(
            new InMemoryInventoryStore(),
            new MockClock('2026-12-05 10:00:00'),
            new StaticRuleBook(['lanterns' => $this->rules]),
            $this->capacity(),
        );
        $ada = ResourceReference::of('character', '12');
        $inventories->open($this->inventory->reference, $this->inventory->owner, 'Party', 'lanterns', $ada);
        $inventories->add($this->inventory->reference, 'rope', 'Hempen rope', 1, new Burden(10), Place::carriedBy($ada), by: $ada);

        self::assertSame(210, $inventories->load($this->inventory->reference, $ada)?->capacity);
    }

    private function capacity(string $value = SheetCapacity::VALUE): SheetCapacity
    {
        $sheetOf = $this->sheetOf;

        return new SheetCapacity($this->sheets, static fn (ResourceReference $carrier): ?string => $sheetOf[$carrier->toString()] ?? null, $value);
    }
}
