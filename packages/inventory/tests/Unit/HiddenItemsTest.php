<?php

declare(strict_types=1);

namespace Tilttek\Inventory\Tests\Unit;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Inventory\Burden;
use Tilttek\Inventory\CarryRules;
use Tilttek\Inventory\Container;
use Tilttek\Inventory\Exception\InventoryRefused;
use Tilttek\Inventory\Exception\UnknownInventory;
use Tilttek\Inventory\Inventories;
use Tilttek\Inventory\Item;
use Tilttek\Inventory\Load;
use Tilttek\Inventory\LoadBand;
use Tilttek\Inventory\LogEntry;
use Tilttek\Inventory\Measure;
use Tilttek\Inventory\Packing;
use Tilttek\Inventory\Place;
use Tilttek\Inventory\Refusal;
use Tilttek\Inventory\Rules\StaticRuleBook;
use Tilttek\Inventory\Store\InMemoryInventoryStore;
use Tilttek\Inventory\Tests\Unit\Fixture\Recorder;

/**
 * Hidden items: they weigh on their carrier, but no public total, band, room or fill gives them away.
 */
#[CoversClass(Inventories::class)]
#[CoversClass(Packing::class)]
#[CoversClass(Item::class)]
final class HiddenItemsTest extends TestCase
{
    private Recorder $recorder;

    private Inventories $inventories;

    private ResourceReference $inventory;

    private ResourceReference $ada;

    private ResourceReference $bo;

    protected function setUp(): void
    {
        $store = new InMemoryInventoryStore();
        $this->recorder = new Recorder();
        $this->inventory = ResourceReference::of('inventory', '7');
        $this->ada = ResourceReference::of('character', '12');
        $this->bo = ResourceReference::of('character', '13');
        $rules = new StaticRuleBook([
            'srd-5.2' => new CarryRules(Measure::Weight, 30, [new LoadBand('unencumbered', 1, 3), new LoadBand('encumbered', 2, 3), new LoadBand('heavily-encumbered', 1)], true),
        ]);
        $this->inventories = new Inventories($store, new MockClock('2026-12-17 10:00:00', 'UTC'), $rules, observers: [$this->recorder]);
        $this->inventories->open($this->inventory, ResourceReference::of('party', '3'), 'Gear', 'srd-5.2');
    }

    public function testAHiddenItemIsLeftOutOfThePublicTotalsButWeighsAll(): void
    {
        $this->inventories->add($this->inventory, 'rope', 'Rope', 1, new Burden(8), Place::carriedBy($this->ada));
        $this->inventories->add($this->inventory, 'idol', 'Golden idol', 1, new Burden(6), Place::carriedBy($this->ada), hidden: true);

        $load = $this->inventories->load($this->inventory, $this->ada);
        $public = $this->inventories->publicLoad($this->inventory, $this->ada);

        self::assertSame([14, 'encumbered', 16], [$load?->carried, $load?->band?->key, $load?->room()]);
        self::assertSame([8, 'unencumbered', 22, 30, 30], [$public?->carried, $public?->band?->key, $public?->room(), $public?->capacity, $public?->limit]);
        self::assertSame(['idol', 'rope'], $this->keys($this->inventories->items($this->inventory)));
        self::assertSame(['rope'], $this->keys($this->inventories->publicItems($this->inventory)));
        self::assertSame(['rope'], $this->keys($this->inventories->publicItemsAt($this->inventory, Place::carriedBy($this->ada))));
        self::assertSame([], $this->inventories->publicItemsAt($this->inventory, Place::stash()));
    }

    public function testACarrierOfHiddenItemsOnlyIsNoPublicCarrier(): void
    {
        $this->inventories->add($this->inventory, 'rope', 'Rope', 1, new Burden(8), Place::carriedBy($this->ada));
        $this->inventories->add($this->inventory, 'idol', 'Golden idol', 1, new Burden(6), Place::carriedBy($this->bo), hidden: true);

        self::assertSame(['character:12', 'character:13'], $this->carriers($this->inventories->loads($this->inventory)));
        self::assertSame(['character:12'], $this->carriers($this->inventories->publicLoads($this->inventory)));
        self::assertSame([8], array_map(static fn (Load $load): int => $load->carried, $this->inventories->publicLoads($this->inventory)));
        self::assertSame(0, $this->inventories->publicLoad($this->inventory, $this->bo)?->carried);
    }

