<?php

declare(strict_types=1);

namespace Tilttek\JournalBundle\Tests\Unit\Infrastructure;

use DateTimeImmutable;
use Doctrine\DBAL\Connection;
use Override;
use Phil\PrivacyBundle\Domain\Retention\ErasureEffect;
use Phil\PrivacyBundle\Domain\Subject\DataSubject;
use Phil\PrivacyBundle\Infrastructure\Testing\AssertsRawErasure;
use Phil\PrivacyBundle\Infrastructure\Testing\PersonalColumns;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Journal\Audience;
use Tilttek\Journal\Block;
use Tilttek\Journal\BlockKind;
use Tilttek\Journal\BlockOrigin;
use Tilttek\Journal\Entry;
use Tilttek\Journal\EntryState;
use Tilttek\Journal\Event\EntryRemoved;
use Tilttek\Journal\Genre;
use Tilttek\JournalBundle\Infrastructure\Doctrine\DbalJournalStore;
use Tilttek\JournalBundle\Infrastructure\Doctrine\JournalTables;
use Tilttek\JournalBundle\Infrastructure\Privacy\JournalPrivacy;
use Tilttek\JournalBundle\Tests\Unit\Fixture\Database;
use Tilttek\JournalBundle\Tests\Unit\Fixture\Recorder;

#[CoversClass(JournalPrivacy::class)]
final class JournalPrivacyTest extends TestCase
{
    use AssertsRawErasure;

    private Connection $connection;

    private DbalJournalStore $store;

    #[Override]
    protected function setUp(): void
    {
        $this->connection = Database::connection();
        $this->store = new DbalJournalStore($this->connection);
        $at = new DateTimeImmutable('2026-12-01T20:00:00.5Z');
        $this->store->save(new Entry('summary', 'c1', Genre::Session, 'user:44', 'Session 1', [
            new Block('b1', 'The siege.'),
            new Block('b2', 'The duke is a ghoul.', BlockKind::Roll, Audience::GameMaster, 'duke', BlockOrigin::Written, 'roll-1'),
            new Block('b3', 'Rolled for the gate.', BlockKind::Roll, Audience::Author, null, BlockOrigin::Assembled, 'roll-2'),
        ], Audience::Everyone, 's1', EntryState::Published, $at));
        $this->store->save(new Entry('diary', 'c2', Genre::Character, 'user:44', 'Mira', [new Block('b1', 'Dear diary')], Audience::Author, 'mira'));
        $this->store->save(new Entry('theirs', 'c1', Genre::Session, 'user:45', 'Session 2', [new Block('b1', 'The duel.')], Audience::Everyone, 's2'));
        $this->store->save(new Entry('member', 'c1', Genre::Solo, 'member:44', 'Same number, another kind'));
    }

    public function testTheExportListsEveryEntryTheMemberWroteUnderTheKindConfigured(): void
    {
        $privacy = new JournalPrivacy($this->store, 'user');

        self::assertSame('tilttek_journal', $privacy->module()->value);
        self::assertSame(['entries' => [
            [
                'id' => 'summary',
                'journal' => 'c1',
                'genre' => 'session',
                'title' => 'Session 1',
                'subject' => 's1',
                'audience' => 'everyone',
                'state' => 'published',
                'published_at' => '2026-12-01T20:00:00.500+00:00',
                'blocks' => [
                    ['id' => 'b1', 'text' => 'The siege.', 'kind' => 'text', 'audience' => 'everyone', 'origin' => 'written', 'source' => null],
                    ['id' => 'b3', 'text' => 'Rolled for the gate.', 'kind' => 'roll', 'audience' => 'author', 'origin' => 'assembled', 'source' => 'roll-2'],
                ],
            ],
            [
                'id' => 'diary',
                'journal' => 'c2',
                'genre' => 'character',
                'title' => 'Mira',
                'subject' => 'mira',
                'audience' => 'author',
                'state' => 'draft',
                'published_at' => null,
                'blocks' => [
                    ['id' => 'b1', 'text' => 'Dear diary', 'kind' => 'text', 'audience' => 'everyone', 'origin' => 'written', 'source' => null],
                ],
            ],
        ]], $privacy->export(DataSubject::fromString('44')));
        self::assertSame([], $privacy->export(DataSubject::fromString('46')));
    }

    public function testTheExportLeavesOutEveryBlockBehindASecretWithItsSource(): void
    {
        $export = json_encode(new JournalPrivacy($this->store, 'user')->export(DataSubject::fromString('44')), \JSON_THROW_ON_ERROR);

        self::assertStringNotContainsString('ghoul', $export);
        self::assertStringNotContainsString('duke', $export);
        self::assertStringNotContainsString('roll-1', $export);
    }

