<?php

declare(strict_types=1);

namespace Tilttek\GameShelfBundle\Infrastructure\Http;

use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\GameShelf\Copy;
use Tilttek\GameShelf\Note;
use Tilttek\GameShelf\Wish;
use Tilttek\GameShelfBundle\Application\Contract\GameIndex;
use Tilttek\GameShelfBundle\Application\Contract\MemberDirectory;
use Tilttek\GameShelfBundle\Application\OpenGames;
use Tilttek\GameShelfBundle\Infrastructure\Form\Checks;

/**
 * What the pages show of a shelf, one page of a list at a time, with the titles of its games read at once.
 *
 * @internal
 */
final readonly class ShelfLines
{
    public function __construct(
        private GameIndex $index,
        private OpenGames $open,
        private MemberDirectory $directory,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param list<Copy> $copies
     * @param bool       $own    whether the member reads their own shelf: a game the catalogue hides is named to them only
     *
     * @return list<CopyLine>
     */
    public function copies(array $copies, Paging $paging, bool $own): array
    {
        $shown = \array_slice($copies, $paging->offset(), $paging->size);
        $titles = $this->titles(array_map(static fn (Copy $copy): string => $copy->game, $shown), $own);

        return array_map(static fn (Copy $copy): CopyLine => new CopyLine($copy, $titles[$copy->game]), $shown);
    }

    /**
     * @param list<Wish> $wishes in the order of the wishlist
     *
     * @return list<WishLine>
     */
    public function wishes(array $wishes, Paging $paging, bool $own): array
    {
        $shown = \array_slice($wishes, $paging->offset(), $paging->size);
        $titles = $this->titles(array_map(static fn (Wish $wish): string => $wish->game, $shown), $own);
        $lines = [];

        foreach ($shown as $index => $wish) {
            $rank = $paging->offset() + $index;
            $before = $wishes[$rank - 1] ?? null;
            $after = $wishes[$rank + 1] ?? null;
            $lines[] = new WishLine(
                $wish,
                $titles[$wish->game],
                !$before instanceof Wish || $before->level !== $wish->level,
                !$after instanceof Wish || $after->level !== $wish->level,
            );
        }

        return $lines;
    }

    /**
     * @param list<Note> $notes
     *
     * @return list<NoteLine>
     */
    public function notes(array $notes, Paging $paging): array
    {
        $shown = \array_slice($notes, $paging->offset(), $paging->size);
        $titles = $this->titles(array_map(static fn (Note $note): string => $note->game, $shown), true);

        return array_map(static fn (Note $note): NoteLine => new NoteLine($note, $titles[$note->game]), $shown);
    }

    /**
     * The title of each game, or words that say it is no longer listed.
     *
     * @param list<string> $games
     *
     * @return array<string, string>
     */
    public function titles(array $games, bool $own): array
    {
        $games = array_values(array_unique($games));
        $named = $own ? $games : $this->open->among($games);
        $titles = [] === $named ? [] : $this->index->titles($named);
        $unnamed = $this->translator->trans('game.unnamed', [], Checks::DOMAIN);
        $all = [];

        foreach ($games as $game) {
            $all[$game] = $titles[$game] ?? $unnamed;
        }

        return $all;
    }

    /**
     * @param ?string $viewer the member who reads, or null for a visitor
     */
    public function name(?string $viewer, string $member): string
    {
        return $this->directory->names($viewer, [$member])[$member] ?? $this->translator->trans('member.unnamed', [], Checks::DOMAIN);
    }
}
