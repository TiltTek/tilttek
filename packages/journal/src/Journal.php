<?php

declare(strict_types=1);

namespace Tilttek\Journal;

use DateTimeImmutable;
use Tilttek\Journal\Contract\JournalObserverInterface;
use Tilttek\Journal\Contract\JournalStoreInterface;
use Tilttek\Journal\Contract\PageDirectoryInterface;
use Tilttek\Journal\Contract\SessionEventSourceInterface;
use Tilttek\Journal\Event\EntryChanged;
use Tilttek\Journal\Event\EntryDrafted;
use Tilttek\Journal\Event\EntryPublished;
use Tilttek\Journal\Event\EntryRemoved;
use Tilttek\Journal\Event\EntryWithdrawn;
use Tilttek\Journal\Event\JournalEventInterface;
use Tilttek\Journal\Exception\EntryNotFound;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Exception\JournalConflict;
use Tilttek\Journal\Exception\JournalRefused;
use Tilttek\Journal\Internal\Identifier;
use Tilttek\PlayerKnowledge\Exception\SecretNotFound;
use Tilttek\PlayerKnowledge\Knowledge;

/**
 * The journal of a campaign, of a solo game or of a table: entries of four genres — session summaries, a character's
 * journal, a solo game's journal, what a player remembers of a recorded play — written by hand or assembled from what
 * happened in a session, their blocks kept from readers outside their audience or behind secrets of the campaign's
 * knowledge, published once their writer reviewed them, and read by one reader at a time.
 *
 * Each change reads what it needs, checks it, keeps it and tells the observer once; a change that changes nothing keeps
 * and tells nothing. Who may write an entry — its author, the game master — is the application's to check before
 * calling. The service keeps no state between calls.
 */
