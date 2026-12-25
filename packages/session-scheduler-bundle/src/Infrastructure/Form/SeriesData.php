<?php

declare(strict_types=1);

namespace Tilttek\SessionSchedulerBundle\Infrastructure\Form;

use DateTimeImmutable;
use DateTimeZone;
use Phil\Recurrence\Frequency;
use Phil\Recurrence\RecurrenceRule;
use Symfony\Component\Intl\Timezones;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Tilttek\SessionScheduler\Exception\InvalidSchedule;
use Tilttek\SessionScheduler\Series;

/**
 * A series as the form creates and changes it.
 *
 * @internal
 */
final class SeriesData
{
    /** On the wall clock of the time zone. */
    public ?DateTimeImmutable $startsAt = null;

    public ?string $timeZone = null;

    public ?Repeat $repeat = Repeat::Weekly;

    /** The last day a session may be on. */
    public ?DateTimeImmutable $until = null;

    public ?int $minutes = 180;

    /** @var array<string> */
    public array $players = [];

    public ?string $gameMaster = null;

    public ?int $quorum = 1;

    public ?int $notice = Series::DEFAULT_NOTICE;

    public ?int $reminder = 24;

    /** Drawn with the page, so that the same form sent twice creates the series once. */
    public ?string $key = null;

    /** The version of the series the page showed. */
    public ?string $version = null;

    public static function of(Series $series): self
    {
        $data = new self();
        $data->startsAt = WallClock::shown($series->start);
        $data->timeZone = self::zone($series->start->getTimezone()->getName());
        $data->repeat = Repeat::of($series->rule, $series->start);
        $data->until = $series->rule->untilIsDate && $series->rule->until instanceof DateTimeImmutable ? new DateTimeImmutable($series->rule->until->format('Y-m-d'), new DateTimeZone('UTC')) : null;
        $data->minutes = $series->minutes;
        $data->players = $series->players;
        $data->gameMaster = $series->gameMaster;
        $data->quorum = $series->quorum;
        $data->notice = $series->notice;
        $data->reminder = $series->reminder;
        $data->version = (string) $series->version;

        return $data;
    }

    /**
     * A time zone under the name the list of the form has for it: `America/Montreal` is no longer listed, and is
     * `America/Toronto`.
     */
    public static function zone(string $zone): string
    {
        $listed = Timezones::getIds();
        $canonical = \in_array($zone, $listed, true) ? $zone : self::canonical($zone);

        return \in_array($canonical, $listed, true) ? $canonical : $zone;
    }

    /**
     * @param ?Series $before the series changed, or null for a new one
     *
     * @throws InvalidSchedule when a value is missing or out of its bounds
     */
    public function series(string $id, string $campaign, string $gameMaster, ?Series $before): Series
    {
        if (!$this->startsAt instanceof DateTimeImmutable || !$this->repeat instanceof Repeat || null === $this->minutes || null === $this->quorum || null === $this->notice) {
            throw InvalidSchedule::because('A series has a first session, a rule, a length, a quorum and a notice.');
        }

        $start = $before instanceof Series && $this->keepsStart($this->startsAt, $before->start) ? $before->start : WallClock::moment($this->startsAt, new DateTimeZone($this->timeZone ?? 'UTC'));
        $runs = $this->gameMaster ?? $gameMaster;

        return new Series(
            $id,
            $campaign,
            $runs,
            $start,
            $this->repeat->rule($start, $this->until, $before->rule ?? RecurrenceRule::of(Frequency::Weekly)),
            array_values(array_filter($this->players, static fn (string $player): bool => $player !== $runs)),
            $this->minutes,
            $this->quorum,
            $this->notice,
            $this->reminder,
            // A page that shows another version than the one kept is refused, as somebody else's change would be lost.
            $before instanceof Series ? max(0, (int) $this->version) : 0,
        );
    }

    #[Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        $players = \count(array_filter($this->players, fn (string $player): bool => $player !== $this->gameMaster));

        if (null !== $this->quorum && $this->quorum > max(1, $players)) {
            Checks::refuse($context, 'quorum', 'invalid.quorum');
        }

        if ($players > Series::MAX_PLAYERS) {
            Checks::refuse($context, 'players', 'invalid.players');
        }

        if ($this->startsAt instanceof DateTimeImmutable && $this->until instanceof DateTimeImmutable && $this->until->format('Y-m-d') < $this->startsAt->format('Y-m-d')) {
            Checks::refuse($context, 'until', 'invalid.until');
        }
    }

    /**
     * Whether the form gives back the start it showed. It shows no second, nor which of the two hours it is when the
     * clocks go back: the start is then kept as it was.
     */
    private function keepsStart(DateTimeImmutable $typed, DateTimeImmutable $start): bool
    {
        return $typed->format('Y-m-d H:i') === $start->format('Y-m-d H:i') && null !== $this->timeZone && self::canonical($this->timeZone) === self::canonical($start->getTimezone()->getName());
    }

    /**
     * One name for a time zone that has several: the list of the form offers `Europe/Kyiv` for `Europe/Kiev`.
     */
    private static function canonical(string $zone): string
    {
        $canonical = intltz_get_canonical_id($zone);

        return false === $canonical ? $zone : $canonical;
    }
}
