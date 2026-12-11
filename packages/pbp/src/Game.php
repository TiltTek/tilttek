<?php

declare(strict_types=1);

namespace Tilttek\Pbp;

use Tilttek\Pbp\Exception\InvalidPbp;
use Tilttek\Pbp\Internal\Guard;

/**
 * A game played by post: its game master, the pace the table announces, how long a quiet scene stays open, and whether
 * a post may carry links.
 */
final readonly class Game
{
    public const int MAX_TITLE_BYTES = 200;

    /** Thirty days: a slower pace is no longer a game in progress. */
    public const int MAX_PACE_HOURS = 720;

    public const int MAX_ARCHIVE_AFTER_DAYS = 365;

    /**
     * @param int  $paceHours        how long a player takes to answer, as the table announces it: 24 for a post a day
     * @param int  $archiveAfterDays how long a scene stays open after its last post
     * @param bool $linksAllowed     false to refuse every post that carries a web address, where the table fears spam
     *
     * @throws InvalidPbp when a value is out of its shape
     */
    public function __construct(
        public string $id,
        public string $gameMaster,
        public string $title,
        public int $paceHours = 24,
        public int $archiveAfterDays = 30,
        public bool $linksAllowed = true,
    ) {
        Guard::identifier($id, 'a game');
        Guard::identifier($gameMaster, 'a game master');
        Guard::text($title, self::MAX_TITLE_BYTES, 'The title of a game');
        Guard::range($paceHours, 1, self::MAX_PACE_HOURS, 'The pace of a game, in hours');
        Guard::range($archiveAfterDays, 1, self::MAX_ARCHIVE_AFTER_DAYS, 'The days a quiet scene stays open');
    }
}
