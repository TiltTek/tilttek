<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Infrastructure\Http;

use Psr\Clock\ClockInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\NightStatus;
use Tilttek\GameNight\Registration;
use Tilttek\GameNight\Table;
use Tilttek\GameNight\Vote\Tally;
use Tilttek\GameNightBundle\Application\Contract\GameIndex;
use Tilttek\GameNightBundle\Application\Contract\MemberDirectory;
use Tilttek\GameNightBundle\Application\Contract\VenueDirectory;
use Tilttek\GameNightBundle\Application\NightReader;
use Tilttek\GameNightBundle\Infrastructure\Form\Checks;

/**
 * Puts the titles of the games and the names of the members and of the venues in the nights, asked for once for a whole
 * page.
 */
final readonly class NightLines
{
    public function __construct(
        private NightReader $reader,
        private GameIndex $games,
        private MemberDirectory $directory,
        private VenueDirectory $venues,
        private ClockInterface $clock,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param list<GameNight> $nights
     *
     * @return list<NightLine>
     */
    public function of(array $nights, string $viewer): array
    {
        $names = $this->names(array_map(static fn (GameNight $night): string => $night->host, $nights), $viewer);
        $venues = $this->venueNames(array_map(static fn (GameNight $night): string => $night->venue, $nights));

        return array_map(fn (GameNight $night): NightLine => $this->line($night, $viewer, $names[$night->host], $venues[$night->venue]), $nights);
    }

    public function page(GameNight $night, string $viewer): NightPage
    {
        $meets = $this->reader->meets($night, $viewer);
        $members = [$night->host];
        $games = $night->candidates;

        foreach ($night->tables as $table) {
            if (null !== $table->leader) {
                $members[] = $table->leader;
            }

            if (null !== $table->game) {
                $games[] = $table->game;
            }
        }

        if ($meets) {
            foreach ($night->registrations as $registration) {
                $members[] = $registration->member;
            }
        }

        $names = $this->names($members, $viewer);
        $titles = $this->titles($games);
        $own = $night->registration($viewer);
        $result = $night->voteResult();

        return new NightPage(
            $this->line($night, $viewer, $names[$night->host], $this->venueNames([$night->venue])[$night->venue]),
            array_map(static fn (Table $table, int $index): TableLine => new TableLine(
                $table->id,
                $index + 1,
                $table->seats,
                $night->occupancy($table->id),
                $table->game,
                null === $table->game ? null : $titles[$table->game],
                null === $table->leader ? null : $names[$table->leader],
                $meets ? self::seated($night, $table->id, $names) : [],
                $table->id === $own?->table,
                $own instanceof Registration && $own->isConfirmed() && $night->occupancy($table->id) + $own->places() <= $table->seats,
            ), $night->tables, array_keys($night->tables)),
            array_map(static fn (Tally $tally): CandidateLine => new CandidateLine(
                $tally->game,
                $titles[$tally->game],
                $tally->votes,
                $tally->percent,
                \in_array($tally->game, $result->leaders, true),
                $tally->game === ($night->ballots[$viewer] ?? null),
            ), $result->tallies),
            $result->votes,
            $result->outcome,
            $meets,
            $meets ? array_map(static fn (Registration $registration): MemberLine => new MemberLine(
                $registration->member,
                $names[$registration->member],
                $registration->guest,
                $registration->isConfirmed(),
                $registration->table,
            ), $night->registrations) : [],
        );
    }

    /**
     * The titles of the games; one the catalogue lost keeps its identifier.
     *
     * @param list<string> $games
     *
     * @return array<string, string>
     */
    public function titles(array $games): array
    {
        $games = array_values(array_unique($games));

        return [] === $games ? [] : $this->games->titles($games) + array_combine($games, $games);
    }

    /**
     * The names of the members as the viewer may read them; the same words for each one without a name to show.
     *
     * @param list<string> $members
     *
     * @return array<string, string>
     */
    public function names(array $members, string $viewer): array
    {
        $members = array_values(array_unique($members));

        return [] === $members ? [] : $this->directory->names($members, $viewer) + array_fill_keys($members, $this->translator->trans('member.unnamed', [], Checks::DOMAIN));
    }

    /**
     * @param list<string> $venues
     *
     * @return array<string, string>
     */
    private function venueNames(array $venues): array
    {
        $venues = array_values(array_unique($venues));

        return $this->venues->names($venues) + array_fill_keys($venues, $this->translator->trans('night.unnamed_venue', [], Checks::DOMAIN));
    }

    private function line(GameNight $night, string $viewer, string $host, string $venue): NightLine
    {
        $now = $this->clock->now();
        $waitlist = $night->waitlist();
        $rank = array_find_key($waitlist, static fn (Registration $registration): bool => $viewer === $registration->member);

        return new NightLine(
            $night->id,
            $night->startsAt,
            $night->endsAt,
            $venue,
            $host,
            $night->status,
            $night->capacity(),
            $night->confirmedPlaces(),
            \count($waitlist),
            NightStatus::Published === $night->status && $night->startsAt > $now,
            $night->startsAt <= $now,
            $night->endsAt <= $now,
            $night->registration($viewer),
            null === $rank ? null : $rank + 1,
            $this->reader->runs($night, $viewer),
        );
    }

    /**
     * @param array<string, string> $names
     *
     * @return list<string>
     */
    private static function seated(GameNight $night, string $table, array $names): array
    {
        return array_values(array_map(
            static fn (Registration $registration): string => $names[$registration->member],
            array_filter($night->registrations, static fn (Registration $registration): bool => $table === $registration->table),
        ));
    }
}
