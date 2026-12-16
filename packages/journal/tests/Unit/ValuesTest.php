<?php

declare(strict_types=1);

namespace Tilttek\Journal\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Journal\Audience;
use Tilttek\Journal\Block;
use Tilttek\Journal\BlockKind;
use Tilttek\Journal\BlockOrigin;
use Tilttek\Journal\BlockView;
use Tilttek\Journal\Entry;
use Tilttek\Journal\EntryState;
use Tilttek\Journal\EntryView;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Genre;
use Tilttek\Journal\Internal\Identifier;
use Tilttek\Journal\Internal\Text;
use Tilttek\Journal\Mention;
use Tilttek\Journal\Reader;
use Tilttek\Journal\Segment;
use Tilttek\Journal\SegmentKind;
use Tilttek\Journal\SessionEvent;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;

#[CoversClass(Block::class)]
#[CoversClass(Entry::class)]
#[CoversClass(Genre::class)]
#[CoversClass(Reader::class)]
#[CoversClass(SessionEvent::class)]
#[CoversClass(Segment::class)]
#[CoversClass(BlockView::class)]
#[CoversClass(EntryView::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Text::class)]
#[CoversClass(InvalidJournal::class)]
final class ValuesTest extends TestCase
{
    public function testABlockDefaultsToWrittenTextForEveryone(): void
    {
        $block = new Block('b1', 'Text');

        self::assertSame(BlockKind::Text, $block->kind);
        self::assertSame(Audience::Everyone, $block->audience);
        self::assertNull($block->secret);
        self::assertSame(BlockOrigin::Written, $block->origin);
        self::assertNull($block->source);
    }

    public function testABlockReadsItsMentionsOnceEach(): void
    {
        $block = new Block('b1', '[[Duke]] met [[Inn|the inn]], then [[Duke|him]] and [[duke]].');

        self::assertSame(['Duke', 'Inn', 'duke'], $block->mentionNames());
        self::assertEquals(new Mention('Duke', 'Duke', '[[Duke]]'), $block->parts()[0]);
        self::assertCount(8, $block->parts());
    }

    public function testABlockHolds200Mentions(): void
    {
        self::assertCount(1, new Block('b1', str_repeat('[[A]]', Block::MAX_MENTIONS))->mentionNames());
    }

    public function testABlockOfMoreThan200MentionsIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('A block holds 200 mentions at most.');
        new Block('b1', str_repeat('[[A]]', Block::MAX_MENTIONS + 1));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badTexts(): iterable
    {
        yield 'empty' => [''];
        yield 'not UTF-8' => ["\xFF"];
        yield 'a control character' => ["a\x07b"];
        yield 'a delete' => ["a\x7Fb"];
        yield 'too long' => [str_repeat('é', 20_001)];
    }

