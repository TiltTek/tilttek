<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit\Border;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Hexcrawl\Border\Border;
use Tilttek\Hexcrawl\Border\Frontier;

#[CoversClass(Frontier::class)]
final class FrontierTest extends TestCase
{
    public function testAVillageOnTwoBordersIsOnTheFrontier(): void
    {
        $realms = ['west' => $this->square(0), 'east' => $this->square(4)];

        self::assertSame(['west', 'east'], Frontier::realmsAt(new Axial(4, 2), $realms));
        self::assertSame(['west', 'east'], Frontier::realmsAt(new Axial(4, 0), $realms), 'on a stone of both');
        self::assertSame([], Frontier::realmsAt(new Axial(5, 2), $realms), 'inside the east');
        self::assertSame([], Frontier::realmsAt(new Axial(0, 2), $realms), 'the border of one realm only');
        self::assertSame([], Frontier::realmsAt(new Axial(20, 20), $realms), 'far from both');
        self::assertSame([], Frontier::realmsAt(new Axial(4, 2), []));
    }

    public function testAThirdRealmAroundTheVillageSettlesIt(): void
    {
        $realms = ['west' => $this->square(0), 'east' => $this->square(4), 'between' => $this->square(2)];

        self::assertSame([], Frontier::realmsAt(new Axial(4, 2), $realms));
    }

    public function testARealmMayBeNamedByANumber(): void
    {
        self::assertSame(['1', '2'], Frontier::realmsAt(new Axial(4, 2), ['1' => $this->square(0), '2' => $this->square(4)]));
    }

    private function square(int $q): Border
    {
        return new Border([new Axial($q, 0), new Axial($q + 4, 0), new Axial($q + 4, 4), new Axial($q, 4)]);
    }
}
