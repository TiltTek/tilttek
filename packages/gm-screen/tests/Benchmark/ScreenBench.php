<?php

declare(strict_types=1);

namespace Tilttek\GmScreen\Tests\Benchmark;

use Tilttek\GmScreen\Contract\ConditionIndex;
use Tilttek\GmScreen\Contract\TableIndex;
use Tilttek\GmScreen\GmScreens;
use Tilttek\GmScreen\Panel;
use Tilttek\GmScreen\Placement;
use Tilttek\GmScreen\Screen;
use Tilttek\GmScreen\Store\InMemoryScreenStore;

/**
 * What a game master does with the largest screen the library takes — 48 panels, two thirds of them naming 64 tables or
 * conditions, the rest 20 000 characters of rules, each placed after the one before —: open it, and move a panel, each
 * change checking the whole screen and ordering it anew.
 */
final class ScreenBench
{
    private readonly GmScreens $screens;

    private readonly Screen $largest;

    private int $next = 0;

    public function __construct()
    {
        $panels = [];
        $text = str_repeat('Half cover: +2 to AC. ', 900);

        for ($i = 0; $i < Screen::MAX_PANELS; ++$i) {
            $placement = 0 === $i ? null : Placement::after('p'.($i - 1));
            $references = array_map(static fn (int $r): string => 'e'.$i.'-'.$r, range(1, Panel::MAX_REFERENCES));
            $panels[] = match ($i % 3) {
                0 => Panel::tables('p'.$i, 'Tables '.$i, $references, $placement),
                1 => Panel::conditions('p'.$i, 'Conditions '.$i, $references, $placement),
                default => Panel::rules('p'.$i, 'Rules '.$i, $text, $placement),
            };
        }

        $index = new class implements TableIndex, ConditionIndex {
            public function has(string $key): bool
            {
                return true;
            }
        };

        $this->screens = new GmScreens(new InMemoryScreenStore(), $index, $index);
        $this->largest = $this->screens->create(new Screen('screen-1', 'campaign-1', 'member-1', 'The keep', array_reverse($panels)));
    }

    /**
     * @Revs(20)
     *
     * @Iterations(3)
     */
    public function benchView(): int
    {
        return \count($this->screens->view('screen-1', 'member-1')->panels);
    }

    /**
     * @Revs(20)
     *
     * @Iterations(3)
     */
    public function benchMoveAPanel(): int
    {
        $placement = 0 === $this->next++ % 2 ? Placement::before('p0') : null;

        return $this->screens->movePanel('screen-1', 'p47', $placement, 'member-1')->version;
    }

    /**
     * @Revs(20)
     *
     * @Iterations(3)
     */
    public function benchCheckTheLargest(): int
    {
        return \count($this->largest->withTitle('The tower')->ordered());
    }
}
