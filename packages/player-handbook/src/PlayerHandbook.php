<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook;

use DateTimeImmutable;
use Tilttek\PlayerHandbook\Contract\HandbookStoreInterface;
use Tilttek\PlayerHandbook\Exception\HandbookConflict;
use Tilttek\PlayerHandbook\Exception\HandbookNotFound;
use Tilttek\PlayerHandbook\Exception\InvalidHandbook;
use Tilttek\PlayerHandbook\Internal\Guard;

/**
 * The handbooks of the campaigns: publishing an edition put together from the table's pieces, reading it as a player
 * may, and telling each player what changed since the edition they last read. Who may publish is the application's
 * to check: the library records who did.
 */
final readonly class PlayerHandbook
{
    public function __construct(
        private HandbookStoreInterface $store,
    ) {
    }

    /**
     * Publishes the next edition of the campaign's handbook.
     *
     * @param list<Section> $sections in reading order
     *
     * @throws InvalidHandbook  when a value is out of its shape, the edition is dated before the one in force, or the
     *                          handbook already has 10 000 editions
     * @throws HandbookConflict when the sections are the same as the edition in force's, or another edition was
     *                          published since it was read
     */
    public function publish(string $campaign, array $sections, string $by, DateTimeImmutable $at, ?string $note = null): Edition
    {
        $latest = $this->store->latest($campaign);
        $edition = new Edition($campaign, ($latest->number ?? 0) + 1, $sections, $by, $at, $note);

        if ($latest instanceof Edition) {
            if ($at < $latest->publishedAt) {
                throw InvalidHandbook::because(\sprintf('An edition is published after edition %d, never before it.', $latest->number));
            }

            if ($edition->hasSameSectionsAs($latest)) {
                throw HandbookConflict::because(\sprintf('Nothing changed since edition %d.', $latest->number));
            }
        }

        $this->store->saveEdition($edition);

        return $edition;
    }

    /**
     * The edition as the game master published it, hidden sections included: never show it to a player.
     *
     * @param int|null $number the latest edition when null
     *
     * @throws HandbookNotFound when the campaign has no handbook, or no edition has the number
     */
    public function edition(string $campaign, ?int $number = null): Edition
    {
        $edition = null === $number ? $this->store->latest($campaign) : $this->store->edition($campaign, $number);

        if ($edition instanceof Edition) {
            return $edition;
        }

        throw null === $number ? HandbookNotFound::forCampaign($campaign) : HandbookNotFound::forEdition($campaign, $number);
    }

    /**
     * The edition as the player reads it. Reading does not mark it read: the application calls markRead() once the
     * player has seen it.
     *
     * @param int|null $number the latest edition when null
     *
     * @throws HandbookNotFound when the campaign has no handbook, or no edition has the number
     * @throws InvalidHandbook  when the player's identifier is out of its shape
     */
    public function readFor(string $campaign, string $player, ?int $number = null): PlayerView
    {
        return $this->edition($campaign, $number)->viewFor($player);
    }

    /**
     * One section as the player reads it, for a link that leads straight to it. The audience is checked again each time
     * the link is followed, so that a link kept or passed on shows nothing once the section is hidden.
     *
     * @param int|null $number the latest edition when null
     *
     * @throws HandbookNotFound when the campaign has no handbook, no edition has the number, or the player reads no
     *                          section with the key: the refusal never tells that a hidden section exists
     * @throws InvalidHandbook  when the player's identifier is out of its shape
     */
    public function sectionFor(string $campaign, string $player, string $key, ?int $number = null): Section
    {
        return $this->readFor($campaign, $player, $number)->section($key) ?? throw HandbookNotFound::forSection($campaign);
    }

    /**
     * What changed for the player between an edition and the latest, among the sections they may read.
     *
     * @param int|null $since the last edition the player read when null; every section they read is added when they
     *                        read none
     *
     * @throws HandbookNotFound when the campaign has no handbook, or no edition has the number
     * @throws InvalidHandbook  when the player's identifier is out of its shape
     */
    public function changesFor(string $campaign, string $player, ?int $since = null): Changes
    {
        $latest = $this->readFor($campaign, $player);
        $since ??= $this->store->lastRead($campaign, $player);

        return Changes::between(null === $since ? null : $this->readFor($campaign, $player, $since), $latest);
    }

    /**
     * Records that the player read the edition; an older edition read again leaves the last read as it is.
     *
     * @throws HandbookNotFound when the campaign has no handbook, or no edition has the number
     * @throws InvalidHandbook  when the player's identifier is out of its shape
     */
    public function markRead(string $campaign, string $player, int $number): void
    {
        $this->edition($campaign, $number);
        Guard::identifier($player, 'a player');

        $this->store->saveLastRead($campaign, $player, max($number, $this->store->lastRead($campaign, $player) ?? $number));
    }

    /** The number of the last edition the player read, or null when they have read none. */
    public function lastRead(string $campaign, string $player): ?int
    {
        return $this->store->lastRead($campaign, $player);
    }

    /** Forgets what the player read, when they leave the campaign or ask for their data to be erased. */
    public function forget(string $campaign, string $player): void
    {
        $this->store->forgetReader($campaign, $player);
    }
}
