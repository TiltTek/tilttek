<?php

declare(strict_types=1);

namespace Tilttek\LookingForGroupBundle\Domain;

/**
 * What one purge removed: the posts whose listing is gone, and the messages older than their retention.
 */
final readonly class PurgeResult
{
    public function __construct(
        public int $posts,
        public int $messages,
    ) {
    }
}
