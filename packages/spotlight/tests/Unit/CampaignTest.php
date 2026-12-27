<?php

declare(strict_types=1);

namespace Tilttek\Spotlight\Tests\Unit;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Spotlight\Exception\InvalidSpotlight;
use Tilttek\Spotlight\PlayerShare;
use Tilttek\Spotlight\Spotlight;
use Tilttek\Spotlight\Store\InMemoryTableStore;
use Tilttek\Spotlight\Table;
use Tilttek\Spotlight\View\CampaignView;
use Tilttek\Spotlight\View\PlayerCampaign;

#[CoversClass(Spotlight::class)]
#[CoversClass(CampaignView::class)]
#[CoversClass(PlayerCampaign::class)]
final class CampaignTest extends TestCase
{
    private MockClock $clock;

    private Spotlight $spotlight;

    #[Override]
    protected function setUp(): void
    {
        $this->clock = new MockClock('2026-12-26 19:00:00', 'UTC');
        $this->spotlight = new Spotlight(new InMemoryTableStore(), $this->clock);
    }

    /**
     * @param array<string, int> $held the milliseconds of each player, given one scene per 1000
     */
    private static function session(string $id, array $held): Table
    {
        return new Table($id, array_map(static fn (string $player, int $millis): PlayerShare => new PlayerShare($player, $millis, intdiv($millis, 1000)), array_keys($held), $held), closed: true);
    }

    public function testAPlayerALittleBehindAtEachSessionIsSeenOverTheCampaign(): void
    {
        $view = $this->spotlight->campaign([
            self::session('s-1', ['ada' => 4000, 'bo' => 2000, 'cleo' => 4000]),
            self::session('s-2', ['ada' => 3000, 'bo' => 2000, 'cleo' => 5000]),
        ]);

        self::assertSame([
            'sessions' => 2,
            'total' => 20_000,
            'players' => [
                ['player' => 'ada', 'sessions' => 2, 'held' => 7000, 'scenes' => 7, 'total' => 20_000, 'share' => 3500, 'evenShare' => 3333],
                ['player' => 'bo', 'sessions' => 2, 'held' => 4000, 'scenes' => 4, 'total' => 20_000, 'share' => 2000, 'evenShare' => 3333],
                ['player' => 'cleo', 'sessions' => 2, 'held' => 9000, 'scenes' => 9, 'total' => 20_000, 'share' => 4500, 'evenShare' => 3333],
            ],
        ], $view->toArray());
    }

    public function testAnAbsenceLowersNoShare(): void
    {
        $view = $this->spotlight->campaign([
            self::session('s-1', ['ada' => 6000, 'bo' => 4000]),
            self::session('s-2', ['ada' => 5000, 'cleo' => 5000, 'dora' => 5000, 'eli' => 5000]),
        ]);

        self::assertSame([1, 10_000, 4000, 5000], $this->facts($view->player('bo')));
        self::assertSame([2, 30_000, 3666, 3333], $this->facts($view->player('ada')));
        self::assertSame([1, 20_000, 2500, 2500], $this->facts($view->player('cleo')));
        self::assertNull($view->player('fay'));
        self::assertSame(['ada', 'bo', 'cleo', 'dora', 'eli'], array_column($view->players, 'player'));
    }

    public function testATableThatCountedNothingIsLeftOut(): void
    {
        $view = $this->spotlight->campaign([
            self::session('s-0', ['zoe' => 0, 'ada' => 0]),
            self::session('s-1', ['ada' => 1000]),
        ]);

        self::assertSame([1, 1000], [$view->sessions, $view->total]);
        self::assertSame(['ada'], array_column($view->players, 'player'));
        self::assertSame([1, 1000, 10_000, 10_000], $this->facts($view->player('ada')));
    }

    public function testTheSceneInProgressIsCounted(): void
    {
        $this->spotlight->open('s-1', ['ada', 'bo']);
        $table = $this->spotlight->give('s-1', 'ada');
        $this->clock->sleep(3);

        $view = $this->spotlight->campaign((static function () use ($table): iterable {
            yield $table;
        })());

        self::assertSame([3000, 1], [$view->player('ada')?->held, $view->player('ada')?->scenes]);
        self::assertSame(0, $view->player('bo')?->share);
    }

    public function testACampaignWithoutASessionHasNoPlayer(): void
    {
        self::assertSame(['sessions' => 0, 'total' => 0, 'players' => []], $this->spotlight->campaign([])->toArray());
    }

    public function testATableIsCountedOnce(): void
    {
        $this->expectException(InvalidSpotlight::class);
        $this->expectExceptionMessageIsOrContains('The table s-1 comes twice in the campaign.');

        $this->spotlight->campaign([self::session('s-1', ['ada' => 0]), self::session('s-1', ['ada' => 0])]);
    }

    public function testACampaignIsReadOverAThousandSessions(): void
    {
        $tables = array_map(static fn (int $number): Table => self::session('s-'.$number, ['ada' => 1000]), range(1, 1001));

        self::assertSame(1000, $this->spotlight->campaign(\array_slice($tables, 0, 1000))->sessions);

        $this->expectException(InvalidSpotlight::class);
        $this->expectExceptionMessageIsOrContains('A campaign is read over at most 1000 sessions.');
        $this->spotlight->campaign($tables);
    }

    /**
     * @return list<?int>
     */
    private function facts(?PlayerCampaign $player): array
    {
        return [$player?->sessions, $player?->total, $player?->share, $player?->evenShare];
    }
}
