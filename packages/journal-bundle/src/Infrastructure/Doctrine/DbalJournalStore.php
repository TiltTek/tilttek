<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Infrastructure\Doctrine;

use Closure;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\RetryableException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Override;
use Tilttek\Journal\Audience;
use Tilttek\Journal\Block;
use Tilttek\Journal\BlockKind;
use Tilttek\Journal\BlockOrigin;
use Tilttek\Journal\Contract\JournalStoreInterface;
use Tilttek\Journal\Entry;
use Tilttek\Journal\EntryState;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Exception\JournalConflict;
use Tilttek\Journal\Genre;

/**
 * The entries in `tilttek_journal_entry` and their blocks in `tilttek_journal_block`, through a DBAL connection. A new
 * entry is inserted, and a second one of the same identifier meets the unique index; a known one is updated where it is
 * still at the version it was read at, the version compared in the `UPDATE` itself, its blocks written again in the
 * same transaction. A writer that finds another version, an identifier taken, a deadlock or a lock held too long writes
 * nothing and throws `JournalConflict`, which the application answers by reading the entry again.
 *
 * A journal's entries are read in two queries, its entries then all their blocks, whatever their number; an entry in
 * two. Without a snapshot the host's connection gives, the second may see a change the first did not: each block row
 * carries the sequence and version of its entry, read in the same query, and a read whose blocks belong to another
 * version than their entry's row is made again, three times at most, then refused with `JournalConflict` — an entry's
 * audience must never be read from one version and its blocks from the next. The store keeps nothing between two
 * calls: one instance serves every request of a worker.
 */
