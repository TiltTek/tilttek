<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Form;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\Table;

/**
 * A night as the form plans it, without its tables.
 *
 * @internal
 */
final class PlanData
{
    /** In UTC, as the form takes it; the member reads and types it in the default time zone. */
    public ?DateTimeImmutable $startsAt = null;

    /** In UTC too. */
    public ?DateTimeImmutable $endsAt = null;

    public ?string $venue = null;

    public ?string $host = null;

    /** Drawn with the page, so that the same form sent twice plans the night once. */
    public ?string $key = null;

    /**
     * @param string      $host   the host when the form offers no other
     * @param list<Table> $tables
     *
     * @throws InvalidNight when a value is missing or out of its bounds
     */
    public function night(string $id, string $host, array $tables): GameNight
    {
        if (!$this->startsAt instanceof DateTimeImmutable || !$this->endsAt instanceof DateTimeImmutable) {
            throw InvalidNight::because('A night has a start and an end.');
        }

        return new GameNight($id, $this->startsAt, $this->endsAt, $this->venue ?? '', $this->host ?? $host, $tables);
    }

    public static function utc(DateTimeImmutable $moment): DateTimeImmutable
    {
        return $moment->setTimezone(new DateTimeZone('UTC'));
    }

    #[Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        if (!$this->startsAt instanceof DateTimeImmutable) {
            return;
        }

        if ($this->startsAt <= Clock::get()->now()) {
            Checks::refuse($context, 'startsAt', 'invalid.past');
        }

        if (!$this->endsAt instanceof DateTimeImmutable) {
            return;
        }

        $minutes = intdiv($this->endsAt->getTimestamp() - $this->startsAt->getTimestamp(), 60);

        if ($minutes < 1 || $minutes > GameNight::MAX_MINUTES) {
            Checks::refuse($context, 'endsAt', 'invalid.end');
        }
    }
}
