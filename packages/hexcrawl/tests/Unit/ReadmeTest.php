<?php

declare(strict_types=1);

namespace Tilttek\Hexcrawl\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Tilttek\Grid\Hex\Axial;
use Tilttek\Grid\Hex\OffsetLayout;
use Tilttek\Hexcrawl\Relief\ReliefGenerator;
use Tilttek\Hexcrawl\Relief\ReliefSettings;
use Tilttek\Hexcrawl\Relief\Shoreline;
use Tilttek\Hexcrawl\River\Crossings;
use Tilttek\Hexcrawl\River\River;
use Tilttek\Hexcrawl\River\RiverEnd;
use Tilttek\Hexcrawl\Route\Climb;
use Tilttek\Hexcrawl\Route\Route;

/**
 * The quick start of the README, run here: its places must stand on the land its seed draws.
 */
#[CoversNothing]
final class ReadmeTest extends TestCase
{
    public function testTheRouteOfTheQuickStartClimbsAndCrossesItsRiver(): void
    {
        $settings = ReliefSettings::broadRegions('vale-of-ash', 40, 30, OffsetLayout::OddRows);
        $map = new ReliefGenerator()->generate(ReliefSettings::fromArray($settings->toArray()));
        $river = River::from(Shoreline::forLandShare($map, 60), new Axial(12, 4));
        $route = new Route([new Axial(15, 5), new Axial(15, 4), new Axial(15, 3)]);
        $bridge = new Axial(15, 4);

        self::assertSame(RiverEnd::Sea, $river->end);
        self::assertSame(17, Climb::along($map, $route)->ascent);
        self::assertCount(1, Crossings::unprepared($route, $river));
        self::assertSame([], Crossings::unprepared($route, $river, [$bridge]));
    }

    #[TestWith(['README.md'])]
    #[TestWith(['README.fr.md'])]
    public function testTheQuickStartNamesThePlacesRunHere(string $file): void
    {
        $readme = (string) file_get_contents(\dirname(__DIR__, 2).'/'.$file);

        foreach ([
            "ReliefSettings::broadRegions('vale-of-ash', 40, 30, OffsetLayout::OddRows);",
            'Shoreline::forLandShare($map, 60);',
            'River::from($coast, new Axial(12, 4));',
            '$route = new Route([new Axial(15, 5), new Axial(15, 4), new Axial(15, 3)]);',
            '$bridge = new Axial(15, 4);',
        ] as $line) {
            self::assertStringContainsString($line, $readme);
        }
    }
}
