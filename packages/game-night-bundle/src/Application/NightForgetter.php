<?php

declare(strict_types=1);

namespace Tilttek\GameNightBundle\Application;

use Tilttek\GameNight\Contract\NightStore;
use Tilttek\GameNight\Exception\InvalidNight;
use Tilttek\GameNight\Exception\NightNotFound;
use Tilttek\GameNight\Exception\NightRefused;
use Tilttek\GameNight\GameNight;
use Tilttek\GameNight\GameNights;
use Tilttek\GameNight\Registration;
use Tilttek\GameNight\Table;
use Tilttek\GameNightBundle\Application\Contract\NightCatalog;

/**
 * Takes a member out of every night. A night still to come loses their sign-up as if they withdrew: the members waiting
 * get the places, and are told. A past or a cancelled one loses it in silence. The nights they host stay, under a host
 * who is nobody, and the tables they lead have no leader any more.
 */
final readonly class NightForgetter
{
    /** The host of a night whose own was forgotten: an identifier no account has. */
    public const string NOBODY = 'forgotten-host';

    private const int BATCH = 50;

    public function __construct(
        private GameNights $nights,
        private NightStore $store,
        private NightCatalog $catalog,
    ) {
    }

    /**
     * @return int the nights that named the member
     *
     * @throws InvalidNight when the member is not an identifier
     */
    public function forget(string $member): int
    {
        if (self::NOBODY === $member) {
            return 0;
        }

        $query = NightQuery::naming($member);
        $forgotten = 0;
        $passed = 0;

        while ([] !== $page = $this->catalog->page($query, $passed, self::BATCH)) {
            foreach ($page as $night) {
                // Once left, or removed meanwhile, a night is out of the query. One a database found under another case of
                // the identifier would come back for ever: it names somebody else, and is stepped over.
                if (!$this->names($night, $member)) {
                    ++$passed;

                    continue;
                }

                Attempts::run(function () use ($night, $member): void {
                    $this->leave($night->id, $member);
                });
                ++$forgotten;
            }
        }

        return $forgotten;
    }

    private function leave(string $id, string $member): void
    {
        try {
            $this->withdraw($id, $member);
            $night = $this->store->night($id);
        } catch (NightNotFound) {
            return;
        }

        if ($this->names($night, $member)) {
            $this->store->save($this->without($night, $member));
        }
    }

    private function withdraw(string $id, string $member): void
    {
        try {
            $this->nights->withdraw($id, $member);
        } catch (NightRefused) {
            // Not signed up, or the night has started or been cancelled: nobody takes a place there any more.
        }
    }

    private function names(GameNight $night, string $member): bool
    {
        return $member === $night->host
            || $night->registration($member) instanceof Registration
            || array_any($night->tables, static fn (Table $table): bool => $member === $table->leader);
    }

    private function without(GameNight $night, string $member): GameNight
    {
        $ballots = $night->ballots;
        unset($ballots[$member]);

        return new GameNight(
            $night->id,
            $night->startsAt,
            $night->endsAt,
            $night->venue,
            $member === $night->host ? self::NOBODY : $night->host,
            array_map(static fn (Table $table): Table => $member === $table->leader ? new Table($table->id, $table->seats, $table->game) : $table, $night->tables),
            $night->status,
            array_values(array_filter($night->registrations, static fn (Registration $registration): bool => $member !== $registration->member)),
            $night->candidates,
            $ballots,
            $night->version,
        );
    }
}