    public function testWhatAHiddenContainerHoldsIsHiddenToo(): void
    {
        $this->inventories->add($this->inventory, 'pouch', 'Pouch', 1, new Burden(1), Place::carriedBy($this->ada), new Container(maxWeight: 10), hidden: true);
        $this->inventories->add($this->inventory, 'box', 'Box', 1, new Burden(1), Place::inside('pouch'), new Container(maxWeight: 5));
        $this->inventories->add($this->inventory, 'gem', 'Gem', 2, new Burden(2), Place::inside('box'));
        $this->inventories->add($this->inventory, 'rope', 'Rope', 1, new Burden(8), Place::carriedBy($this->ada));

        self::assertSame(['rope'], $this->keys($this->inventories->publicItems($this->inventory)));
        self::assertSame([], $this->inventories->publicItemsAt($this->inventory, Place::inside('box')));
        self::assertSame(8, $this->inventories->publicLoad($this->inventory, $this->ada)?->carried);
        self::assertSame(14, $this->inventories->load($this->inventory, $this->ada)?->carried);
        $this->unknown('pouch');
        $this->unknown('box');
        self::assertSame(4, $this->inventories->fill($this->inventory, 'box')->weight);
    }

    public function testAVisibleContainerCountsOnlyWhatIsSeenInsideIt(): void
    {
        $this->inventories->add($this->inventory, 'pack', 'Backpack', 1, new Burden(2), Place::carriedBy($this->ada), new Container(maxWeight: 20));
        $this->inventories->add($this->inventory, 'rope', 'Rope', 1, new Burden(8), Place::inside('pack'));
        $this->inventories->add($this->inventory, 'dagger', 'Dagger', 1, new Burden(1), Place::inside('pack'), hidden: true);

        $fill = $this->inventories->publicFill($this->inventory, 'pack');

        self::assertSame([8, 0, 20, 12], [$fill->weight, $fill->slots, $fill->maxWeight, $fill->weightLeft()]);
        self::assertSame(9, $this->inventories->fill($this->inventory, 'pack')->weight);
        self::assertSame(10, $this->inventories->publicLoad($this->inventory, $this->ada)?->carried);
        self::assertSame(['pack', 'rope'], $this->keys($this->inventories->publicItems($this->inventory)));
        self::assertSame(['rope'], $this->keys($this->inventories->publicItemsAt($this->inventory, Place::inside('pack'))));
    }

    public function testThePublicFillOfAnItemThatHoldsNothing(): void
    {
        $this->inventories->add($this->inventory, 'rope', 'Rope', 1, new Burden(8));

        try {
            $this->inventories->publicFill($this->inventory, 'rope');
            self::fail('A rope was filled.');
        } catch (InventoryRefused $inventoryRefused) {
            self::assertSame(Refusal::NotAContainer, $inventoryRefused->refusal);
        }

        $this->expectException(UnknownInventory::class);
        $this->expectExceptionMessageIsOrContains('The inventory "inventory:7" holds no item under the key "lamp".');

        $this->inventories->publicFill($this->inventory, 'lamp');
    }

    public function testHidingAndRevealingAreLoggedAndTold(): void
    {
        $this->inventories->add($this->inventory, 'idol', 'Golden idol', 1, new Burden(6), Place::carriedBy($this->ada));
        $gm = ResourceReference::of('player', '1');

        $hidden = $this->inventories->hide($this->inventory, 'idol', $gm);

        self::assertTrue($hidden->hidden);
        self::assertTrue($this->inventories->item($this->inventory, 'idol')->hidden);
        self::assertSame([], $this->inventories->publicItems($this->inventory));
        self::assertSame($hidden, $this->inventories->hide($this->inventory, 'idol', $gm));

        $revealed = $this->inventories->reveal($this->inventory, 'idol', $gm);

        self::assertFalse($revealed->hidden);
        self::assertSame(['idol'], $this->keys($this->inventories->publicItems($this->inventory)));
        self::assertSame($revealed, $this->inventories->reveal($this->inventory, 'idol'));
        self::assertSame(['revealed idol', 'hidden idol', 'added idol', 'opened -'], array_map(static fn (LogEntry $entry): string => \sprintf('%s %s', $entry->change->value, $entry->item ?? '-'), $this->inventories->log($this->inventory)));
        self::assertSame('player:1', $this->inventories->log($this->inventory)[1]->by);
        self::assertSame(['inventory:7 hidden idol player:1', 'inventory:7 revealed idol player:1'], \array_slice($this->recorder->summary(), -2));
    }

