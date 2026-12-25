<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Http;

/**
 * A member at the table of a session, and what they answered.
 *
 * @internal
 */
final readonly class AttendeeLine
{
    /**
     * @param string $reply `none`, `coming`, `absent`, or `absent-late` for the game masters only
     */
    public function __construct(
        public string $name,
        public string $reply,
        public bool $runs,
    ) {
    }
}