    #[DataProvider('badTexts')]
    public function testABlockTextOutOfShapeIsRefused(string $text): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('The text of a block is 1 to 20000 characters of UTF-8, without control characters but the tab and the line breaks.');
        new Block('b1', $text);
    }

    public function testABlockTakesTabsLineBreaksAndTheLongestText(): void
    {
        self::assertSame("a\tb\nc\r\nd", new Block('b1', "a\tb\nc\r\nd")->text);
        self::assertSame(20_000, mb_strlen(new Block('b1', str_repeat('é', 20_000))->text));
    }

    public function testABlockSecretOrSourceThatIsNotAnIdentifierIsRefused(): void
    {
        try {
            new Block('b1', 'Text', secret: 'not one');
            self::fail('The secret was taken.');
        } catch (InvalidJournal $invalidJournal) {
            self::assertStringStartsWith('The identifier of a secret is', $invalidJournal->getMessage());
        }

        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('The identifier of what a block was assembled from is');
        new Block('b1', 'Text', source: '1st');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badIdentifiers(): iterable
    {
        yield 'empty' => [''];
        yield 'a digit first' => ['1a'];
        yield 'an at sign' => ['a@b'];
        yield 'a space' => ['a b'];
        yield 'a line break after' => ["a\n"];
        yield 'too long' => ['a'.str_repeat('b', 128)];
    }

    #[DataProvider('badIdentifiers')]
    public function testAnIdentifierOutOfShapeIsRefused(string $id): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a block is 1 to 128 letters, digits, "_", ".", ":" or "-", starting with a letter.');
        new Block($id, 'Text');
    }

    public function testTheLongestIdentifierIsTaken(): void
    {
        $id = 'a'.str_repeat('B9_.:-', 21).'c';

        self::assertSame($id, new Block($id, 'Text')->id);
    }

    public function testAnAcceptedBlockIsWrittenAndKeepsTheRest(): void
    {
        $block = new Block('b1', 'Offered', BlockKind::Oracle, Audience::GameMaster, 's1', BlockOrigin::Proposed, 'src');

        self::assertEquals(new Block('b1', 'Offered', BlockKind::Oracle, Audience::GameMaster, 's1', BlockOrigin::Written, 'src'), $block->accepted());
    }

    public function testBlocksAreEqualOnlyWhenEveryValueIs(): void
    {
        $block = new Block('b1', 'Text', BlockKind::Roll, Audience::GameMaster, 's1', BlockOrigin::Assembled, 'src');

        self::assertTrue($block->equals(new Block('b1', 'Text', BlockKind::Roll, Audience::GameMaster, 's1', BlockOrigin::Assembled, 'src')));
        self::assertFalse($block->equals(new Block('b2', 'Text', BlockKind::Roll, Audience::GameMaster, 's1', BlockOrigin::Assembled, 'src')));
        self::assertFalse($block->equals(new Block('b1', 'Other', BlockKind::Roll, Audience::GameMaster, 's1', BlockOrigin::Assembled, 'src')));
        self::assertFalse($block->equals(new Block('b1', 'Text', BlockKind::Text, Audience::GameMaster, 's1', BlockOrigin::Assembled, 'src')));
        self::assertFalse($block->equals(new Block('b1', 'Text', BlockKind::Roll, Audience::Everyone, 's1', BlockOrigin::Assembled, 'src')));
        self::assertFalse($block->equals(new Block('b1', 'Text', BlockKind::Roll, Audience::GameMaster, null, BlockOrigin::Assembled, 'src')));
        self::assertFalse($block->equals(new Block('b1', 'Text', BlockKind::Roll, Audience::GameMaster, 's1', BlockOrigin::Written, 'src')));
        self::assertFalse($block->equals(new Block('b1', 'Text', BlockKind::Roll, Audience::GameMaster, 's1', BlockOrigin::Assembled)));
    }

    public function testOnlyCharacterAndPlayEntriesNeedASubject(): void
    {
        self::assertFalse(Genre::Session->needsSubject());
        self::assertTrue(Genre::Character->needsSubject());
        self::assertFalse(Genre::Solo->needsSubject());
        self::assertTrue(Genre::Play->needsSubject());
    }

    public function testAnEntryDefaultsToAnOpenDraftAtVersion0(): void
    {
        $entry = new Entry('e1', 'c1', Genre::Solo, 'ana', 'Alone');

        self::assertSame([], $entry->blocks);
        self::assertSame(Audience::Everyone, $entry->audience);
        self::assertNull($entry->subject);
        self::assertSame(EntryState::Draft, $entry->state);
        self::assertNull($entry->publishedAt);
        self::assertSame(0, $entry->version);
        self::assertFalse($entry->isPublished());
    }

    public function testAnEntryIsPublishedAndWithdrawnKeepingTheRest(): void
    {
        $at = new DateTimeImmutable('2026-12-01T20:00:00+00:00');
        $blocks = [new Block('b1', 'One')];
        $entry = new Entry('e1', 'c1', Genre::Character, 'ana', 'Day', $blocks, Audience::GameMaster, 'mira', version: 4);

        $published = $entry->published($at);

        self::assertEquals(new Entry('e1', 'c1', Genre::Character, 'ana', 'Day', $blocks, Audience::GameMaster, 'mira', EntryState::Published, $at, 4), $published);
        self::assertTrue($published->isPublished());
        self::assertEquals($entry, $published->withdrawn());
    }

    public function testAnEntryChangesTheValuesGivenOnly(): void
    {
        $entry = new Entry('e1', 'c1', Genre::Session, 'gm', 'One', [new Block('b1', 'x')], Audience::GameMaster, 's1', EntryState::Published, new DateTimeImmutable('2026-12-01'), 3);

        self::assertEquals($entry, $entry->with());
        $changed = $entry->with('Two', [], Audience::Author, 's2', 7);
        self::assertEquals(new Entry('e1', 'c1', Genre::Session, 'gm', 'Two', [], Audience::Author, 's2', EntryState::Published, $entry->publishedAt, 7), $changed);
    }

    public function testAnEntryFindsItsBlocksAndTheProposedOnes(): void
    {
        $entry = new Entry('e1', 'c1', Genre::Solo, 'ana', 'Alone', [
            new Block('b1', 'One', origin: BlockOrigin::Proposed),
            new Block('b2', 'Two', origin: BlockOrigin::Assembled),
            new Block('b3', 'Three', origin: BlockOrigin::Proposed),
        ]);

        self::assertSame('Two', $entry->block('b2')?->text);
        self::assertNull($entry->block('b9'));
        self::assertSame(['b1', 'b3'], array_map(static fn (Block $block): string => $block->id, $entry->proposed()));
    }

    public function testAnEntryHolds200Blocks(): void
    {
        $blocks = array_map(static fn (int $at): Block => new Block('b'.$at, 'x'), range(1, Entry::MAX_BLOCKS));

        self::assertCount(200, new Entry('e1', 'c1', Genre::Solo, 'ana', 'Alone', $blocks)->blocks);
    }

    public function testAnEntryOfMoreThan200BlocksIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('An entry holds 200 blocks at most.');
        new Entry('e1', 'c1', Genre::Solo, 'ana', 'Alone', array_map(static fn (int $at): Block => new Block('b'.$at, 'x'), range(1, Entry::MAX_BLOCKS + 1)));
    }

    public function testTwoBlocksOfOneIdentifierAreRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('Two blocks of the entry share the identifier b1.');
        new Entry('e1', 'c1', Genre::Solo, 'ana', 'Alone', [new Block('b1', 'x'), new Block('b2', 'y'), new Block('b1', 'z')]);
    }

    public function testAnEntryOfAGenreThatNeedsASubjectNamesIt(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('An entry of the genre character names its subject.');
        new Entry('e1', 'c1', Genre::Character, 'ana', 'Day');
    }

    public function testAPublishedEntryWithoutATimeIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('A published entry holds the time it was published, and a draft holds none.');
        new Entry('e1', 'c1', Genre::Solo, 'ana', 'Alone', state: EntryState::Published);
    }

    public function testADraftWithATimeIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        new Entry('e1', 'c1', Genre::Solo, 'ana', 'Alone', publishedAt: new DateTimeImmutable());
    }

    public function testANegativeVersionIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('The version of an entry is 0 or more.');
        new Entry('e1', 'c1', Genre::Solo, 'ana', 'Alone', version: -1);
    }

    /**
     * @return iterable<string, array{string, string, string, string, ?string}>
     */
    public static function badEntries(): iterable
    {
        yield 'an entry' => ['1', 'c1', 'ana', 'Title', null];
        yield 'a journal' => ['e1', '', 'ana', 'Title', null];
        yield 'an author' => ['e1', 'c1', 'ana@example.org', 'Title', null];
        yield 'a title' => ['e1', 'c1', 'ana', ' Title', null];
        yield 'a long title' => ['e1', 'c1', 'ana', str_repeat('t', 151), null];
        yield 'a subject' => ['e1', 'c1', 'ana', 'Title', 'not one'];
    }

    #[DataProvider('badEntries')]
    public function testAnEntryValueOutOfShapeIsRefused(string $id, string $journal, string $author, string $title, ?string $subject): void
    {
        $this->expectException(InvalidJournal::class);
        new Entry($id, $journal, Genre::Session, $author, $title, subject: $subject);
    }

    public function testATitleOutOfShapeSaysWhy(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('The title of an entry is 1 to 150 characters, without control characters or surrounding spaces.');
        new Entry('e1', 'c1', Genre::Session, 'ana', '');
    }

    public function testTheLongestTitleIsTaken(): void
    {
        self::assertSame(150, mb_strlen(new Entry('e1', 'c1', Genre::Session, 'ana', str_repeat('é', 150))->title));
    }

    public function testAReaderReadsTheJournalOfItsSnapshot(): void
    {
        $gm = new Reader('gm', new KnowledgeSnapshot('c1', true, []));
        $ana = new Reader('ana', new KnowledgeSnapshot('c1', false, ['s1' => null]));

        self::assertSame('c1', $ana->journal());
        self::assertTrue($gm->isGameMaster());
        self::assertFalse($ana->isGameMaster());
        self::assertTrue($ana->knows(null));
        self::assertTrue($ana->knows('s1'));
        self::assertFalse($ana->knows('s2'));
    }

    public function testAReaderIsInTheAudienceItBelongsTo(): void
    {
        $gm = new Reader('gm', new KnowledgeSnapshot('c1', true, []));
        $ana = new Reader('ana', new KnowledgeSnapshot('c1', false, []));

        self::assertTrue($ana->isIn(Audience::Everyone, 'ben'));
        self::assertFalse($ana->isIn(Audience::GameMaster, 'ben'));
        self::assertTrue($ana->isIn(Audience::GameMaster, 'ana'));
        self::assertTrue($gm->isIn(Audience::GameMaster, 'ben'));
        self::assertFalse($gm->isIn(Audience::Author, 'ben'));
        self::assertTrue($ana->isIn(Audience::Author, 'ana'));
        self::assertFalse($ana->isIn(Audience::Author, 'ben'));
        self::assertTrue($ana->isIn(Audience::Everyone, null));
        self::assertFalse($ana->isIn(Audience::GameMaster, null));
        self::assertTrue($gm->isIn(Audience::GameMaster, null));
        self::assertFalse($gm->isIn(Audience::Author, null));
    }

    public function testAReaderThatIsNotAnIdentifierIsRefused(): void
    {
        $this->expectException(InvalidJournal::class);
        $this->expectExceptionMessageIsOrContains('The identifier of a reader is');
        new Reader('ana@example.org', new KnowledgeSnapshot('c1', false, []));
    }

    public function testASessionEventDefaultsToAnOpenEvent(): void
    {
        $at = new DateTimeImmutable('2026-12-01T20:00:00+00:00');
        $event = new SessionEvent('roll-1', 'Rolled.', $at);

        self::assertSame(BlockKind::Event, $event->kind);
        self::assertSame(Audience::Everyone, $event->audience);
        self::assertNull($event->secret);
        self::assertNull($event->author);
        self::assertSame($at, $event->occurredAt);
    }

    /**
     * @return iterable<string, array{string, string, ?string, ?string}>
     */
    public static function badEvents(): iterable
    {
        yield 'a reference' => ['1st', 'Text', null, null];
        yield 'a text' => ['r1', '', null, null];
        yield 'a secret' => ['r1', 'Text', 'not one', null];
        yield 'an author' => ['r1', 'Text', null, 'ana@example.org'];
    }

    #[DataProvider('badEvents')]
    public function testASessionEventOutOfShapeIsRefused(string $reference, string $text, ?string $secret, ?string $author): void
    {
        $this->expectException(InvalidJournal::class);
        new SessionEvent($reference, $text, new DateTimeImmutable(), secret: $secret, author: $author);
    }

    public function testASessionEventNamesItsAuthor(): void
    {
        self::assertSame('ana', new SessionEvent('roll-1', 'Rolled.', new DateTimeImmutable(), author: 'ana')->author);
    }

    public function testSegmentsAndViewsGivePlainArrays(): void
    {
        $at = new DateTimeImmutable('2026-12-01T20:00:00+00:00');
        $segments = [Segment::text('Met '), Segment::link('the duke', 'duke')];
        $block = new BlockView('b1', BlockKind::Roll, Audience::GameMaster, BlockOrigin::Assembled, $segments, 's1', 'roll-1');
        $view = new EntryView('e1', 'c1', Genre::Session, 'gm', 'Session 1', Audience::Everyone, EntryState::Published, [$block], 's1', $at);

        self::assertSame(SegmentKind::Link, $segments[1]->kind);
        self::assertSame('Met the duke', $block->text());
        self::assertSame([
            'id' => 'e1',
            'journal' => 'c1',
            'genre' => 'session',
            'author' => 'gm',
            'title' => 'Session 1',
            'audience' => 'everyone',
            'state' => 'published',
            'subject' => 's1',
            'published_at' => '2026-12-01T20:00:00+00:00',
            'blocks' => [[
                'id' => 'b1',
                'kind' => 'roll',
                'audience' => 'game-master',
                'origin' => 'assembled',
                'secret' => 's1',
                'source' => 'roll-1',
                'segments' => [
                    ['kind' => 'text', 'text' => 'Met ', 'page' => null],
                    ['kind' => 'link', 'text' => 'the duke', 'page' => 'duke'],
                ],
            ]],
        ], $view->toArray());
        self::assertNull(new EntryView('e2', 'c1', Genre::Solo, 'ana', 'Draft', Audience::Author, EntryState::Draft, [])->toArray()['published_at']);
    }
}
