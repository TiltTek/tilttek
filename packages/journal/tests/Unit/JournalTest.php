<?php

declare(strict_types=1);

namespace Tilttek\Journal\Tests\Unit;

use DateTimeImmutable;
use LogicException;
use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Journal\Audience;
use Tilttek\Journal\Block;
use Tilttek\Journal\BlockKind;
use Tilttek\Journal\BlockOrigin;
use Tilttek\Journal\BlockView;
use Tilttek\Journal\Contract\JournalStoreInterface;
use Tilttek\Journal\Contract\SessionEventSourceInterface;
use Tilttek\Journal\Entry;
use Tilttek\Journal\EntryState;
use Tilttek\Journal\EntryView;
use Tilttek\Journal\Event\EntryChanged;
use Tilttek\Journal\Event\EntryDrafted;
use Tilttek\Journal\Event\EntryPublished;
use Tilttek\Journal\Event\EntryRemoved;
use Tilttek\Journal\Event\EntryWithdrawn;
use Tilttek\Journal\Exception\EntryNotFound;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Exception\JournalConflict;
use Tilttek\Journal\Exception\JournalRefused;
use Tilttek\Journal\Genre;
use Tilttek\Journal\Journal;
use Tilttek\Journal\Reader;
use Tilttek\Journal\Segment;
use Tilttek\Journal\SessionEvent;
use Tilttek\Journal\Store\InMemoryJournalStore;
use Tilttek\Journal\Tests\Unit\Fixture\Directory;
use Tilttek\Journal\Tests\Unit\Fixture\Events;
use Tilttek\Journal\Tests\Unit\Fixture\Observed;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;

#[CoversClass(Journal::class)]
#[CoversClass(EntryNotFound::class)]
#[CoversClass(JournalConflict::class)]
#[CoversClass(JournalRefused::class)]
#[CoversClass(EntryDrafted::class)]
#[CoversClass(EntryChanged::class)]
#[CoversClass(EntryPublished::class)]
#[CoversClass(EntryWithdrawn::class)]
#[CoversClass(EntryRemoved::class)]
final class JournalTest extends TestCase
{
    private Observed $observed;

    private Directory $directory;

    private Events $events;

    private Journal $journal;

    private Reader $gm;

    private Reader $ana;

    private Reader $ben;

    private DateTimeImmutable $now;

    #[Override]
    protected function setUp(): void
    {
        $knowledge = new Knowledge(new InMemoryKnowledgeStore());
        $knowledge->record('duke-ghoul', 'c1', 'The duke is a ghoul');
        $knowledge->record('cult', 'c1', 'The cult exists');
        $knowledge->record('far', 'c2', 'A secret of another campaign');

        $store = new InMemoryJournalStore();
        $this->observed = new Observed();
        $this->directory = new Directory(['Duke Orlo' => ['duke', 'duke-ghoul'], 'The Inn' => ['inn', null]]);
        $this->events = new Events();
        $this->journal = new Journal($store, $knowledge, $this->directory, $this->events, $this->observed);
        $this->gm = new Reader('gm', new KnowledgeSnapshot('c1', true, []));
        $this->ana = new Reader('ana', new KnowledgeSnapshot('c1', false, ['duke-ghoul' => null]));
        $this->ben = new Reader('ben', new KnowledgeSnapshot('c1', false, []));
        $this->now = new DateTimeImmutable('2026-12-01T20:00:00+00:00');
    }

    public function testAnEntryIsDraftedWithoutBlocksAndTold(): void
    {
        $entry = $this->journal->draft('e1', 'c1', Genre::Character, 'ana', 'Day one', 'mira', Audience::GameMaster);

        self::assertSame(1, $entry->version);
        self::assertSame(Genre::Character, $entry->genre);
        self::assertSame('ana', $entry->author);
        self::assertSame('mira', $entry->subject);
        self::assertSame(Audience::GameMaster, $entry->audience);
        self::assertSame(EntryState::Draft, $entry->state);
        self::assertSame([], $entry->blocks);
        self::assertSame($entry, $this->journal->entry('e1'));
        self::assertEquals([new EntryDrafted('e1', 'c1')], $this->observed->events);
    }

    public function testAnEntryDefaultsToAnOpenEntryWithoutSubject(): void
    {
        $entry = $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');

        self::assertNull($entry->subject);
        self::assertSame(Audience::Everyone, $entry->audience);
    }

