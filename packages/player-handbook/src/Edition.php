<?php

declare(strict_types=1);

namespace Tilttek\PlayerHandbook;

use DateTimeImmutable;
use Tilttek\PlayerHandbook\Exception\InvalidHandbook;
use Tilttek\PlayerHandbook\Internal\Guard;

/**
 * An edition of a campaign's handbook, as the game master published it: every section, the hidden ones included.
 * Published editions never change; the next one is numbered after it.
 */
final readonly class Edition
{
    public const int MAX_NUMBER = 10_000;

    public const int MAX_SECTIONS = 200;

    public const int MAX_NOTE_BYTES = 2_000;

    /**
     * @param list<Section> $sections in reading order
     * @param string|null   $note     the game master's own note on the edition, never shown to the players
     *
     * @throws InvalidHandbook when a value is out of its shape, or two sections have the same key
     */
    public function __construct(
        public string $campaign,
        public int $number,
        public array $sections,
        public string $publishedBy,
        public DateTimeImmutable $publishedAt,
        public ?string $note = null,
    ) {
        Guard::identifier($campaign, 'a campaign');
        Guard::range($number, 1, self::MAX_NUMBER, 'The number of an edition');
        Guard::range(\count($sections), 1, self::MAX_SECTIONS, 'The sections of an edition');
        Guard::identifier($publishedBy, 'a publisher');

        if (null !== $note) {
            Guard::text($note, self::MAX_NOTE_BYTES, 'The note of an edition');
        }

        $keys = array_map(static fn (Section $section): string => $section->key, $sections);

        if (\count(array_unique($keys)) !== \count($keys)) {
            throw InvalidHandbook::because('Each section of an edition has its own key.');
        }
    }

    public function section(string $key): ?Section
    {
        foreach ($this->sections as $section) {
            if ($section->key === $key) {
                return $section;
            }
        }

        return null;
    }

    /** Whether both hold the same sections in the same order, each read by the same players. */
    public function hasSameSectionsAs(self $other): bool
    {
        if (\count($this->sections) !== \count($other->sections)) {
            return false;
        }

        return array_all($this->sections, static fn (Section $section, int $i): bool => $section->isSameAs($other->sections[$i]));
    }

    /** The edition as the player reads it: the sections their audience includes, nothing of the others. */
    public function viewFor(string $player): PlayerView
    {
        $sections = array_filter($this->sections, static fn (Section $section): bool => $section->audience->includes($player));

        return new PlayerView($this->campaign, $this->number, $this->publishedAt, Guard::identifier($player, 'a player'), array_values($sections));
    }
}
