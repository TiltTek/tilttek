<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Exception;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * The real moment an entry is revealed to its players, to the second, with the time zone of the event: a wall time
 * read in that zone, a moment of the real world — never a date of the world of the game. A wall time skipped when the
 * clocks go forward is refused; a wall time seen twice when they go back is the first one.
 */
final readonly class RevealTime
{
    private const string UTC = 'Y-m-d\TH:i:s\Z';

    private function __construct(public DateTimeImmutable $instant, public string $zone)
    {
    }

    /**
     * A wall time of the event, `Y-m-d H:i` or `Y-m-d H:i:s`, in a region of the time zone database or `UTC`.
     *
     * @throws InvalidLarpTimeline when the wall time does not read, the zone is an abbreviation, an offset or unknown,
     *                             or the wall time is skipped in that zone
     */
    public static function at(string $wallTime, string $zone): self
    {
        $timeZone = self::zone($zone);
        $format = 16 === \strlen($wallTime) ? 'Y-m-d H:i' : 'Y-m-d H:i:s';
        $written = DateTimeImmutable::createFromFormat($format, $wallTime, new DateTimeZone('UTC'));

        if (false === $written || $written->format($format) !== $wallTime) {
            throw InvalidLarpTimeline::because(\sprintf('"%s" is not a wall time: write Y-m-d H:i or Y-m-d H:i:s.', Text::shown($wallTime)));
        }

        // PHP moves a wall time the clocks skip forward, and takes the first of a wall time seen twice.
        $local = new DateTimeImmutable($written->format('Y-m-d H:i:s'), $timeZone);

        if ($local->format($format) !== $wallTime) {
            throw InvalidLarpTimeline::because(\sprintf('The wall time %s does not exist in %s: the clocks skip it.', $wallTime, $zone));
        }

        return new self($local->setTimezone(new DateTimeZone('UTC')), $zone);
    }

    /**
     * A moment of the real world, kept to the second, and the time zone of the event.
     *
     * @throws InvalidLarpTimeline when the zone is an abbreviation, an offset or unknown
     */
    public static function of(DateTimeInterface $instant, string $zone): self
    {
        self::zone($zone);
        $seconds = new DateTimeImmutable('@'.$instant->getTimestamp());

        return new self($seconds->setTimezone(new DateTimeZone('UTC')), $zone);
    }

    /**
     * A moment written in UTC as `Y-m-d\TH:i:s\Z`, the form {@see self::toString()} writes, and the zone of the event.
     *
     * @throws InvalidLarpTimeline when the text is not that form, or the zone is not a region
     */
    public static function fromString(string $utc, string $zone = 'UTC'): self
    {
        self::zone($zone);
        $instant = DateTimeImmutable::createFromFormat(self::UTC, $utc, new DateTimeZone('UTC'));

        if (false === $instant || $instant->format(self::UTC) !== $utc) {
            throw InvalidLarpTimeline::because(\sprintf('"%s" is not a moment in UTC: write Y-m-d\THH:MM:SSZ.', Text::shown($utc)));
        }

        return new self($instant, $zone);
    }

    /**
     * The moment in UTC, `Y-m-d\TH:i:s\Z`.
     */
    public function toString(): string
    {
        return $this->instant->format(self::UTC);
    }

    /**
     * The moment as the clocks of the event show it.
     */
    public function local(): DateTimeImmutable
    {
        return $this->instant->setTimezone(new DateTimeZone($this->zone));
    }

    /**
     * Whether the entry is revealed at that moment: from its second on.
     */
    public function isDueAt(DateTimeInterface $now): bool
    {
        return $now->getTimestamp() >= $this->instant->getTimestamp();
    }

    public function isBefore(self $other): bool
    {
        return $this->instant->getTimestamp() < $other->instant->getTimestamp();
    }

    private static function zone(string $zone): DateTimeZone
    {
        try {
            $timeZone = new DateTimeZone($zone);
        } catch (Exception $exception) {
            throw InvalidLarpTimeline::because(\sprintf('"%s" is not a time zone: name a region of the time zone database, or UTC.', Text::shown($zone)), $exception);
        }

        // An abbreviation or an offset has no location; a region has one.
        if (false === $timeZone->getLocation()) {
            throw InvalidLarpTimeline::because(\sprintf('"%s" is not a region of the time zone database: name one, as America/Toronto, or UTC.', Text::shown($zone)));
        }

        return $timeZone;
    }
}