    public function testAnEntryOfAGenreThatNeedsASubjectIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->journal->draft('e1', 'c1', Genre::Play, 'ana', 'Game night');
    }

    public function testAnIdentifierTakenIsAConflict(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Solo, 'ana', 'Alone');

        $this->expectException(JournalConflict::class);
        $this->journal->draft('e1', 'c1', Genre::Solo, 'ana', 'Again');
    }

    public function testAFullJournalRefusesANewEntry(): void
    {
        $store = self::createStub(JournalStoreInterface::class);
        $store->method('countEntries')->willReturn(Journal::MAX_ENTRIES);
        $journal = new Journal($store, new Knowledge(new InMemoryKnowledgeStore()));

        $this->expectException(JournalRefused::class);
        $this->expectExceptionMessageIsOrContains('The journal c1 holds 10000 entries already.');
        $journal->draft('e1', 'c1', Genre::Solo, 'ana', 'Alone');
    }

    public function testAJournalOneBelowFullTakesANewEntry(): void
    {
        $store = self::createStub(JournalStoreInterface::class);
        $store->method('countEntries')->willReturn(Journal::MAX_ENTRIES - 1);
        $store->method('save')->willReturnArgument(0);
        $journal = new Journal($store, new Knowledge(new InMemoryKnowledgeStore()));

        self::assertSame('e1', $journal->draft('e1', 'c1', Genre::Solo, 'ana', 'Alone')->id);
    }

    public function testAnEntryNotThereIsNotFound(): void
    {
        $this->expectException(EntryNotFound::class);
        $this->expectExceptionMessageIsOrContains('No entry nope.');
        $this->journal->entry('nope');
    }

    public function testTheEntriesOfAJournalAreListedInOrder(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Solo, 'ana', 'One');
        $this->journal->draft('e2', 'c2', Genre::Solo, 'ana', 'Other');
        $this->journal->draft('e3', 'c1', Genre::Solo, 'ben', 'Three');

        self::assertSame(['e1', 'e3'], array_map(static fn (Entry $entry): string => $entry->id, $this->journal->entries('c1')));
    }

    public function testAnEntryIsRetitled(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->observed->clear();

        $entry = $this->journal->retitle('e1', 1, 'The siege', Audience::GameMaster, 's1');

        self::assertSame('The siege', $entry->title);
        self::assertSame(Audience::GameMaster, $entry->audience);
        self::assertSame('s1', $entry->subject);
        self::assertSame(2, $entry->version);
        self::assertEquals([new EntryChanged('e1', 'c1')], $this->observed->events);
    }

    public function testEachValueOfARetitleChangesTheEntryAlone(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');

        self::assertSame(2, $this->journal->retitle('e1', 1, title: 'Two')->version);
        self::assertSame(3, $this->journal->retitle('e1', 2, audience: Audience::Author)->version);
        self::assertSame(4, $this->journal->retitle('e1', 3, subject: 's1')->version);
    }

    public function testARetitleThatChangesNothingKeepsAndTellsNothing(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1', 's1');
        $this->observed->clear();

        $entry = $this->journal->retitle('e1', 1, 'Session 1', Audience::Everyone, 's1');

        self::assertSame(1, $entry->version);
        self::assertSame([], $this->observed->events);
    }

    public function testAChangeOnAnOldVersionIsAConflict(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');

        $this->expectException(JournalConflict::class);
        $this->expectExceptionMessageIsOrContains('The entry e1 changed since it was read.');
        $this->journal->retitle('e1', 2, 'Late');
    }

    public function testBlocksAreWrittenAndTold(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->observed->clear();
        $blocks = [new Block('b1', 'We met [[Duke Orlo]].'), new Block('b2', 'He is a ghoul.', secret: 'duke-ghoul')];

        $entry = $this->journal->write('e1', 1, $blocks);

        self::assertSame($blocks, $entry->blocks);
        self::assertSame(2, $entry->version);
        self::assertEquals([new EntryChanged('e1', 'c1')], $this->observed->events);
    }

    public function testWritingTheSameBlocksKeepsAndTellsNothing(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->journal->write('e1', 1, [new Block('b1', 'One'), new Block('b2', 'Two')]);

        $this->observed->clear();

        $entry = $this->journal->write('e1', 2, [new Block('b1', 'One'), new Block('b2', 'Two')]);

        self::assertSame(2, $entry->version);
        self::assertSame([], $this->observed->events);
    }

    public function testWritingFewerOrOtherBlocksChangesTheEntry(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->journal->write('e1', 1, [new Block('b1', 'One'), new Block('b2', 'Two')]);

        self::assertSame(3, $this->journal->write('e1', 2, [new Block('b1', 'One')])->version);
        self::assertSame(4, $this->journal->write('e1', 3, [new Block('b1', 'Uno')])->version);
        self::assertSame(5, $this->journal->write('e1', 4, [])->version);
    }

    public function testABlockBehindASecretOfAnotherCampaignIsRefused(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');

        $this->expectException(JournalRefused::class);
        $this->expectExceptionMessageIsOrContains('The secret far is not one of the campaign c1.');
        $this->journal->write('e1', 1, [new Block('b1', 'One'), new Block('b2', 'Far', secret: 'far')]);
    }

    public function testABlockBehindASecretNotRecordedIsRefused(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');

        $this->expectException(JournalRefused::class);
        $this->journal->write('e1', 1, [new Block('b1', 'Nope', secret: 'nope')]);
    }

    public function testAProposedBlockIsAcceptedAsTheWritersOwn(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->journal->write('e1', 1, [new Block('b1', 'Kept'), new Block('b2', 'Offered', origin: BlockOrigin::Proposed)]);

        $this->observed->clear();

        $entry = $this->journal->accept('e1', 2, 'b2');

        self::assertSame(BlockOrigin::Written, $entry->blocks[1]->origin);
        self::assertSame('Offered', $entry->blocks[1]->text);
        self::assertSame($entry->blocks[0], $this->journal->entry('e1')->blocks[0]);
        self::assertSame(3, $entry->version);
        self::assertEquals([new EntryChanged('e1', 'c1')], $this->observed->events);
    }

    public function testAcceptingABlockNotProposedKeepsAndTellsNothing(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->journal->write('e1', 1, [new Block('b1', 'Assembled', origin: BlockOrigin::Assembled)]);

        $this->observed->clear();

        $entry = $this->journal->accept('e1', 2, 'b1');

        self::assertSame(2, $entry->version);
        self::assertSame(BlockOrigin::Assembled, $entry->blocks[0]->origin);
        self::assertSame([], $this->observed->events);
    }

    public function testAcceptingABlockNotThereIsRefused(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');

        $this->expectException(JournalRefused::class);
        $this->expectExceptionMessageIsOrContains('The entry e1 holds no block b9.');
        $this->journal->accept('e1', 1, 'b9');
    }

    public function testAnEntryIsPublishedAndTold(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Character, 'ana', 'Day one', 'mira');
        $this->journal->write('e1', 1, [new Block('b1', 'Text', origin: BlockOrigin::Assembled)]);

        $this->observed->clear();

        $entry = $this->journal->publish('e1', 2, $this->now);

        self::assertSame(EntryState::Published, $entry->state);
        self::assertSame($this->now, $entry->publishedAt);
        self::assertSame(3, $entry->version);
        self::assertEquals([new EntryPublished('e1', 'c1', Genre::Character, 'ana')], $this->observed->events);
    }

    public function testPublishingAPublishedEntryKeepsItsFirstTime(): void
    {
        $this->publishedSession();
        $this->observed->clear();

        $entry = $this->journal->publish('e1', 3, new DateTimeImmutable('2026-12-02T20:00:00+00:00'));

        self::assertSame($this->now, $entry->publishedAt);
        self::assertSame(3, $entry->version);
        self::assertSame([], $this->observed->events);
    }

    public function testAnEntryWithoutBlocksIsNotPublished(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');

        $this->expectException(JournalRefused::class);
        $this->expectExceptionMessageIsOrContains('The entry e1 holds no block to publish.');
        $this->journal->publish('e1', 1, $this->now);
    }

    public function testAnEntryWithAProposedBlockIsNotPublished(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->journal->write('e1', 1, [new Block('b1', 'Mine'), new Block('b2', 'Offered', origin: BlockOrigin::Proposed), new Block('b3', 'Also', origin: BlockOrigin::Proposed)]);

        $this->expectException(JournalRefused::class);
        $this->expectExceptionMessageIsOrContains('The block b2 of the entry e1 is proposed: its writer accepts or rewrites it first.');
        $this->journal->publish('e1', 2, $this->now);
    }

    public function testAPublishedEntryCannotTakeAProposedBlock(): void
    {
        $this->publishedSession();

        $this->expectException(JournalRefused::class);
        $this->journal->write('e1', 3, [new Block('b1', 'Offered', origin: BlockOrigin::Proposed)]);
    }

    public function testADraftTakesAProposedBlock(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');

        $entry = $this->journal->write('e1', 1, [new Block('b1', 'Offered', origin: BlockOrigin::Proposed)]);

        self::assertCount(1, $entry->proposed());
    }

    public function testAPublishedEntryIsRewrittenAndStaysPublished(): void
    {
        $this->publishedSession();

        $entry = $this->journal->write('e1', 3, [new Block('b1', 'Corrected')]);

        self::assertTrue($entry->isPublished());
        self::assertSame($this->now, $entry->publishedAt);
    }

    public function testAPublishedEntryIsWithdrawnAndTold(): void
    {
        $this->publishedSession();
        $this->observed->clear();

        $entry = $this->journal->withdraw('e1', 3);

        self::assertSame(EntryState::Draft, $entry->state);
        self::assertNull($entry->publishedAt);
        self::assertSame(4, $entry->version);
        self::assertEquals([new EntryWithdrawn('e1', 'c1')], $this->observed->events);
    }

    public function testWithdrawingADraftKeepsAndTellsNothing(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->observed->clear();

        self::assertSame(1, $this->journal->withdraw('e1', 1)->version);
        self::assertSame([], $this->observed->events);
    }

    public function testAnEntryIsRemovedAndTold(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->observed->clear();

        $this->journal->remove('e1', 1);

        self::assertSame([], $this->journal->entries('c1'));
        self::assertEquals([new EntryRemoved('e1', 'c1')], $this->observed->events);
    }

    public function testRemovingAnOldVersionIsAConflict(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');

        $this->expectException(JournalConflict::class);
        $this->journal->remove('e1', 0);
    }

    public function testAPublishedEntryIsReadAsEachReaderSeesIt(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1', 's1');
        $this->journal->write('e1', 1, [
            new Block('b1', 'We met [[Duke Orlo|the duke]] at [[The Inn]], then [[Nowhere]].', BlockKind::Text),
            new Block('b2', 'He is a ghoul.', secret: 'duke-ghoul'),
            new Block('b3', 'The cult watches.', audience: Audience::GameMaster),
            new Block('b4', 'Only for me.', audience: Audience::Author),
        ]);
        $this->journal->publish('e1', 2, $this->now);

        $gm = $this->journal->read('e1', $this->gm);
        $ana = $this->journal->read('e1', $this->ana);
        $ben = $this->journal->read('e1', $this->ben);

        self::assertSame(['b1', 'b2', 'b3', 'b4'], $this->ids($gm));
        self::assertSame(['b1', 'b2'], $this->ids($ana));
        self::assertSame(['b1'], $this->ids($ben));
        self::assertEquals([
            Segment::text('We met '),
            Segment::link('the duke', 'duke'),
            Segment::text(' at '),
            Segment::link('The Inn', 'inn'),
            Segment::text(', then '),
            Segment::text('Nowhere'),
            Segment::text('.'),
        ], $ana->blocks[0]->segments);
        self::assertEquals(Segment::text('the duke'), $ben->blocks[0]->segments[1]);
        self::assertEquals(new EntryView('e1', 'c1', Genre::Session, 'gm', 'Session 1', Audience::Everyone, EntryState::Published, [
            new BlockView('b1', BlockKind::Text, Audience::Everyone, BlockOrigin::Written, $ben->blocks[0]->segments),
        ], 's1', $this->now), $ben);
    }

    public function testTheDirectoryIsAskedOnceForTheNamesTheReaderSees(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->journal->write('e1', 1, [
            new Block('b1', '[[The Inn]] and [[Duke Orlo]]'),
            new Block('b2', '[[The Inn]] again, [[Hidden]]', secret: 'cult'),
            new Block('b3', '[[Duke Orlo]] once more'),
        ]);
        $this->journal->publish('e1', 2, $this->now);

        $this->journal->read('e1', $this->ben);

        self::assertSame([['c1', ['The Inn', 'Duke Orlo']]], $this->directory->calls);
    }

    public function testAnEntryWithoutMentionsAsksNoDirectory(): void
    {
        $this->publishedSession();

        $this->journal->read('e1', $this->ben);

        self::assertSame([], $this->directory->calls);
    }

    public function testWithoutADirectoryEveryMentionIsText(): void
    {
        $knowledge = new Knowledge(new InMemoryKnowledgeStore());
        $journal = new Journal(new InMemoryJournalStore(), $knowledge);
        $journal->draft('e1', 'c1', Genre::Solo, 'ben', 'Alone');
        $journal->write('e1', 1, [new Block('b1', 'At [[The Inn]].')]);

        self::assertEquals([Segment::text('At '), Segment::text('The Inn'), Segment::text('.')], $journal->read('e1', $this->ben)->blocks[0]->segments);
    }

    public function testADraftIsReadByItsAuthorAndTheGameMasterAlone(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Character, 'ana', 'Day one', 'mira');

        self::assertSame('e1', $this->journal->read('e1', $this->ana)->id);
        self::assertSame(EntryState::Draft, $this->journal->read('e1', $this->gm)->state);

        $this->expectException(EntryNotFound::class);
        $this->journal->read('e1', $this->ben);
    }

    public function testAnEntryForTheGameMasterIsKeptFromOtherPlayers(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Character, 'ana', 'Confession', 'mira', Audience::GameMaster);
        $this->journal->write('e1', 1, [new Block('b1', 'I stole it.')]);
        $this->journal->publish('e1', 2, $this->now);

        self::assertSame('e1', $this->journal->read('e1', $this->gm)->id);
        self::assertSame('e1', $this->journal->read('e1', $this->ana)->id);

        $this->expectException(EntryNotFound::class);
        $this->journal->read('e1', $this->ben);
    }

    public function testAnEntryForItsAuthorIsKeptFromTheGameMaster(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Character, 'ana', 'Diary', 'mira', Audience::Author);
        $this->journal->write('e1', 1, [new Block('b1', 'Dear diary.')]);
        $this->journal->publish('e1', 2, $this->now);

        self::assertSame('e1', $this->journal->read('e1', $this->ana)->id);

        $this->expectException(EntryNotFound::class);
        $this->journal->read('e1', $this->gm);
    }

    public function testAnEntryOfAnotherJournalIsNotFound(): void
    {
        $this->publishedSession();

        $this->expectException(EntryNotFound::class);
        $this->journal->read('e1', new Reader('gm', new KnowledgeSnapshot('c2', true, [])));
    }

    public function testAnEntryNotThereIsNotFoundForAReader(): void
    {
        $this->expectException(EntryNotFound::class);
        $this->journal->read('nope', $this->gm);
    }

    public function testTheTimelineHoldsWhatTheReaderSeesInOrder(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1', 's1');
        $this->journal->write('e1', 1, [new Block('b1', 'One')]);
        $this->journal->publish('e1', 2, $this->now);
        $this->journal->draft('e2', 'c1', Genre::Character, 'ana', 'Day one', 'mira');
        $this->journal->write('e2', 1, [new Block('b1', 'Mine')]);
        $this->journal->publish('e2', 2, $this->now);
        $this->journal->draft('e3', 'c1', Genre::Character, 'ana', 'Draft', 'mira');
        $this->journal->draft('e4', 'c1', Genre::Character, 'ben', 'Secret', 'rook', Audience::Author);
        $this->journal->write('e4', 1, [new Block('b1', 'His')]);
        $this->journal->publish('e4', 2, $this->now);
        $this->journal->draft('e5', 'c2', Genre::Session, 'gm', 'Elsewhere');

        self::assertSame(['e1', 'e2', 'e3'], $this->entryIds($this->journal->timeline($this->ana)));
        self::assertSame(['e1', 'e2', 'e4'], $this->entryIds($this->journal->timeline($this->ben)));
        self::assertSame(['e1', 'e2', 'e3'], $this->entryIds($this->journal->timeline($this->gm)));
        self::assertSame(['e1'], $this->entryIds($this->journal->timeline($this->ana, Genre::Session)));
        self::assertSame(['e2', 'e3'], $this->entryIds($this->journal->timeline($this->ana, subject: 'mira')));
        self::assertSame(['e2', 'e3'], $this->entryIds($this->journal->timeline($this->gm, Genre::Character, 'mira')));
        self::assertSame([], $this->entryIds($this->journal->timeline($this->gm, Genre::Session, 'mira')));
    }

    public function testTheTimelineAsksTheDirectoryOnceForEveryEntry(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Solo, 'ben', 'One');
        $this->journal->write('e1', 1, [new Block('b1', '[[The Inn]] then [[Duke Orlo]]')]);
        $this->journal->draft('e2', 'c1', Genre::Solo, 'ben', 'Two');
        $this->journal->write('e2', 1, [new Block('b1', '[[Duke Orlo]] and [[Wood]]'), new Block('b2', '[[Cult]]', secret: 'cult')]);

        $views = $this->journal->timeline($this->ben);

        self::assertSame([['c1', ['The Inn', 'Duke Orlo', 'Wood']]], $this->directory->calls);
        self::assertEquals(Segment::link('The Inn', 'inn'), $views[0]->blocks[0]->segments[0]);
        self::assertSame(['b1'], $this->ids($views[1]));
    }

    public function testAnEmptyTimelineAsksNoDirectory(): void
    {
        self::assertSame([], $this->journal->timeline($this->ben));
        self::assertSame([], $this->directory->calls);
    }

    public function testASessionIsAssembledFromTheEventsTheWriterKnowsInTheirOrder(): void
    {
        $this->events->add('c1', 's1', [
            new SessionEvent('loot-1', 'Found a [[The Inn]] key.', new DateTimeImmutable('2026-12-01T21:00:00+00:00'), BlockKind::Event),
            new SessionEvent('roll-1', 'Ana rolled 2d6: 9.', new DateTimeImmutable('2026-12-01T20:00:00+00:00'), BlockKind::Roll),
            new SessionEvent('cult-1', 'The cult moved.', new DateTimeImmutable('2026-12-01T20:30:00+00:00'), secret: 'cult'),
            new SessionEvent('ghoul-1', 'The duke fed.', new DateTimeImmutable('2026-12-01T20:00:00+00:00'), audience: Audience::GameMaster, secret: 'duke-ghoul', author: 'ana'),
        ]);
        $this->observed->clear();

        $entry = $this->journal->assemble('e1', 's1', 'Session 1', $this->ana);

        self::assertSame(Genre::Session, $entry->genre);
        self::assertSame('c1', $entry->journal);
        self::assertSame('ana', $entry->author);
        self::assertSame('s1', $entry->subject);
        self::assertSame(EntryState::Draft, $entry->state);
        self::assertEquals([
            new Block('event-1', 'Ana rolled 2d6: 9.', BlockKind::Roll, Audience::Everyone, null, BlockOrigin::Assembled, 'roll-1'),
            new Block('event-2', 'The duke fed.', BlockKind::Event, Audience::GameMaster, 'duke-ghoul', BlockOrigin::Assembled, 'ghoul-1'),
            new Block('event-3', 'Found a [[The Inn]] key.', BlockKind::Event, Audience::Everyone, null, BlockOrigin::Assembled, 'loot-1'),
        ], $entry->blocks);
        self::assertEquals([new EntryDrafted('e1', 'c1')], $this->observed->events);
        self::assertSame(2, $this->journal->publish('e1', 1, $this->now)->version);
    }

    public function testAWriterIsLeftTheEventsOutsideTheirAudience(): void
    {
        $this->events->add('c1', 's1', [
            new SessionEvent('plot-1', 'The cult moved at night.', new DateTimeImmutable('2026-12-01T20:00:00+00:00'), audience: Audience::GameMaster),
            new SessionEvent('note-1', 'Ben hides the key.', new DateTimeImmutable('2026-12-01T20:01:00+00:00'), audience: Audience::Author, author: 'ben'),
            new SessionEvent('plot-2', 'The duke lied.', new DateTimeImmutable('2026-12-01T20:02:00+00:00'), audience: Audience::GameMaster, author: 'ben'),
            new SessionEvent('note-2', 'Nobody noted this.', new DateTimeImmutable('2026-12-01T20:03:00+00:00'), audience: Audience::Author),
            new SessionEvent('note-3', 'Ana keeps the map.', new DateTimeImmutable('2026-12-01T20:04:00+00:00'), audience: Audience::Author, author: 'ana'),
            new SessionEvent('roll-1', 'Ana rolled 2d6: 9.', new DateTimeImmutable('2026-12-01T20:05:00+00:00'), BlockKind::Roll),
        ]);

        self::assertSame(['note-3', 'roll-1'], array_map(static fn (Block $block): ?string => $block->source, $this->journal->assemble('e1', 's1', 'Session 1', $this->ana)->blocks));
        self::assertSame(['plot-1', 'plot-2', 'roll-1'], array_map(static fn (Block $block): ?string => $block->source, $this->journal->assemble('e2', 's1', 'Session 1', $this->gm)->blocks));
        self::assertSame(['note-1', 'plot-2', 'roll-1'], array_map(static fn (Block $block): ?string => $block->source, $this->journal->assemble('e3', 's1', 'Session 1', $this->ben)->blocks));
    }

    public function testASessionWithoutEventsIsAssembledEmpty(): void
    {
        self::assertSame([], $this->journal->assemble('e1', 's9', 'Session 9', $this->gm)->blocks);
    }

    public function testAnEventBehindASecretOfAnotherCampaignIsRefused(): void
    {
        $this->events->add('c1', 's1', [new SessionEvent('far-1', 'Far.', $this->now, secret: 'far')]);

        $this->expectException(JournalRefused::class);
        $this->journal->assemble('e1', 's1', 'Session 1', $this->gm);
    }

    public function testASessionOfMoreThan200EventsIsRefused(): void
    {
        $this->events->add('c1', 's1', array_map(fn (int $at): SessionEvent => new SessionEvent('r'.$at, 'Roll.', $this->now), range(1, Journal::MAX_EVENTS + 1)));

        $this->expectException(JournalRefused::class);
        $this->expectExceptionMessageIsOrContains('A draft assembles 200 events at most.');
        $this->journal->assemble('e1', 's1', 'Session 1', $this->gm);
    }

    public function testASessionOf200EventsIsAssembled(): void
    {
        $this->events->add('c1', 's1', array_map(fn (int $at): SessionEvent => new SessionEvent('r'.$at, 'Roll.', $this->now), range(1, Journal::MAX_EVENTS)));

        $entry = $this->journal->assemble('e1', 's1', 'Session 1', $this->gm);

        self::assertCount(200, $entry->blocks);
        self::assertSame('event-200', $entry->blocks[199]->id);
    }

    public function testAssemblingWithoutASourceIsRefused(): void
    {
        $journal = new Journal(new InMemoryJournalStore(), new Knowledge(new InMemoryKnowledgeStore()));

        $this->expectException(JournalRefused::class);
        $this->expectExceptionMessageIsOrContains('No source of session events is configured.');
        $journal->assemble('e1', 's1', 'Session 1', $this->gm);
    }

    public function testAssemblingASessionThatIsNotAnIdentifierIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->journal->assemble('e1', 'not one', 'Session 1', $this->gm);
    }

    public function testASessionThatIsNotAnIdentifierIsNeverAskedToTheSource(): void
    {
        $source = new class implements SessionEventSourceInterface {
            #[Override]
            public function events(string $journal, string $session): array
            {
                throw new LogicException('The source is asked for a session that is not an identifier.');
            }
        };
        $journal = new Journal(new InMemoryJournalStore(), new Knowledge(new InMemoryKnowledgeStore()), null, $source);

        $this->expectException(InvalidJournal::class);
        $journal->assemble('e1', 'not one', 'Session 1', $this->gm);
    }

    private function publishedSession(): void
    {
        $this->journal->draft('e1', 'c1', Genre::Session, 'gm', 'Session 1');
        $this->journal->write('e1', 1, [new Block('b1', 'Text')]);
        $this->journal->publish('e1', 2, $this->now);
    }

    /**
     * @return list<string>
     */
    private function ids(EntryView $view): array
    {
        return array_map(static fn (BlockView $block): string => $block->id, $view->blocks);
    }

    /**
     * @param list<EntryView> $views
     *
     * @return list<string>
     */
    private function entryIds(array $views): array
    {
        return array_map(static fn (EntryView $view): string => $view->id, $views);
    }
}
