<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Random\Randomizer;
use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * When the layers of an ambience play over a stretch of the scene. Each layer waits a gap drawn between its bounds,
 * plays, and waits again; the randomizer is given so that a seeded engine replays the same scene in a test.
 */
final readonly class AmbienceScheduler
{
    /** A day: enough to plan a session, small enough that a plan stays a few thousand cues. */
    public const int MAX_WINDOW = 86_400;

    public function __construct(private Randomizer $randomizer = new Randomizer())
    {
    }

    /**
     * The cues from the second $from, included, to the second $to, excluded, by second then by the order of the layers.
     *
     * @return list<Cue>
     *
     * @throws InvalidSound when the stretch is negative, reversed or longer than a day
     */
    public function plan(Ambience $ambience, int $from, int $to): array
    {
        if ($from < 0 || $to < $from || $to - $from > self::MAX_WINDOW) {
            throw InvalidSound::because(\sprintf('A plan covers 0 to %d seconds from a second at least 0, not %d to %d.', self::MAX_WINDOW, $from, $to));
        }
        $cues = [];
        foreach ($ambience->layers as $layer) {
            $second = $from + $this->gap($layer);
            while ($second < $to) {
                $cues[] = new Cue($second, $layer);
                $second += $this->gap($layer);
            }
        }
        // usort is stable: cues of the same second keep the order of their layers.
        usort($cues, static fn (Cue $a, Cue $b): int => $a->second <=> $b->second);

        return $cues;
    }

    private function gap(Layer $layer): int
    {
        return $this->randomizer->getInt($layer->minGap, $layer->maxGap);
    }
}
