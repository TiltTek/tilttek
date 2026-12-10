<?php

declare(strict_types=1);

namespace Tilttek\CampaignStats;

use DateTimeImmutable;
use Tilttek\CampaignStats\Exception\InvalidCampaignStats;

/**
 * A session of the campaign as its source records it: held, with its length when known and the players present, or
 * cancelled.
 */
final readonly class Session
{
    public const int MAX_MINUTES = 1_440;

    public const int MAX_PLAYERS = 100;

    /**
     * @param list<string> $present
     */
    private function __construct(
        public string $id,
        public DateTimeImmutable $on,
        public SessionOutcome $outcome,
        public ?int $minutes,
        public array $present,
    ) {
    }

    /**
     * @param ?int         $minutes null when the length was not recorded, rather than a guess
     * @param list<string> $present the players at the table, each once; the game master is not a player here
     */
    public static function held(string $id, DateTimeImmutable $on, ?int $minutes, array $present): self
    {
        if (null !== $minutes) {
            Guard::between($minutes, 1, self::MAX_MINUTES, 'The minutes of a session');
        }

        if (\count($present) > self::MAX_PLAYERS) {
            throw InvalidCampaignStats::because(\sprintf('A session has %d players at most.', self::MAX_PLAYERS));
        }

        foreach ($present as $player) {
            Guard::identifier($player, 'A player');
        }

        if (\count(array_unique($present)) !== \count($present)) {
            throw InvalidCampaignStats::because('A player is present once at a session.');
        }

        return new self(Guard::identifier($id, 'A session'), $on, SessionOutcome::Held, $minutes, $present);
    }

    public static function cancelled(string $id, DateTimeImmutable $on): self
    {
        return new self(Guard::identifier($id, 'A session'), $on, SessionOutcome::Cancelled, null, []);
    }

    public function isHeld(): bool
    {
        return SessionOutcome::Held === $this->outcome;
    }
}
