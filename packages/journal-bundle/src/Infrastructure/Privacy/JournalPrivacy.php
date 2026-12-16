<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Infrastructure\Privacy;

use DateTimeInterface;
use Override;
use Phil\PrivacyBundle\Application\Contract\PersonalDataEraser;
use Phil\PrivacyBundle\Application\Contract\PersonalDataExporter;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Domain\Subject\ErasureReport;
use Phil\PrivacyBundle\Domain\Subject\ModuleName;
use Tilttek\Journal\Block;
use Tilttek\Journal\Contract\JournalObserverInterface;
use Tilttek\Journal\Entry;
use Tilttek\Journal\Event\EntryRemoved;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;

/**
 * The journal's part of an access or erasure request of `phil/privacy-bundle`. The data subject is a member, the author
 * of entries under the kind the configuration names (`member` by default): `member:` followed by the subject's
 * identifier. `doc/privacy.md` gives the reason of each choice:
 *
 * - the export lists every entry the member wrote, in every journal, drafts included, without the blocks behind a
 *   secret: the bundle does not know what the member knows, and another writer — the game master — may hide a block
 *   from the author of its entry;
 * - the erasure deletes those entries and their blocks, each told to the observer as removed; with `keep`, the
 *   published session summaries every reader sees stay as the table's story, under one pseudonym for the erasure,
 *   without the blocks only their author read.
 *
 * The report is the same for an erasure sent again, which finds nothing more to erase.
 */
final readonly class JournalPrivacy implements PersonalDataExporter, PersonalDataEraser
{
    public const string MODULE = 'tilttek_journal';

    /** The prefix of a pseudonym, followed by 16 random hexadecimal digits. */
    public const string PSEUDONYM_PREFIX = 'erased:';

    /** How many entries the export reads at a time. */
    public const int PAGE = 500;

    public function __construct(
        private DbalJournalStore $store,
        private string $memberKind,
        private bool $keepSessionSummaries = false,
        private ?JournalObserverInterface $observer = null,
    ) {
    }

    #[Override]
    public function module(): ModuleName
    {
        return ModuleName::fromString(self::MODULE);
    }

    /**
     * @return array{}|array{entries: non-empty-list<array{id: string, journal: string, genre: string, title: string, subject: ?string, audience: string, state: string, published_at: ?string, blocks: list<array{id: string, text: string, kind: string, audience: string, origin: string, source: ?string}>}>}
     */
    #[Override]
    public function export(DataSubject $subject): array
    {
        $entries = [];
        $after = 0;

        do {
            $page = $this->store->authoredBy($this->author($subject), $after, self::PAGE);

            foreach ($page as $sequence => $entry) {
                $entries[] = $this->entry($entry);
                $after = $sequence;
            }
        } while (self::PAGE === \count($page));

        return [] === $entries ? [] : ['entries' => $entries];
    }

    #[Override]
    public function erase(DataSubject $subject): ErasureReport
    {
        $pseudonym = $this->keepSessionSummaries ? self::PSEUDONYM_PREFIX.sodium_bin2hex(random_bytes(8)) : null;

        foreach ($this->store->eraseAuthor($this->author($subject), $pseudonym) as $erased) {
            $this->observer?->notify(new EntryRemoved($erased['entry'], $erased['journal']));
        }

        $effects = [
            JournalTables::ENTRIES => ErasureEffect::Deleted,
            JournalTables::BLOCKS => ErasureEffect::Deleted,
        ];

        if ($this->keepSessionSummaries) {
            $effects[JournalTables::ENTRIES.'.author'] = ErasureEffect::Pseudonymised;
        }

        return ErasureReport::of(self::MODULE, $effects);
    }

    private function author(DataSubject $subject): string
    {
        return $this->memberKind.':'.$subject->value;
    }

    /**
     * @return array{id: string, journal: string, genre: string, title: string, subject: ?string, audience: string, state: string, published_at: ?string, blocks: list<array{id: string, text: string, kind: string, audience: string, origin: string, source: ?string}>}
     */
    private function entry(Entry $entry): array
    {
        return [
            'id' => $entry->id,
            'journal' => $entry->journal,
            'genre' => $entry->genre->value,
            'title' => $entry->title,
            'subject' => $entry->subject,
            'audience' => $entry->audience->value,
            'state' => $entry->state->value,
            'published_at' => $entry->publishedAt?->format(DateTimeInterface::RFC3339_EXTENDED),
            'blocks' => array_map(static fn (Block $block): array => [
                'id' => $block->id,
                'text' => $block->text,
                'kind' => $block->kind->value,
                'audience' => $block->audience->value,
                'origin' => $block->origin->value,
                'source' => $block->source,
            ], array_values(array_filter($entry->blocks, static fn (Block $block): bool => null === $block->secret))),
        ];
    }
}
