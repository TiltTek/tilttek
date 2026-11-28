<?php

declare(strict_types=1);

namespace Tilttek\TablePresence;

use Tilttek\TablePresence\Exception\InvalidPresence;

/**
 * How presence is counted at a table: how long a connection lives without a heartbeat, how long a member who lost their
 * last connection is still counted as there — a reload or a short drop is not a departure —, how many connections a
 * member keeps at most, and who sees a newly admitted member.
 */
final readonly class PresencePolicy
{
    /** The longest heartbeat timeout and grace delay, in seconds: ten minutes. */
    public const int MAX_SECONDS = 600;

    /** The most connections a policy lets a member keep. */
    public const int MAX_CONNECTIONS = 16;

    /**
     * @param int $timeout        the seconds a connection lives after its last heartbeat, from 5 to 600
     * @param int $grace          the seconds a member without a live connection is still counted as there, from 0 to
     *                            600
     * @param int $maxConnections the connections a member keeps at most, from 1 to 16: past it, the one seen the
     *                            longest ago is dropped
     *
     * @throws InvalidPresence when a value is out of its bounds
     */
    public function __construct(
        public int $timeout = 45,
        public int $grace = 20,
        public int $maxConnections = 5,
        public Visibility $defaultVisibility = Visibility::Table,
    ) {
        if ($timeout < 5 || $timeout > self::MAX_SECONDS) {
            throw InvalidPresence::because(\sprintf('The heartbeat timeout is 5 to %d seconds.', self::MAX_SECONDS));
        }

        if ($grace < 0 || $grace > self::MAX_SECONDS) {
            throw InvalidPresence::because(\sprintf('The grace delay is 0 to %d seconds.', self::MAX_SECONDS));
        }

        if ($maxConnections < 1 || $maxConnections > self::MAX_CONNECTIONS) {
            throw InvalidPresence::because(\sprintf('A member keeps 1 to %d connections.', self::MAX_CONNECTIONS));
        }
    }

    /**
     * The heartbeat timeout in milliseconds.
     */
    public function timeoutMillis(): int
    {
        return $this->timeout * 1_000;
    }

    /**
     * The grace delay in milliseconds.
     */
    public function graceMillis(): int
    {
        return $this->grace * 1_000;
    }
}