    public function testTheExportReadsEveryPage(): void
    {
        for ($i = 1; $i <= JournalPrivacy::PAGE; ++$i) {
            $this->store->save(new Entry('more-'.$i, 'c3', Genre::Solo, 'user:44', 'More'));
        }

        $entries = new JournalPrivacy($this->store, 'user')->export(DataSubject::fromString('44'))['entries'] ?? [];

        self::assertSame(500, JournalPrivacy::PAGE, 'The export reads 500 entries at a time.');
        self::assertCount(JournalPrivacy::PAGE + 2, $entries);
        self::assertSame('more-500', $entries[JournalPrivacy::PAGE + 1]['id']);
    }

    public function testTheErasureLeavesNothingOfTheMemberAndTellsEachEntryRemoved(): void
    {
        $observer = new Recorder();
        $privacy = new JournalPrivacy($this->store, 'user', false, $observer);

        $report = self::assertErasureLeavesNoPersonalValue(
            $this->connection,
            $privacy,
            DataSubject::fromString('44'),
            PersonalColumns::named(JournalTables::ENTRIES, JournalTables::ENTRIES, ['author', 'title', 'subject'], ['author' => 'user:44']),
        );

        self::assertSame([JournalTables::ENTRIES => ErasureEffect::Deleted, JournalTables::BLOCKS => ErasureEffect::Deleted], $report->effects);
        self::assertSame('tilttek_journal', $report->module->value);
        self::assertEquals([new EntryRemoved('summary', 'c1'), new EntryRemoved('diary', 'c2')], $observer->events);
        self::assertSame(['theirs', 'member'], $this->connection->fetchFirstColumn('SELECT id FROM '.JournalTables::ENTRIES.' ORDER BY seq'));
        self::assertSame(['theirs'], $this->connection->fetchFirstColumn('SELECT entry_id FROM '.JournalTables::BLOCKS));
        self::assertEquals($report, $privacy->erase(DataSubject::fromString('44')), 'An erasure sent again reports the same.');
        self::assertCount(2, $observer->events);
    }

    public function testTheSessionSummariesAreErasedUnlessKeptIsSaid(): void
    {
        $report = new JournalPrivacy($this->store, 'user')->erase(DataSubject::fromString('44'));

        self::assertSame([JournalTables::ENTRIES => ErasureEffect::Deleted, JournalTables::BLOCKS => ErasureEffect::Deleted], $report->effects);
        self::assertNull($this->store->entry('summary'));
    }

    public function testKeptSessionSummariesStayUnderOnePseudonymWithoutTheirAuthorsOwnBlocks(): void
    {
        $observer = new Recorder();
        $privacy = new JournalPrivacy($this->store, 'user', true, $observer);

        $report = self::assertErasureLeavesNoPersonalValue(
            $this->connection,
            $privacy,
            DataSubject::fromString('44'),
            PersonalColumns::named(JournalTables::ENTRIES, JournalTables::ENTRIES, ['author'], ['author' => 'user:44']),
        );

        self::assertSame([
            JournalTables::ENTRIES => ErasureEffect::Deleted,
            JournalTables::BLOCKS => ErasureEffect::Deleted,
            JournalTables::ENTRIES.'.author' => ErasureEffect::Pseudonymised,
        ], $report->effects);
        self::assertEquals([new EntryRemoved('diary', 'c2')], $observer->events);
        $summary = $this->store->entry('summary');
        self::assertNotNull($summary);
        self::assertMatchesRegularExpression('/^erased:[0-9a-f]{16}$/D', $summary->author);
        self::assertSame(['b1', 'b2'], array_map(static fn (Block $block): string => $block->id, $summary->blocks));
        self::assertEquals($report, $privacy->erase(DataSubject::fromString('44')));
        self::assertSame($summary->author, $this->store->entry('summary')?->author, 'Erased again, the pseudonym stays.');
    }

    public function testEachErasureDrawsAnotherPseudonym(): void
    {
        $this->store->save(new Entry('second', 'c1', Genre::Session, 'user:45', 'Session 3', [], Audience::Everyone, 's3', EntryState::Published, new DateTimeImmutable('2026-12-01T21:00:00Z')));
        $privacy = new JournalPrivacy($this->store, 'user', true);

        $privacy->erase(DataSubject::fromString('44'));
        $privacy->erase(DataSubject::fromString('45'));

        self::assertNotSame($this->store->entry('summary')?->author, $this->store->entry('second')?->author);
    }
}