final readonly class DbalJournalStore implements JournalStoreInterface
{
    /** How a publication time is written: in UTC to the microsecond, sorted as text. */
    public const string TIME_FORMAT = 'Y-m-d\TH:i:s.up';

    private const string ENTRY_COLUMNS = 'seq, id, journal, genre, author, title, audience, subject, state, published_at, version';

    /** How many times a read is made before its blocks and entries are found at the same version. */
    public const int READS = 3;

    /**
     * MySQL's `utf8mb4_bin` ignores the spaces that end a text: without the lengths, `member:ann ` would equal `member:ann`.
     */
    private const string OF_AUTHOR = 'author = ? AND LENGTH(author) = LENGTH(?)';

    private const string BLOCK_COLUMNS = 'b.entry_id, b.block_id, b.body, b.kind, b.audience, b.secret, b.origin, b.source, e.seq AS entry_seq, e.version AS entry_version';

    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Override]
    public function entry(string $id): ?Entry
    {
        $entries = $this->settled(
            \sprintf('The entry %s', $id),
            fn (): array => $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE id = ?', self::ENTRY_COLUMNS, JournalTables::ENTRIES), [$id]),
            fn (): array => $this->connection->fetchAllAssociative(
                \sprintf('SELECT %s FROM %s b INNER JOIN %s e ON e.id = b.entry_id WHERE b.entry_id = ? ORDER BY b.position', self::BLOCK_COLUMNS, JournalTables::BLOCKS, JournalTables::ENTRIES),
                [$id],
            ),
        );

        return array_first($entries);
    }

    #[Override]
    public function entries(string $journal): array
    {
        return array_values($this->settled(
            \sprintf('The journal %s', $journal),
            fn (): array => $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s WHERE journal = ? ORDER BY seq', self::ENTRY_COLUMNS, JournalTables::ENTRIES), [$journal]),
            fn (): array => $this->connection->fetchAllAssociative(\sprintf('SELECT %s FROM %s b INNER JOIN %s e ON e.id = b.entry_id WHERE e.journal = ? ORDER BY b.entry_id, b.position', self::BLOCK_COLUMNS, JournalTables::BLOCKS, JournalTables::ENTRIES), [$journal]),
        ));
    }

    #[Override]
    public function countEntries(string $journal): int
    {
        return Rows::integer($this->connection->fetchOne(\sprintf('SELECT COUNT(*) FROM %s WHERE journal = ?', JournalTables::ENTRIES), [$journal]));
    }

    #[Override]
    public function save(Entry $entry): Entry
    {
        try {
            $this->connection->transactional(static function (Connection $connection) use ($entry): void {
                if (0 === $entry->version) {
                    $connection->insert(JournalTables::ENTRIES, ['id' => $entry->id, 'journal' => $entry->journal, 'genre' => $entry->genre->value, 'author' => $entry->author, 'version' => 1] + self::values($entry));
                } else {
                    $changed = $connection->executeStatement(
                        \sprintf('UPDATE %s SET title = ?, audience = ?, subject = ?, state = ?, published_at = ?, version = version + 1 WHERE id = ? AND journal = ? AND version = ?', JournalTables::ENTRIES),
                        [...array_values(self::values($entry)), $entry->id, $entry->journal, $entry->version],
                    );

                    if (1 !== $changed) {
                        throw JournalConflict::entry($entry->id);
                    }

                    $connection->delete(JournalTables::BLOCKS, ['entry_id' => $entry->id]);
                }

                foreach ($entry->blocks as $position => $block) {
                    $connection->insert(JournalTables::BLOCKS, [
                        'entry_id' => $entry->id,
                        'position' => $position,
                        'block_id' => $block->id,
                        'body' => $block->text,
                        'kind' => $block->kind->value,
                        'audience' => $block->audience->value,
                        'secret' => $block->secret,
                        'origin' => $block->origin->value,
                        'source' => $block->source,
                    ]);
                }
            });
        } catch (UniqueConstraintViolationException|RetryableException) {
            throw JournalConflict::entry($entry->id);
        }

        return $entry->with(version: $entry->version + 1);
    }

    #[Override]
    public function delete(Entry $entry): void
    {
        $this->connection->transactional(static function (Connection $connection) use ($entry): void {
            if (1 !== $connection->delete(JournalTables::ENTRIES, ['id' => $entry->id, 'version' => $entry->version])) {
                throw JournalConflict::entry($entry->id);
            }

            $connection->delete(JournalTables::BLOCKS, ['entry_id' => $entry->id]);
        });
    }

    /**
     * The entries the author wrote, in every journal, in the order they were first kept: a page of them, after the
     * entry of the sequence given.
     *
     * @param int $after the sequence of the last entry of the previous page, 0 for the first page
     *
     * @return array<int, Entry> by sequence
     */
    public function authoredBy(string $author, int $after, int $limit = 500): array
    {
        return $this->settled(
            \sprintf('The entries of %s', $author),
            fn (): array => $this->connection->fetchAllAssociative(
                \sprintf('SELECT %s FROM %s WHERE %s AND seq > ? ORDER BY seq LIMIT %d', self::ENTRY_COLUMNS, JournalTables::ENTRIES, self::OF_AUTHOR, max(1, $limit)),
                [$author, $author, $after],
            ),
            fn (array $rows): array => $this->connection->fetchAllAssociative(
                \sprintf('SELECT %s FROM %s b INNER JOIN %s e ON e.id = b.entry_id WHERE e.author = ? AND LENGTH(e.author) = LENGTH(?) AND e.seq > ? AND e.seq <= ? ORDER BY b.entry_id, b.position', self::BLOCK_COLUMNS, JournalTables::BLOCKS, JournalTables::ENTRIES),
                [$author, $author, $after, Rows::integer(array_last($rows)['seq'])],
            ),
        );
    }

    /**
     * Erases what the author wrote, in one transaction: every entry of theirs, its blocks with it, except — when a
     * pseudonym is given — the published session summaries every reader sees, which are the table's story; those stay
     * under the pseudonym, at their next version, without the blocks only their author read.
     *
     * @return list<array{entry: string, journal: string}> the entries erased, in the order they were first kept
     *
     * @throws InvalidJournal when the pseudonym is the author
     */
    public function eraseAuthor(string $author, ?string $pseudonym = null): array
    {
        if ($author === $pseudonym) {
            throw InvalidJournal::because('An author is erased under a pseudonym of their own, not their identifier.');
        }

        return $this->connection->transactional(static function (Connection $connection) use ($author, $pseudonym): array {
            $kept = \sprintf("genre = '%s' AND state = '%s' AND audience = '%s'", Genre::Session->value, EntryState::Published->value, Audience::Everyone->value);
            $erased = \sprintf('%s%s', self::OF_AUTHOR, null === $pseudonym ? '' : \sprintf(' AND NOT (%s)', $kept));
            $rows = $connection->fetchAllAssociative(\sprintf('SELECT id, journal FROM %s WHERE %s ORDER BY seq', JournalTables::ENTRIES, $erased), [$author, $author]);
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE entry_id IN (SELECT id FROM %s WHERE %s)', JournalTables::BLOCKS, JournalTables::ENTRIES, $erased), [$author, $author]);
            $connection->executeStatement(\sprintf('DELETE FROM %s WHERE %s', JournalTables::ENTRIES, $erased), [$author, $author]);

            if (null !== $pseudonym) {
                $connection->executeStatement(
                    \sprintf("DELETE FROM %s WHERE audience = '%s' AND entry_id IN (SELECT id FROM %s WHERE %s)", JournalTables::BLOCKS, Audience::Author->value, JournalTables::ENTRIES, self::OF_AUTHOR),
                    [$author, $author],
                );
                $connection->executeStatement(\sprintf('UPDATE %s SET author = ?, version = version + 1 WHERE %s', JournalTables::ENTRIES, self::OF_AUTHOR), [$pseudonym, $author, $author]);
            }

            return array_map(static fn (array $row): array => ['entry' => Rows::text($row['id']), 'journal' => Rows::text($row['journal'])], $rows);
        });
    }

    /**
     * The entries the first query reads, with the blocks the second reads, once each block row was read at the sequence
     * and version of its entry's row; a block of an entry the first query did not read is left to `assemble()`.
     *
     * @param string                                                                    $what    what is read, for the conflict
     * @param Closure(): list<array<string, mixed>>                                     $entries
     * @param Closure(non-empty-list<array<string, mixed>>): list<array<string, mixed>> $blocks
     *
     * @return array<int, Entry> by sequence
     *
     * @throws JournalConflict when the blocks belong to another version than their entry at each of the reads
     */
    private function settled(string $what, Closure $entries, Closure $blocks): array
    {
        for ($read = 1;; ++$read) {
            $rows = $entries();

            if ([] === $rows) {
                return [];
            }

            $blockRows = $blocks($rows);

            if ($this->sameVersions($rows, $blockRows)) {
                return $this->assemble($rows, $blockRows);
            }

            if (self::READS === $read) {
                throw JournalConflict::unsettled($what);
            }
        }
    }

    /**
     * Whether each block row names its entry at the sequence and version the entry's row holds.
     *
     * @param list<array<string, mixed>> $rows
     * @param list<array<string, mixed>> $blockRows
     */
    private function sameVersions(array $rows, array $blockRows): bool
    {
        $versions = [];

        foreach ($rows as $row) {
            $versions[Rows::text($row['id'])] = [Rows::integer($row['seq']), Rows::integer($row['version'])];
        }

        foreach ($blockRows as $row) {
            $version = $versions[Rows::text($row['entry_id'])] ?? null;

            if (null !== $version && $version !== [Rows::integer($row['entry_seq']), Rows::integer($row['entry_version'])]) {
                return false;
            }
        }

        return true;
    }

    /**
     * The entries of their rows, each with the blocks of the rows that name it.
     *
     * @param list<array<string, mixed>> $rows      the entries, in their order
     * @param list<array<string, mixed>> $blockRows the blocks, by entry and position
     *
     * @return array<int, Entry> by sequence
     */
    private function assemble(array $rows, array $blockRows): array
    {
        $byEntry = [];

        foreach ($blockRows as $row) {
            $byEntry[Rows::text($row['entry_id'])][] = $this->block($row);
        }

        $entries = [];

        foreach ($rows as $row) {
            $entries[Rows::integer($row['seq'])] = $this->hydrate($row, $byEntry[Rows::text($row['id'])] ?? []);
        }

        return $entries;
    }

    /**
     * The columns an entry's change writes, in the order of the `UPDATE`.
     *
     * @return array{title: string, audience: string, subject: ?string, state: string, published_at: ?string}
     */
    private static function values(Entry $entry): array
    {
        return [
            'title' => $entry->title,
            'audience' => $entry->audience->value,
            'subject' => $entry->subject,
            'state' => $entry->state->value,
            'published_at' => $entry->publishedAt?->setTimezone(new DateTimeZone('UTC'))->format(self::TIME_FORMAT),
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @param list<Block>          $blocks
     */
    private function hydrate(array $row, array $blocks): Entry
    {
        return new Entry(
            Rows::text($row['id']),
            Rows::text($row['journal']),
            Genre::tryFrom(Rows::text($row['genre'])) ?? throw InvalidJournal::because('A row of the journal holds an unknown genre.'),
            Rows::text($row['author']),
            Rows::text($row['title']),
            $blocks,
            $this->audience($row['audience']),
            Rows::nullableText($row['subject']),
            EntryState::tryFrom(Rows::text($row['state'])) ?? throw InvalidJournal::because('A row of the journal holds an unknown state.'),
            $this->time(Rows::nullableText($row['published_at'])),
            Rows::integer($row['version']),
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function block(array $row): Block
    {
        return new Block(
            Rows::text($row['block_id']),
            Rows::text($row['body']),
            BlockKind::tryFrom(Rows::text($row['kind'])) ?? throw InvalidJournal::because('A row of the journal holds an unknown kind of block.'),
            $this->audience($row['audience']),
            Rows::nullableText($row['secret']),
            BlockOrigin::tryFrom(Rows::text($row['origin'])) ?? throw InvalidJournal::because('A row of the journal holds an unknown origin of block.'),
            Rows::nullableText($row['source']),
        );
    }

    private function audience(mixed $value): Audience
    {
        return Audience::tryFrom(Rows::text($value)) ?? throw InvalidJournal::because('A row of the journal holds an unknown audience.');
    }

    private function time(?string $value): ?DateTimeImmutable
    {
        if (null === $value) {
            return null;
        }

        $time = DateTimeImmutable::createFromFormat(self::TIME_FORMAT, $value);

        return false === $time ? throw InvalidJournal::because('A row of the journal holds a time out of its shape.') : $time;
    }
}
