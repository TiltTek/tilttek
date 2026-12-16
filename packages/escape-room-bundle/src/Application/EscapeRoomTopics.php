<?php

declare(strict_types=1);

namespace Tilttek\EscapeRoomBundle\Application;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * The topic of a game's screens on a Mercure hub: the prefix of the configuration, `/games/`, the game's identifier,
 * then the number of the period of the subscriptions' lifetime it is in.
 *
 * A move is published to the topic of the period it is played in, and a viewer's authorization names that of the
 * period they subscribed in: once that period is over, a hub that keeps an old subscription open delivers it nothing
 * more, and only a renewal, which asks the application again whether the viewer may watch, names the new topic. A
 * viewer who lost the right to watch stops hearing of the moves within one lifetime.
 */
final readonly class EscapeRoomTopics
{
    /** How many seconds a subscription lasts before it is renewed, unless the application chooses otherwise. */
    public const int LIFETIME = 300;

    /**
     * @throws InvalidArgumentException when the lifetime is under 1 second
     */
    public function __construct(
        private string $prefix = 'tilttek-escape-room',
        private int $lifetime = self::LIFETIME,
    ) {
        if ($lifetime < 1) {
            throw new InvalidArgumentException(\sprintf('A subscription lasts at least 1 second, not %d.', $lifetime));
        }
    }

    public function topic(string $game, DateTimeImmutable $at): string
    {
        return $this->prefix.'/games/'.rawurlencode($game).'/'.intdiv($at->getTimestamp(), $this->lifetime);
    }

    /**
     * The end of the period of `$at`, when its topic receives no more moves and a subscription to it expires.
     */
    public function expiresAt(DateTimeImmutable $at): DateTimeImmutable
    {
        return $at->setTimestamp((intdiv($at->getTimestamp(), $this->lifetime) + 1) * $this->lifetime);
    }
}
