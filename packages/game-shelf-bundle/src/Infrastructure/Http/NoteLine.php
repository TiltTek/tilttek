<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Tilttek\GameShelf\Note;

/**
 * A note as its member reads it.
 *
 * @internal
 */
final readonly class NoteLine
{
    public function __construct(
        public Note $note,
        public string $title,
    ) {
    }
}
