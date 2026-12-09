<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;

/**
 * Experience points given to everyone who came to a game, in one record: the game, the points each one receives, who
 * gave them and why, when, and the participants who receive them. The application writes it where it keeps
 * experience — `tilttek/progression`, a character sheet — once per game, under the game's identifier.
 *
 * Immutable.
 */
final readonly class ExperienceAward
{
    /** The most points one award gives each participant. */
    public const int MAX_POINTS = 10_000;

    /** The longest reason, in characters. */
    public const int MAX_REASON_LENGTH = 500;

    /** The version of the stored form. */
    public const int VERSION = 1;

    private const array KEYS = ['version', 'event', 'points', 'author', 'reason', 'awarded_at', 'recipients'];

    /**
     * @param list<string> $recipients
     */
    private function __construct(
        public string $event,
        public int $points,
        public string $author,
        public string $reason,
        public DateTimeImmutable $awardedAt,
        public array $recipients,
    ) {
    }

    /**
     * @param string       $event      the game the points are given for
     * @param int          $points     the points each participant receives, 1 to {@see self::MAX_POINTS}
     * @param string       $author     who gives them, as the application knows them
     * @param string       $reason     why, up to {@see self::MAX_REASON_LENGTH} characters
     * @param list<string> $recipients the participants who receive them, each once, at most {@see SiteRegister::MAX_PARTICIPANTS}
     *
     * @throws InvalidLarpCheckin when a value is out of its shape or its bounds
     */
    public static function of(string $event, int $points, string $author, string $reason, DateTimeImmutable $awardedAt, array $recipients): self
    {
        if ($points < 1 || $points > self::MAX_POINTS) {
            throw InvalidLarpCheckin::because(\sprintf('An award gives 1 to %d points.', self::MAX_POINTS));
        }

        $reason = trim($reason);

        if ('' === $reason || !mb_check_encoding($reason, 'UTF-8') || mb_strlen($reason) > self::MAX_REASON_LENGTH || 1 === preg_match('/\p{Cc}/u', $reason)) {
            throw InvalidLarpCheckin::because(\sprintf('The reason of an award is 1 to %d characters on one line.', self::MAX_REASON_LENGTH));
        }

        if ([] === $recipients || \count($recipients) > SiteRegister::MAX_PARTICIPANTS || \count(array_unique($recipients)) !== \count($recipients)) {
            throw InvalidLarpCheckin::because(\sprintf('An award goes to 1 to %d participants, each once.', SiteRegister::MAX_PARTICIPANTS));
        }

        return new self(
            Names::id($event, 'A game identifier'),
            $points,
            Names::id($author, 'An author identifier'),
            $reason,
            $awardedAt->setTimezone(new DateTimeZone('UTC')),
            array_map(static fn (string $recipient): string => Names::id($recipient, 'A participant identifier'), $recipients),
        );
    }

    /**
     * The award read back from {@see self::toArray()}, each key checked.
     *
     * @param array<mixed> $stored
     *
     * @throws InvalidLarpCheckin when the form is not one an award writes
     */
    public static function fromArray(array $stored): self
    {
        if (self::KEYS !== array_keys($stored) || self::VERSION !== $stored['version']) {
            throw InvalidLarpCheckin::at('award', \sprintf('a map of %s, in this order, at version %d.', implode(', ', self::KEYS), self::VERSION));
        }

        foreach (['event', 'author', 'reason', 'awarded_at'] as $key) {
            if (!\is_string($stored[$key])) {
                throw InvalidLarpCheckin::at($key, 'a text.');
            }
        }

        if (!\is_int($stored['points'])) {
            throw InvalidLarpCheckin::at('points', 'a whole number.');
        }

        if (!\is_array($stored['recipients']) || !array_is_list($stored['recipients']) || array_any($stored['recipients'], static fn (mixed $recipient): bool => !\is_string($recipient))) {
            throw InvalidLarpCheckin::at('recipients', 'a list of participant identifiers.');
        }

        if (1 !== preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{6}Z$/D', $stored['awarded_at'])) {
            throw InvalidLarpCheckin::at('awarded_at', 'an instant in UTC, as 2027-05-01T10:00:00.000000Z.');
        }

        try {
            $awardedAt = new DateTimeImmutable($stored['awarded_at']);
        } catch (Exception) {
            throw InvalidLarpCheckin::at('awarded_at', 'an instant in UTC, as 2027-05-01T10:00:00.000000Z.');
        }

        /** @var list<string> $recipients */
        $recipients = $stored['recipients'];

        try {
            return self::of($stored['event'], $stored['points'], $stored['author'], $stored['reason'], $awardedAt, $recipients);
        } catch (InvalidLarpCheckin $invalidLarpCheckin) {
            throw InvalidLarpCheckin::at('award', $invalidLarpCheckin->getMessage());
        }
    }

    /**
     * The award as values a store keeps.
     *
     * @return array{version: int, event: string, points: int, author: string, reason: string, awarded_at: string, recipients: list<string>}
     */
    public function toArray(): array
    {
        return [
            'version' => self::VERSION,
            'event' => $this->event,
            'points' => $this->points,
            'author' => $this->author,
            'reason' => $this->reason,
            'awarded_at' => $this->awardedAt->format('Y-m-d\TH:i:s.u\Z'),
            'recipients' => $this->recipients,
        ];
    }
}
