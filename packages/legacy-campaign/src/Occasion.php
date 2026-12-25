<?php

declare(strict_types=1);

namespace Tilttek\LegacyCampaign;

use DateTimeImmutable;
use Tilttek\LegacyCampaign\Exception\InvalidLegacyCampaign;
use Tilttek\LegacyCampaign\Internal\Guard;

/**
 * When a permanent change happened, who wrote it down, during which session, and why.
 */
final readonly class Occasion
{
    public const int MAX_NOTE_BYTES = 2_000;

    /**
     * @param string      $by         the member who wrote the change down
     * @param string|null $session    the session it happened in, when it happened in play
     * @param string|null $dueSession the session it should have happened in, when the table forgot it and catches up now
     *
     * @throws InvalidLegacyCampaign when a value is out of its shape
     */
    public function __construct(
        public DateTimeImmutable $at,
        public string $by,
        public ?string $session = null,
        public string $note = '',
        public ?string $dueSession = null,
    ) {
        // An export writes a year in four digits: a line outside them could never be read back, nor erased.
        if (1 !== preg_match('/\A\d{4}\z/', $at->format('Y'))) {
            throw InvalidLegacyCampaign::because('The date of a change is in the years 0 to 9999.');
        }

        // Nor the seconds of an offset, as local times had before 1900: the instant read back would be another one.
        if (0 !== $at->getOffset() % 60) {
            throw InvalidLegacyCampaign::because('The date of a change has an offset in whole minutes.');
        }

        Guard::identifier($by, 'a member');

        if (null !== $session) {
            Guard::identifier($session, 'a session');
        }

        if (null !== $dueSession) {
            Guard::identifier($dueSession, 'a session');

            if ($dueSession === $session) {
                throw InvalidLegacyCampaign::because('A change caught up was due in another session than the one it happens in.');
            }
        }

        Guard::text($note, self::MAX_NOTE_BYTES, 'The note of a change', blank: true);
    }

    /** Whether the change was forgotten, and written down later than the session it was due in. */
    public function isCatchUp(): bool
    {
        return null !== $this->dueSession;
    }

    /**
     * The occasion of the changes that follow from this one: the same date, member and session, without the note nor the
     * session it was due in, which belong to the change the table made.
     */
    public function forConsequences(): self
    {
        return new self($this->at, $this->by, $this->session);
    }
}