final readonly class Journal
{
    /** The most entries a journal holds. */
    public const int MAX_ENTRIES = 10_000;

    /** The most events of a session assembled into one draft: one block each. */
    public const int MAX_EVENTS = Entry::MAX_BLOCKS;

    public function __construct(
        private JournalStoreInterface $store,
        private Knowledge $knowledge,
        private ?PageDirectoryInterface $pages = null,
        private ?SessionEventSourceInterface $events = null,
        private ?JournalObserverInterface $observer = null,
    ) {
    }

    /**
     * Drafts an entry without blocks.
     *
     * @param string|null $subject the session told, the character whose journal it is, the play remembered
     *
     * @throws InvalidJournal  when an identifier or the title is out of its shape, or the genre needs a subject
     * @throws JournalRefused  when the journal holds 10 000 entries already
     * @throws JournalConflict when an entry has the identifier
     */
    public function draft(string $id, string $journal, Genre $genre, string $author, string $title, ?string $subject = null, Audience $audience = Audience::Everyone): Entry
    {
        return $this->keepNew(new Entry($id, $journal, $genre, $author, $title, [], $audience, $subject));
    }

    /**
     * Drafts the summary of a session from what happened in it: one assembled block per event the writer may read, in the
     * order they happened, events of the same time in the order given. Nothing is published: the writer rewrites the
     * draft, then publishes it.
     *
     * @param Reader $writer who writes the summary, its author; an event is left out when the writer is not in its
     *                       audience, read for the event's own author, or does not know its secret: a block copied is
     *                       read as the writer's, so an event kept from the writer would reach them
     *
     * @throws InvalidJournal  when an identifier or the title is out of its shape
     * @throws JournalRefused  when no source of events is configured, the session holds more than 200 events, an
     *                         event is hidden behind a secret that is not one of the campaign, or the journal is full
     * @throws JournalConflict when an entry has the identifier
     */
    public function assemble(string $id, string $session, string $title, Reader $writer): Entry
    {
        Identifier::check($session, 'a session');

        if (!$this->events instanceof SessionEventSourceInterface) {
            throw JournalRefused::because('No source of session events is configured.');
        }

        $journal = $writer->journal();
        $events = $this->events->events($journal, $session);

        if (\count($events) > self::MAX_EVENTS) {
            throw JournalRefused::because(\sprintf('A draft assembles %d events at most.', self::MAX_EVENTS));
        }

        usort($events, static fn (SessionEvent $one, SessionEvent $other): int => $one->occurredAt <=> $other->occurredAt);
        $blocks = [];

        foreach ($events as $event) {
            if (!$writer->isIn($event->audience, $event->author) || !$writer->knows($event->secret)) {
                continue;
            }

            $this->checkSecret($journal, $event->secret);
            $blocks[] = new Block(
                \sprintf('event-%d', \count($blocks) + 1),
                $event->text,
                $event->kind,
                $event->audience,
                $event->secret,
                BlockOrigin::Assembled,
                $event->reference,
            );
        }

        return $this->keepNew(new Entry($id, $journal, Genre::Session, $writer->person, $title, $blocks, Audience::Everyone, $session));
    }

    /**
     * @throws EntryNotFound   when no entry has the identifier
     * @throws JournalConflict when the entry changed each time the store read it
     */
    public function entry(string $id): Entry
    {
        return $this->store->entry($id) ?? throw EntryNotFound::entry($id);
    }

    /**
     * The entries of the journal, in the order they were drafted, drafts and every block included: what an editor
     * works on.
     *
     * @return list<Entry>
     *
     * @throws JournalConflict when an entry changed each time the store read it
     */
    public function entries(string $journal): array
    {
        return $this->store->entries($journal);
    }

    /**
     * Retitles the entry, gives it another audience or another subject; a value left null is kept.
     *
     * @param int $version the version the change was made on
     *
     * @throws InvalidJournal  when the title or the subject is out of its shape
     * @throws EntryNotFound   when no entry has the identifier
     * @throws JournalConflict when the entry changed since the version
     */
    public function retitle(string $id, int $version, ?string $title = null, ?Audience $audience = null, ?string $subject = null): Entry
    {
        $entry = $this->current($id, $version);
        $changed = $entry->with(title: $title, audience: $audience, subject: $subject);

        if ($changed->title === $entry->title && $changed->audience === $entry->audience && $changed->subject === $entry->subject) {
            return $entry;
        }

        return $this->change($changed);
    }

    /**
     * Writes the blocks of the entry, in their order, in place of those it held; a published entry stays published.
     *
     * @param int         $version the version the blocks were written on
     * @param list<Block> $blocks
     *
     * @throws InvalidJournal  when two blocks share an identifier, or the entry would hold more than 200
     * @throws EntryNotFound   when no entry has the identifier
     * @throws JournalRefused  when a block is hidden behind a secret that is not one of the campaign, or a published
     *                         entry would hold a proposed block
     * @throws JournalConflict when the entry changed since the version
     */
    public function write(string $id, int $version, array $blocks): Entry
    {
        $entry = $this->current($id, $version);
        $changed = $entry->with(blocks: $blocks);

        if (\count($blocks) === \count($entry->blocks) && array_all($blocks, static fn (Block $block, int $at): bool => $block->equals($entry->blocks[$at]))) {
            return $entry;
        }

        foreach ($blocks as $block) {
            $this->checkSecret($entry->journal, $block->secret);
        }

        if ($changed->isPublished()) {
            $this->checkReviewed($changed);
        }

        return $this->change($changed);
    }

    /**
     * Accepts a proposed block as the writer's own; a block already written or assembled is kept as it is.
     *
     * @throws EntryNotFound   when no entry has the identifier
     * @throws JournalRefused  when the entry holds no block of the identifier
     * @throws JournalConflict when the entry changed since the version
     */
    public function accept(string $id, int $version, string $block): Entry
    {
        $entry = $this->current($id, $version);
        $held = $entry->block($block) ?? throw JournalRefused::because(\sprintf('The entry %s holds no block %s.', $id, $block));

        if (BlockOrigin::Proposed !== $held->origin) {
            return $entry;
        }

        return $this->change($entry->with(blocks: array_map(
            static fn (Block $kept): Block => $kept->id === $block ? $kept->accepted() : $kept,
            $entry->blocks,
        )));
    }

    /**
     * Publishes the entry to its audience; an entry published already is kept as it is, with its first time.
     *
     * @throws EntryNotFound   when no entry has the identifier
     * @throws JournalRefused  when the entry holds no block, or a block still proposed
     * @throws JournalConflict when the entry changed since the version
     */
    public function publish(string $id, int $version, DateTimeImmutable $at): Entry
    {
        $entry = $this->current($id, $version);

        if ($entry->isPublished()) {
            return $entry;
        }

        if ([] === $entry->blocks) {
            throw JournalRefused::because(\sprintf('The entry %s holds no block to publish.', $id));
        }

        $this->checkReviewed($entry);
        $kept = $this->store->save($entry->published($at));
        $this->tell(new EntryPublished($id, $entry->journal, $entry->genre, $entry->author));

        return $kept;
    }

    /**
     * Takes a published entry back to a draft; a draft is kept as it is.
     *
     * @throws EntryNotFound   when no entry has the identifier
     * @throws JournalConflict when the entry changed since the version
     */
    public function withdraw(string $id, int $version): Entry
    {
        $entry = $this->current($id, $version);

        if (!$entry->isPublished()) {
            return $entry;
        }

        $kept = $this->store->save($entry->withdrawn());
        $this->tell(new EntryWithdrawn($id, $entry->journal));

        return $kept;
    }

    /**
     * Erases the entry.
     *
     * @throws EntryNotFound   when no entry has the identifier
     * @throws JournalConflict when the entry changed since the version
     */
    public function remove(string $id, int $version): void
    {
        $entry = $this->current($id, $version);
        $this->store->delete($entry);
        $this->tell(new EntryRemoved($id, $entry->journal));
    }

    /**
     * The entry as the reader sees it: the blocks in the reader's audience whose secret the reader knows, each mention a
     * link to a page the reader sees, or plain text.
     *
     * @throws EntryNotFound   when no entry has the identifier, it belongs to another journal than the reader's, the
     *                         reader is not in its audience, or it is a draft the reader neither wrote nor runs
     * @throws JournalConflict when the entry changed each time the store read it
     */
    public function read(string $id, Reader $reader): EntryView
    {
        $entry = $this->store->entry($id);

        if (!$entry instanceof Entry || $entry->journal !== $reader->journal() || !$this->reads($reader, $entry)) {
            throw EntryNotFound::entry($id);
        }

        $blocks = $this->blocksFor($entry, $reader);

        return self::view($entry, $blocks, $this->targets($entry->journal, $blocks, $reader));
    }

    /**
     * The entries of the reader's journal the reader sees, in the order they were drafted: every genre, or one genre,
     * or one subject — the sessions told, the journal of one character. Also what a reader takes home as an export. The
     * directory is asked once for the names of every entry.
     *
     * @return list<EntryView>
     *
     * @throws JournalConflict when an entry changed each time the store read it
     */
    public function timeline(Reader $reader, ?Genre $genre = null, ?string $subject = null): array
    {
        $entries = [];
        $blocks = [];

        foreach ($this->store->entries($reader->journal()) as $entry) {
            if ((!$genre instanceof Genre || $entry->genre === $genre) && (null === $subject || $entry->subject === $subject) && $this->reads($reader, $entry)) {
                $entries[] = $entry;
                $blocks[] = $this->blocksFor($entry, $reader);
            }
        }

        $targets = $this->targets($reader->journal(), array_merge(...$blocks), $reader);

        return array_map(static fn (Entry $entry, array $seen): EntryView => self::view($entry, $seen, $targets), $entries, $blocks);
    }

    private function reads(Reader $reader, Entry $entry): bool
    {
        return $reader->isIn($entry->audience, $entry->author)
            && ($entry->isPublished() || $reader->isGameMaster() || $reader->person === $entry->author);
    }

    /**
     * The blocks of the entry the reader sees, in their order.
     *
     * @return list<Block>
     */
    private function blocksFor(Entry $entry, Reader $reader): array
    {
        return array_values(array_filter(
            $entry->blocks,
            static fn (Block $block): bool => $reader->isIn($block->audience, $entry->author) && $reader->knows($block->secret),
        ));
    }

    /**
     * The page of each name the blocks mention that the reader sees, asked of the directory once.
     *
     * @param list<Block> $blocks
     *
     * @return array<string, string>
     */
    private function targets(string $journal, array $blocks, Reader $reader): array
    {
        $names = [];

        foreach ($blocks as $block) {
            foreach ($block->mentionNames() as $name) {
                $names[$name] = $name;
            }
        }

        if ([] === $names || !$this->pages instanceof PageDirectoryInterface) {
            return [];
        }

        return $this->pages->resolve($journal, array_values($names), $reader->knowledge);
    }

    /**
     * @param list<Block>           $blocks  the blocks the reader sees
     * @param array<string, string> $targets the page of each name the reader sees
     */
    private static function view(Entry $entry, array $blocks, array $targets): EntryView
    {
        $views = [];

        foreach ($blocks as $block) {
            $segments = [];

            foreach ($block->parts() as $part) {
                if (\is_string($part)) {
                    $segments[] = Segment::text($part);

                    continue;
                }

                $page = $targets[$part->name] ?? null;
                $segments[] = null === $page ? Segment::text($part->label) : Segment::link($part->label, $page);
            }

            $views[] = new BlockView($block->id, $block->kind, $block->audience, $block->origin, $segments, $block->secret, $block->source);
        }

        return new EntryView($entry->id, $entry->journal, $entry->genre, $entry->author, $entry->title, $entry->audience, $entry->state, $views, $entry->subject, $entry->publishedAt);
    }

    /**
     * @throws JournalRefused  when the journal is full
     * @throws JournalConflict when an entry has the identifier
     */
    private function keepNew(Entry $entry): Entry
    {
        if ($this->store->countEntries($entry->journal) >= self::MAX_ENTRIES) {
            throw JournalRefused::because(\sprintf('The journal %s holds %d entries already.', $entry->journal, self::MAX_ENTRIES));
        }

        $kept = $this->store->save($entry);
        $this->tell(new EntryDrafted($entry->id, $entry->journal));

        return $kept;
    }

    /**
     * @throws EntryNotFound   when no entry has the identifier
     * @throws JournalConflict when the entry changed since the version
     */
    private function current(string $id, int $version): Entry
    {
        $entry = $this->entry($id);

        if ($entry->version !== $version) {
            throw JournalConflict::entry($id);
        }

        return $entry;
    }

    private function change(Entry $entry): Entry
    {
        $kept = $this->store->save($entry);
        $this->tell(new EntryChanged($entry->id, $entry->journal));

        return $kept;
    }

    /**
     * @throws JournalRefused when the entry holds a block still proposed
     */
    private function checkReviewed(Entry $entry): void
    {
        $proposed = $entry->proposed();

        if ([] !== $proposed) {
            throw JournalRefused::because(\sprintf('The block %s of the entry %s is proposed: its writer accepts or rewrites it first.', $proposed[0]->id, $entry->id));
        }
    }

    /**
     * @throws JournalRefused when the secret is not one of the campaign
     */
    private function checkSecret(string $journal, ?string $secret): void
    {
        if (null === $secret) {
            return;
        }

        try {
            $held = $this->knowledge->secret($secret);
        } catch (SecretNotFound) {
            $held = null;
        }

        if ($held?->campaign !== $journal) {
            throw JournalRefused::because(\sprintf('The secret %s is not one of the campaign %s.', $secret, $journal));
        }
    }

    private function tell(JournalEventInterface $event): void
    {
        $this->observer?->notify($event);
    }
}
