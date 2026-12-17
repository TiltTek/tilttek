<?php

declare(strict_types=1);

namespace Tilttek\LootTablesBundle\Tests\Unit\Infrastructure;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LootTables\Odds\TableRepeat;
use Tilttek\LootTablesBundle\Infrastructure\Twig\Components\OddsComponent;
use Tilttek\LootTablesBundle\Infrastructure\Twig\KitComponents;
use Tilttek\LootTablesBundle\Tests\Unit\Fixture\Shop;

#[CoversClass(OddsComponent::class)]
final class OddsComponentTest extends TestCase
{
    public function testTheOddsOfTheBoxesBought(): void
    {
        $component = $this->component('starter', 3);
        $odds = $component->odds();

        self::assertNotNull($odds);
        self::assertSame('starter', $odds->box->key);
        self::assertSame(3, $odds->boxes);
        self::assertSame([['rings', 3], ['hats', 3]], array_map(static fn (TableRepeat $table): array => [$table->odds->table->key, $table->draws], $odds->tables));
    }

    public function testOneBoxByDefault(): void
    {
        $component = new OddsComponent(Shop::catalog());
        $component->box = 'starter';

        self::assertSame(1, $component->odds()?->boxes);
        self::assertSame('ui:Card', new OddsComponent(Shop::catalog(), new KitComponents('ui'))->kit('Card'));
        self::assertSame('Card', $component->kit('Card'));
    }

    public function testAQuantityIsBroughtWithinAHundredBoxes(): void
    {
        self::assertSame(1, $this->component('starter', 0)->odds()?->boxes);
        self::assertSame(1, $this->component('starter', -5)->odds()?->boxes);
        self::assertSame(100, $this->component('starter', 100)->odds()?->boxes);
        self::assertSame(100, $this->component('starter', 1_000_000)->odds()?->boxes);
    }

    public function testABoxTheCatalogueDoesNotHold(): void
    {
        self::assertNull($this->component('mystery', 1)->odds());
        self::assertNull($this->component('', 1)->odds());
    }

    public function testAChanceAsAPercentage(): void
    {
        $component = $this->component('starter', 1);

        self::assertSame('0.0', $component->percent(0.0));
        self::assertSame('100.0', $component->percent(1.0));
        self::assertSame('50.0', $component->percent(0.5));
        self::assertSame('66,7', $component->percent(2 / 3, ','));
        self::assertSame('0.1', $component->percent(0.0005));
        self::assertSame('< 0.1', $component->percent(0.00049));
        self::assertSame('< 0,1', $component->percent(1e-300, ','));
        self::assertSame('> 99.9', $component->percent(0.99951));
        self::assertSame('> 99,9', $component->percent(1 - 1e-12, ','));
        self::assertSame('> 99.9', $component->percent(0.9995));
        self::assertSame('99.9', $component->percent(0.99949));
        self::assertSame('1234.5', $component->percent(12.345));
    }

    private function component(string $box, int $boxes): OddsComponent
    {
        $component = new OddsComponent(Shop::catalog());
        $component->box = $box;
        $component->boxes = $boxes;

        return $component;
    }
}
