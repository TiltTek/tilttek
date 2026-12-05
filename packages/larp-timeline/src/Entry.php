<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline;

use DateTimeInterface;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;

/**
 * One entry of the timeline: an event, on one world date, or a period between two bounds, at least one of them dated.
 * It has an identifier, a title, an audience — everyone unless told otherwise —, the real moment it is revealed to its
 * players if any, and up to 50 links to the plots, characters or pages it concerns. It is immutable: each `with…()`
 * gives a new entry.
 */
final readonly class Entry
{
    public const int MAX_LINKS = 50;

    /**
     * @param list<Link> $links
     */
    private function __construct(
        public string $id,
        public string $title,
        public Bound $start,
        public Bound $end,
        public Audience $audience,
        public ?RevealTime $revealAt,
        public array $links,
    ) {
    }

    /**
     * An event: the same world date at both bounds.
     *
     * @throws InvalidLarpTimeline when the identifier or the title is out of its shape
     */
    public static function event(string $id, string $title, WorldDate $date): self
    {
        return self::period($id, $title, Bound::known($date), Bound::known($date));
    }

    /**
     * A period: a start and an end, at least one of them dated.
     *
     * @throws InvalidLarpTimeline when the identifier or the title is out of its shape, or no bound is dated
     */
    public static function period(string $id, string $title, Bound $start, Bound $end): self
    {
        Text::identifier($id, 'An entry identifier');

        return new self($id, Text::title($title), $start, $end, Audience::everyone(), null, [])->withBounds($start, $end);
    }

    /**
     * An event when both bounds are the same known world date.
     */
    public function isEvent(): bool
    {
        return $this->start->isKnown() && $this->start->toString() === $this->end->toString();
    }

    /**
     * @throws InvalidLarpTimeline when the title is out of its shape
     */
    public function withTitle(string $title): self
    {
        return new self($this->id, Text::title($title), $this->start, $this->end, $this->audience, $this->revealAt, $this->links);
    }

    /**
     * @throws InvalidLarpTimeline when no bound is dated
     */
    public function withBounds(Bound $start, Bound $end): self
    {
        if (!$start->isKnown() && !$end->isKnown()) {
            throw InvalidLarpTimeline::because(\sprintf('Entry "%s" has at least one dated bound.', $this->id));
        }

        return new self($this->id, $this->title, $start, $end, $this->audience, $this->revealAt, $this->links);
    }

    /**
     * @throws InvalidLarpTimeline when no bound is dated
     */
    public function withStart(Bound $start): self
    {
        return $this->withBounds($start, $this->end);
    }

    /**
     * @throws InvalidLarpTimeline when no bound is dated
     */
    public function withEnd(Bound $end): self
    {
        return $this->withBounds($this->start, $end);
    }

    public function withAudience(Audience $audience): self
    {
        return new self($this->id, $this->title, $this->start, $this->end, $audience, $this->revealAt, $this->links);
    }

    /**
     * The entry revealed to its players at that moment, or as soon as it is in the timeline when null.
     */
    public function withRevealAt(?RevealTime $revealAt): self
    {
        return new self($this->id, $this->title, $this->start, $this->end, $this->audience, $revealAt, $this->links);
    }

    /**
     * @throws InvalidLarpTimeline when there are more than 50 links, or a link twice
     */
    public function withLinks(Link ...$links): self
    {
        $links = array_values($links);

        if (\count($links) > self::MAX_LINKS) {
            throw InvalidLarpTimeline::because(\sprintf('Entry "%s" has at most %d links; it is given %d.', $this->id, self::MAX_LINKS, \count($links)));
        }

        $seen = [];

        foreach ($links as $link) {
            $text = $link->toString();

            if (isset($seen[$text])) {
                throw InvalidLarpTimeline::because(\sprintf('Entry "%s" has each link once; "%s" is given twice.', $this->id, $text));
            }

            $seen[$text] = $text;
        }

        return new self($this->id, $this->title, $this->start, $this->end, $this->audience, $this->revealAt, $links);
    }

    public function isLinkedTo(Link $link): bool
    {
        return array_any($this->links, static fn (Link $mine): bool => $mine->kind === $link->kind && $mine->id === $link->id);
    }

    /**
     * Whether the viewer reads the entry at that moment: the team always, a player when the audience admits them and
     * the entry is revealed.
     */
    public function isSeenBy(Viewer $viewer, DateTimeInterface $at): bool
    {
        return $viewer->team || ($this->audience->admits($viewer) && (!$this->revealAt instanceof RevealTime || $this->revealAt->isDueAt($at)));
    }
}
