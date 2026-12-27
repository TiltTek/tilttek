<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Tilttek\GameShelf\Copy;

/**
 * A copy as a page shows it.
 *
 * @internal
 */
final readonly class CopyLine
{
    public function __construct(
        public Copy $copy,
        public string $title,
    ) {
    }
}
