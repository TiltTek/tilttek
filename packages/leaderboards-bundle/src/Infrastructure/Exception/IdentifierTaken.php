<?php

declare(strict_types=1);

namespace Tilttek\LeaderboardsBundle\Infrastructure\Exception;

use InvalidArgumentException;
use Tilttek\Leaderboards\Exception\LeaderboardsException;

/**
 * An identifier differs by final spaces only from one already kept under the same key: MySQL and MariaDB, which ignore
 * these spaces, keep one of the two.
 */
final class IdentifierTaken extends InvalidArgumentException implements LeaderboardsException
{
    public function __construct()
    {
        parent::__construct('An identifier that differs by final spaces only is already kept, and MySQL and MariaDB take the two for the same: give each its own.');
    }
}