    public function testAHiddenItemStaysHiddenWhenItMovesSplitsOrChanges(): void
    {
        $other = ResourceReference::of('inventory', '8');
        $this->inventories->open($other, ResourceReference::of('party', '3'), 'Inn');
        $this->inventories->add($this->inventory, 'coins', 'Gold coins', 10, new Burden(0), Place::carriedBy($this->ada), hidden: true);

        $this->inventories->equip($this->inventory, 'coins');
        $this->inventories->increase($this->inventory, 'coins', 5);
        $this->inventories->decrease($this->inventory, 'coins', 1);
        $this->inventories->move($this->inventory, 'coins', Place::carriedBy($this->bo), 4, 'coins.bo');
        $this->inventories->move($this->inventory, 'coins', Place::stash());
        $this->inventories->transfer($this->inventory, 'coins', $other, quantity: 3);

        self::assertTrue($this->inventories->item($this->inventory, 'coins')->hidden);
        self::assertTrue($this->inventories->item($this->inventory, 'coins.bo')->hidden);
        self::assertTrue($this->inventories->item($other, 'coins')->hidden);
        self::assertSame([], $this->inventories->publicItems($this->inventory));
        self::assertSame([], $this->inventories->publicItems($other));
        self::assertSame(7, $this->inventories->item($this->inventory, 'coins')->quantity);

        $this->inventories->forget($this->bo);
        self::assertTrue($this->inventories->item($this->inventory, 'coins.bo')->hidden);
    }

    public function testAHiddenItemIsStillRefusedWhenItOverloadsItsCarrier(): void
    {
        $this->inventories->add($this->inventory, 'anvil', 'Anvil', 1, new Burden(25), Place::carriedBy($this->ada), hidden: true);

        try {
            $this->inventories->add($this->inventory, 'rope', 'Rope', 1, new Burden(8), Place::carriedBy($this->ada));
            self::fail('The rope was added.');
        } catch (InventoryRefused $inventoryRefused) {
            self::assertSame(Refusal::OverCapacity, $inventoryRefused->refusal);
        }

        self::assertSame(0, $this->inventories->publicLoad($this->inventory, $this->ada)?->carried);
    }

    public function testNoPublicLoadWithoutRules(): void
    {
        $other = ResourceReference::of('inventory', '8');
        $this->inventories->open($other, ResourceReference::of('party', '3'), 'Inn');
        $this->inventories->add($other, 'rope', 'Rope', 1, new Burden(8), Place::carriedBy($this->ada));

        self::assertNull($this->inventories->publicLoad($other, $this->ada));
        self::assertSame([], $this->inventories->publicLoads($other));
    }

    public function testTheItemOfAnInventoryThatDoesNotExist(): void
    {
        $this->expectException(UnknownInventory::class);

        $this->inventories->publicItems(ResourceReference::of('inventory', '404'));
    }

    public function testAnItemKeepsWhetherItIsHidden(): void
    {
        $now = new DateTimeImmutable('2026-12-17 10:00:00');
        $item = new Item($this->inventory, 'sword', 'Sword', 2, new Burden(3), Place::carriedBy($this->ada), $now, null, true, true);

        self::assertFalse(new Item($this->inventory, 'sword', 'Sword', 1, new Burden(3), Place::stash(), $now)->hidden);
        self::assertTrue($item->hidden);
        self::assertTrue($item->withQuantity(1)->hidden);
        self::assertTrue($item->withEquipped(false)->hidden);
        self::assertTrue($item->placed(Place::stash())->hidden);
        self::assertTrue($item->copiedAs($this->inventory, 'sword.2', 1, Place::stash(), $now)->hidden);
        $shown = $item->withHidden(false);
        self::assertFalse($shown->hidden);
        self::assertTrue($shown->equipped);
        self::assertSame([2, 'Sword', $now], [$shown->quantity, $shown->name, $shown->addedAt]);
        self::assertTrue($shown->place->equals(Place::carriedBy($this->ada)));
        self::assertFalse($shown->withQuantity(1)->hidden);
    }

    private function unknown(string $key): void
    {
        try {
            $this->inventories->publicFill($this->inventory, $key);
            self::fail(\sprintf('The hidden container %s was filled.', $key));
        } catch (UnknownInventory $unknownInventory) {
            self::assertSame(\sprintf('The inventory "inventory:7" holds no item under the key "%s".', $key), $unknownInventory->getMessage());
        }
    }

    /**
     * @param list<Item> $items
     *
     * @return list<string>
     */
    private function keys(array $items): array
    {
        return array_map(static fn (Item $item): string => $item->key, $items);
    }

    /**
     * @param list<Load> $loads
     *
     * @return list<string>
     */
    private function carriers(array $loads): array
    {
        return array_map(static fn (Load $load): string => $load->carrier->toString(), $loads);
    }
}
