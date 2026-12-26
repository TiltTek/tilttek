<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Form;

use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Tilttek\PlayLog\Exception\InvalidPlay;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\Result;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Application\NewId;

/**
 * A play as the form gives it, without its game nor who logs it.
 *
 * @internal
 */
final class PlayData
{
    /** The lines a new play shows, and those one press of the button adds. */
    public const int LINES = 4;

    public ?Result $result = Result::Competitive;

    /** In UTC, as the form takes it; the member reads and types it in the default time zone. */
    public ?DateTimeImmutable $playedAt = null;

    public ?int $minutes = null;

    public ?string $group = null;

    public ?string $place = null;

    /** @var array<array-key, SeatData> */
    public array $seats = [];

    /** The version the form was shown for. */
    public ?string $version = null;

    /** Drawn with the page of a new play, so that the same form sent twice logs it once. */
    public ?string $key = null;

    /**
     * A new play, whose first player is the member who logs it.
     */
    public static function by(string $member): self
    {
        $data = new self();
        $data->key = NewId::key();
        $data->seats = [new SeatData($member)];

        return $data->withLines(self::LINES - 1);
    }

    public static function of(Play $play): self
    {
        $data = new self();
        $data->result = $play->result;
        $data->playedAt = $play->playedAt?->setTimezone(new DateTimeZone('UTC'));
        $data->minutes = $play->minutes;
        $data->group = $play->group;
        $data->place = $play->place;
        $data->seats = array_map(SeatData::of(...), $play->seats);
        $data->version = (string) $play->version;

        return $data;
    }

    /**
     * The same with empty lines at the end, as far as a play has seats.
     */
    public function withLines(int $lines): self
    {
        $data = clone $this;
        $data->seats = array_values($data->seats);

        for ($line = 0; $line < $lines && \count($data->seats) < Play::MAX_SEATS; ++$line) {
            $data->seats[] = new SeatData();
        }

        return $data;
    }

    /**
     * The same at the moment the play has now, when the form still shows the same minute: a field without seconds nor
     * offset would move a play noted to the second, or in the hour a change of time repeats.
     */
    public function keeping(?DateTimeImmutable $kept): self
    {
        $data = clone $this;

        if ($kept instanceof DateTimeImmutable && $this->minute($kept) === $this->minute($data->playedAt)) {
            $data->playedAt = $kept;
        }

        return $data;
    }

    private function minute(?DateTimeImmutable $moment): ?string
    {
        return $moment?->setTimezone(new DateTimeZone(date_default_timezone_get()))->format('Y-m-d H:i');
    }

    /**
     * @throws InvalidPlay when a value is out of its bounds
     */
    public function play(string $id, string $game, string $recordedBy, int $version = 0): Play
    {
        $seats = array_filter($this->seats, static fn (SeatData $seat): bool => !$seat->isEmpty());

        return new Play(
            $id,
            $game,
            $recordedBy,
            array_map(static fn (SeatData $seat): Seat => $seat->seat(), array_values($seats)),
            $this->result ?? Result::Competitive,
            $this->playedAt,
            $this->minutes,
            $this->group,
            $this->place,
            $version,
        );
    }

    #[Callback]
    public function validate(ExecutionContextInterface $context): void
    {
        // A day of margin: the clock of a member who lives east of the server is ahead of its own.
        if ($this->playedAt instanceof DateTimeImmutable && $this->playedAt > Clock::get()->now()->add(new DateInterval('P1D'))) {
            Checks::refuse($context, 'playedAt', 'invalid.future');
        }

        $members = [];
        $seated = 0;

        foreach ($this->seats as $line => $seat) {
            $who = $seat->who;

            if (null === $who) {
                if (null !== $seat->score || $seat->winner) {
                    Checks::refuse($context, \sprintf('seats[%s].who', $line), 'invalid.nobody');
                }

                continue;
            }

            ++$seated;

            if ($seat->winner && Result::Competitive !== $this->result) {
                Checks::refuse($context, \sprintf('seats[%s].winner', $line), 'invalid.winner');
            }

            if (SeatData::GUEST === $who) {
                continue;
            }

            if (isset($members[$who])) {
                Checks::refuse($context, \sprintf('seats[%s].who', $line), 'invalid.twice');
            }

            $members[$who] = $who;
        }

        if (0 === $seated || $seated > Play::MAX_SEATS) {
            Checks::refuse($context, 'seats', 'invalid.seats');
        }
    }
}
