<?php

declare(strict_types=1);

namespace Tilttek\Journal;

use DateTimeImmutable;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Internal\Identifier;
use Tilttek\Journal\Internal\Text;

/**
 * An entry of a journal: what it tells (its genre) and of what (its subject), who wrote it, who reads it, its blocks in
 * their order, whether it is published and since when, and the version it is kept at.
 */
final readonly class Entry
{
    /** The most blocks an entry holds. */
    public const int MAX_BLOCKS = 200;

    /**
     * @param string      $journal the journal — for a campaign, the campaign of its knowledge — the entry belongs to
     * @param string      $author  the person who writes the entry
     * @param list<Block> $blocks
     * @param string|null $subject the session told, the character whose journal it is, the play remembered; a character
     *                             or a play entry names it
     *
     * @throws InvalidJournal when an identifier or the title is out of its shape, two blocks share an identifier, the
     *                        entry holds more than 200 blocks, its genre needs a subject it lacks, or its state and
     *                        publication time disagree
     */
    public function __construct(
        public string $id,
        public string $journal,
        public Genre $genre,
        public string $author,
        public string $title,
        public array $blocks = [],
        public Audience $audience = Audience::Everyone,
        public ?string $subject = null,
        public EntryState $state = EntryState::Draft,
        public ?DateTimeImmutable $publishedAt = null,
        public int $version = 0,
    ) {
        Identifier::check($id, 'an entry');
        Identifier::check($journal, 'a journal');
        Identifier::check($author, 'an author');
        Text::name($title, 'the title of an entry');

        if (null !== $subject) {
            Identifier::check($subject, 'the subject of an entry');
        } elseif ($genre->needsSubject()) {
            throw InvalidJournal::because(\sprintf('An entry of the genre %s names its subject.', $genre->value));
        }

        if (\count($blocks) > self::MAX_BLOCKS) {
            throw InvalidJournal::because(\sprintf('An entry holds %d blocks at most.', self::MAX_BLOCKS));
        }

        $ids = [];

        foreach ($blocks as $block) {
            if (isset($ids[$block->id])) {
                throw InvalidJournal::because(\sprintf('Two blocks of the entry share the identifier %s.', $block->id));
            }

            $ids[$block->id] = true;
        }

        if ((EntryState::Published === $state) !== ($publishedAt instanceof DateTimeImmutable)) {
            throw InvalidJournal::because('A published entry holds the time it was published, and a draft holds none.');
        }

        if ($version < 0) {
            throw InvalidJournal::because('The version of an entry is 0 or more.');
        }
    }

    /**
     * The same entry with the values given; a value left null is kept.
     *
     * @param list<Block>|null $blocks
     */
    public function with(
        ?string $title = null,
        ?array $blocks = null,
        ?Audience $audience = null,
        ?string $subject = null,
        ?int $version = null,
    ): self {
        return new self(
            $this->id,
            $this->journal,
            $this->genre,
            $this->author,
            $title ?? $this->title,
            $blocks ?? $this->blocks,
            $audience ?? $this->audience,
            $subject ?? $this->subject,
            $this->state,
            $this->publishedAt,
            $version ?? $this->version,
        );
    }

    /** The same entry published at the time given. */
    public function published(DateTimeImmutable $at): self
    {
        return new self($this->id, $this->journal, $this->genre, $this->author, $this->title, $this->blocks, $this->audience, $this->subject, EntryState::Published, $at, $this->version);
    }

    /** The same entry back to a draft. */
    public function withdrawn(): self
    {
        return new self($this->id, $this->journal, $this->genre, $this->author, $this->title, $this->blocks, $this->audience, $this->subject, EntryState::Draft, null, $this->version);
    }

    public function isPublished(): bool
    {
        return EntryState::Published === $this->state;
    }

    /** The block of the identifier, or null. */
    public function block(string $id): ?Block
    {
        return array_find($this->blocks, static fn (Block $block): bool => $block->id === $id);
    }

    /**
     * The blocks still proposed, which the writer accepts or rewrites before the entry is published.
     *
     * @return list<Block>
     */
    public function proposed(): array
    {
        return array_values(array_filter($this->blocks, static fn (Block $block): bool => BlockOrigin::Proposed === $block->origin));
    }
}
