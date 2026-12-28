<?php

declare(strict_types=1);

namespace Tilttek\PlayLogBundle\Infrastructure\Http;

use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\PlayLog\Play;
use Tilttek\PlayLog\Seat;
use Tilttek\PlayLogBundle\Application\Contract\GameIndex;
use Tilttek\PlayLogBundle\Application\Contract\PlayerAccess;
use Tilttek\PlayLogBundle\Application\Contract\PlayerDirectory;
use Tilttek\PlayLogBundle\Infrastructure\Form\Checks;

/**
 * Puts the titles of the games and the names of the members in the plays, asked for once for a whole page.
 */
final readonly class PlayLines
{
    public function __construct(
        private GameIndex $games,
        private PlayerDirectory $directory,
        private PlayerAccess $access,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param list<Play> $plays  as the viewer reads them, through `Play::seenBy()`
     * @param string     $viewer the member who reads them
     *
     * @return list<PlayLine>
     */
    public function of(array $plays, string $viewer): array
    {
        $members = [];

        foreach ($plays as $play) {
            $members[$play->recordedBy] = $play->recordedBy;

            foreach ($play->seats as $seat) {
                if (null !== $seat->member) {
                    $members[$seat->member] = $seat->member;
                }
            }
        }

        $titles = $this->titles(array_map(static fn (Play $play): string => $play->game, $plays));
        $names = $this->names(array_values($members), $viewer);
        $groups = $this->access->groups($viewer);
        $guest = $this->word('seat.guest');

        return array_map(static fn (Play $play): PlayLine => new PlayLine(
            $play->id,
            $titles[$play->game],
            $play->result,
            $play->playedAt,
            $play->minutes,
            null === $play->group ? null : $groups[$play->group] ?? null,
            $play->place,
            array_map(static fn (Seat $seat): SeatLine => new SeatLine(
                null === $seat->member ? $guest : $names[$seat->member],
                $seat->score,
                $play->won($seat),
                $viewer === $seat->member,
                null !== $seat->member && !$seat->confirmed,
            ), $play->seats),
            $names[$play->recordedBy],
            $viewer === $play->recordedBy,
            $play->declinedBy($viewer),
            match (true) {
                null === $play->group => '',
                isset($groups[$play->group]) => $play->group,
                default => PlayLine::OTHER_GROUP,
            },
        ), $plays);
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
     * The names of the members; the same words for each one without a name to show.
     *
     * @param list<string> $members
     *
     * @return array<string, string>
     */
    public function names(array $members, string $viewer): array
    {
        return $this->known($members, $viewer) + array_fill_keys($members, $this->word('seat.unnamed'));
    }

    /**
     * The names of the members the viewer may read, without the others.
     *
     * @param list<string> $members
     *
     * @return array<string, string>
     */
    public function known(array $members, string $viewer): array
    {
        return [] === $members ? [] : array_intersect_key($this->directory->names($members, $viewer), array_flip($members));
    }

    private function word(string $id): string
    {
        return $this->translator->trans($id, [], Checks::DOMAIN);
    }
}
