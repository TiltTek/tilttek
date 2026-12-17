<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats\Tests\Unit;

use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CampaignStats\DiceSummary;
use Tilttek\CampaignStats\DieTally;
use Tilttek\CampaignStats\Roll;

#[CoversClass(DiceSummary::class)]
#[CoversClass(DieTally::class)]
final class DiceSummaryTest extends TestCase
{
    public function testTheRollsAreAddedUpByDieTheFewestFacesFirst(): void
    {
        $summary = DiceSummary::of([
            new Roll('ana', 20, 20),
            new Roll('bo', 6, 3),
            new Roll('ana', 20, 1),
            new Roll('bo', 20, 7),
            new Roll('ana', 6, 6),
            new Roll('ana', 6, 1),
        ]);

        self::assertSame([6, 20], array_map(static fn (DieTally $tally): int => $tally->faces, $summary->dice));
        self::assertSame(6, $summary->rolls());

        $d20 = $summary->die(20);
        self::assertNotNull($d20);
        self::assertSame([20, 3, 28, 1, 1], [$d20->faces, $d20->rolls, $d20->total, $d20->highest, $d20->lowest]);
        self::assertEqualsWithDelta(28 / 3, $d20->average(), 1e-9);
        self::assertSame(10.5, $d20->expectedAverage());

        $d6 = $summary->die(6);
        self::assertNotNull($d6);
        self::assertSame([6, 3, 10, 1, 1], [$d6->faces, $d6->rolls, $d6->total, $d6->highest, $d6->lowest]);
        self::assertSame(3.5, $d6->expectedAverage());
        self::assertNull($summary->die(8));
    }

    public function testAMiddleResultIsNeitherHighestNorLowest(): void
    {
        $tally = DiceSummary::of([new Roll('ana', 8, 4), new Roll('ana', 8, 5)])->die(8);

        self::assertNotNull($tally);
        self::assertSame([2, 9, 0, 0], [$tally->rolls, $tally->total, $tally->highest, $tally->lowest]);
        self::assertSame(4.5, $tally->average());
    }

    public function testTheTableShowsADieThreePlayersShare(): void
    {
        $summary = DiceSummary::ofTable([
            new Roll('ana', 20, 20),
            new Roll('ana', 20, 1),
            new Roll('bo', 20, 7),
            new Roll('cy', 20, 12),
            new Roll('ana', 6, 6),
            new Roll('bo', 6, 2),
        ]);

        self::assertSame([20], array_map(static fn (DieTally $tally): int => $tally->faces, $summary->dice));
        self::assertSame([4, 40], [$summary->die(20)?->rolls, $summary->die(20)?->total]);
        self::assertSame(3, DiceSummary::TABLE_MIN_PLAYERS);
    }

    public function testTheTableHidesADieOnePlayerRolledMostOf(): void
    {
        $rolls = [new Roll('ana', 8, 8), new Roll('ana', 8, 7), new Roll('bo', 8, 1), new Roll('cy', 8, 2)];

        self::assertSame(4, DiceSummary::ofTable($rolls)->rolls(), 'Half the rolls is not more than half.');
        self::assertSame(0, DiceSummary::ofTable([...$rolls, new Roll('ana', 8, 3)])->rolls());
        self::assertSame(0, DiceSummary::ofTable([new Roll('1', 4, 1), new Roll('2', 4, 2), new Roll('1', 4, 3)])->rolls());
    }

    public function testNoRollGivesNoDie(): void
    {
        $summary = DiceSummary::of([]);

        self::assertSame([], $summary->dice);
        self::assertSame(0, $summary->rolls());
        self::assertNull($summary->die(20));
    }

    public function testAGeneratorIsReadOnce(): void
    {
        $rolls = (static function (): Generator {
            yield new Roll('ana', 4, 4);
            yield new Roll('ana', 4, 2);
        })();

        self::assertSame(2, DiceSummary::of($rolls)->rolls());
    }
}
