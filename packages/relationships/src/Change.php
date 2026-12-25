<?php

declare(strict_types=1);

namespace Tilttek\Relationships;

use DateTimeImmutable;
use DateTimeZone;
use Tilttek\Relationships\Exception\InvalidRelationship;
use Tilttek\Relationships\Internal\Guard;

/**
 * One step in the history of a link: the attitude it took, when, who wrote it down, during which session, and why.
 */
final readonly class Change
{
    public const int MAX_NOTE_BYTES = 2_000;

    /**
     * @param string      $by      the member who wrote the change down
     * @param string|null $session the session it happened in, when it happened in play
     *
     * @throws InvalidRelationship when a value is out of its shape
     */
    public function __construct(
        public Attitude $attitude,
        public DateTimeImmutable $at,
        public string $by,
        public ?string $session = null,
        public string $note = '',
    ) {
        // The date columns of a database hold a year of four digits. Read in UTC, or a change accepted in one time zone
        // would be refused when a store reads it back in another.
        if (1 !== preg_match('/\A\d{4}\z/', $at->setTimezone(new DateTimeZone('UTC'))->format('Y'))) {
            throw InvalidRelationship::because('The date of a change is in the years 0 to 9999, in UTC.');
        }

        Guard::identifier($by, 'a member');

        if (null !== $session) {
            Guard::identifier($session, 'a session');
        }

        Guard::text($note, self::MAX_NOTE_BYTES, 'The note of a change', blank: true);
    }

    /** The same step: two dates are equal when they are the same moment, whatever their time zones. */
    public function equals(self $other): bool
    {
        return $this->attitude->equals($other->attitude)
            && 0 === ($this->at <=> $other->at)
            && $this->by === $other->by
            && $this->session === $other->session
            && $this->note === $other->note;
    }
}
