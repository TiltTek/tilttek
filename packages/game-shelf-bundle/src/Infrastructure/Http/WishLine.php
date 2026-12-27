<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Tilttek\GameShelf\Wish;

/**
 * A wish as a page shows it.
 *
 * @internal
 */
final readonly class WishLine
{
    /**
     * @param bool $first whether it is the first of its level
     * @param bool $last  whether it is the last of its level
     */
    public function __construct(
        public Wish $wish,
        public string $title,
        public bool $first,
        public bool $last,
    ) {
    }
}
