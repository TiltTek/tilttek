<?php

declare(strict_types=1);

namespace Tilttek\Soundboard;

/**
 * A layer to start at a second of the scene.
 */
final readonly class Cue
{
    public function __construct(
        public int $second,
        public Layer $layer,
    ) {
    }
}
