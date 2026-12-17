<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

use Tilttek\Soundboard\Exception\InvalidSound;

/**
 * A sound laid over the loop of an ambience, played again and again after a random gap between two bounds: a crow
 * every 20 to 90 seconds.
 */
final readonly class Layer
{
    public const int MAX_GAP = 3_600;

    public string $source;

    /**
     * @throws InvalidSound when the source is out of its shape or the gaps are not 1 ≤ minimum ≤ maximum ≤ 3 600 seconds
     */
    public function __construct(
        string $source,
        public int $minGap,
        public int $maxGap,
        public Volume $volume = new Volume(),
    ) {
        $this->source = Text::line($source, 'The source of a layer', Effect::MAX_SOURCE);
        if ($minGap < 1 || $minGap > $maxGap || $maxGap > self::MAX_GAP) {
            throw InvalidSound::because(\sprintf('The gaps of a layer are 1 ≤ minimum ≤ maximum ≤ %d seconds, not %d and %d.', self::MAX_GAP, $minGap, $maxGap));
        }
    }
}
