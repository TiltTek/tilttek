<?php

declare(strict_types=1);

namespace Tilttek\TableSafetyBundle\Application;

use DateTimeImmutable;
use InvalidArgumentException;
use Phil\Resource\ResourceReference;
use Tilttek\TableSafety\Signal\Audience;

/**
 * The two private topics of each table — the signals the whole table sees, and those of the game master alone —, each
 * renamed at every period of the subscriptions' lifetime: a prefix, the table's reference, encoded so that it stays
 * one segment, then the number of the period.
 *
 * A signal is published to the topics of the period it is pushed in, and a viewer's authorization names those of the
 * period they subscribed in: once that period is over, a hub that keeps an old subscription open delivers it nothing
 * more, and only a renewal, which checks the viewer's role again, names the new topics. A viewer who lost their role
 * stops receiving its signals within one lifetime.
 */
final readonly class SignalTopics
{
    public const string PREFIX = 'urn:tilttek:table-safety:';

    /** How many seconds a subscription lasts before it is renewed, unless the application chooses otherwise. */
    public const int LIFETIME = 300;

    public function __construct(
        private string $prefix = self::PREFIX,
        private int $lifetime = self::LIFETIME,
    ) {
        if ($lifetime < 1) {
            throw new InvalidArgumentException(\sprintf('A subscription lasts at least 1 second, not %d.', $lifetime));
        }
    }

    public function topic(ResourceReference $table, Audience $audience, DateTimeImmutable $at): string
    {
        return $this->prefix.rawurlencode($table->toString()).(Audience::GameMaster === $audience ? '/game-master' : '').'/'.intdiv($at->getTimestamp(), $this->lifetime);
    }

    /**
     * The topics a viewer reads during the period of `$at`: the table's, and the game master's too for the game master.
     *
     * @return list<string>
     */
    public function readBy(ResourceReference $table, bool $gameMaster, DateTimeImmutable $at): array
    {
        return $gameMaster ? [$this->topic($table, Audience::Table, $at), $this->topic($table, Audience::GameMaster, $at)] : [$this->topic($table, Audience::Table, $at)];
    }

    /**
     * The end of the period of `$at`, when its topics receive no more signals and a subscription to them expires.
     */
    public function expiresAt(DateTimeImmutable $at): DateTimeImmutable
    {
        return $at->setTimestamp((intdiv($at->getTimestamp(), $this->lifetime) + 1) * $this->lifetime);
    }
}
