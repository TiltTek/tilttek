<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook;

/**
 * What changed in the handbook for a player since an edition they read, computed on what they may read: a section
 * hidden from them in both editions never shows, even when it changed.
 */
final readonly class Changes
{
    /**
     * @param int|null     $since   the edition compared from; null for a player who has read none
     * @param list<Change> $changes the added and revised sections in reading order, then the removed ones
     */
    private function __construct(
        public ?int $since,
        public int $edition,
        public array $changes,
    ) {
    }

    /**
     * @param PlayerView|null $before null when the player has read no edition: every section they read is added
     */
    public static function between(?PlayerView $before, PlayerView $after): self
    {
        $changes = [];

        foreach ($after->sections as $section) {
            $previous = $before?->section($section->key);

            if (!$previous instanceof Section) {
                $changes[] = new Change(ChangeKind::Added, $section->key, $section->title);
            } elseif (!$previous->readsAs($section)) {
                $changes[] = new Change(ChangeKind::Revised, $section->key, $section->title);
            }
        }

        foreach ($before->sections ?? [] as $section) {
            if (!$after->section($section->key) instanceof Section) {
                $changes[] = new Change(ChangeKind::Removed, $section->key, $section->title);
            }
        }

        return new self($before?->edition, $after->edition, $changes);
    }

    public function isEmpty(): bool
    {
        return [] === $this->changes;
    }
}
