<?php

declare(strict_types=1);

namespace Tilttek\LarpTimeline\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\LarpTimeline\Audience;
use Tilttek\LarpTimeline\Bound;
use Tilttek\LarpTimeline\Entry;
use Tilttek\LarpTimeline\Exception\InvalidLarpTimeline;
use Tilttek\LarpTimeline\Link;
use Tilttek\LarpTimeline\RevealTime;
use Tilttek\LarpTimeline\Viewer;
use Tilttek\LarpTimeline\WorldDate;

#[CoversClass(Entry::class)]
#[CoversClass(InvalidLarpTimeline::class)]
final class EntryTest extends TestCase
{
    public function testAnEventHasTheSameDateAtBothBounds(): void
    {
        $entry = Entry::event('battle', 'The battle of the ford', WorldDate::fromString('1420-03-15'));

        self::assertSame('battle', $entry->id);
        self::assertSame('The battle of the ford', $entry->title);
        self::assertSame('1420-03-15', $entry->start->toString());
        self::assertSame('1420-03-15', $entry->end->toString());
        self::assertTrue($entry->isEvent());
        self::assertEquals(Audience::everyone(), $entry->audience);
        self::assertNull($entry->revealAt);
        self::assertSame([], $entry->links);
    }

    public function testAPeriodNeedsOneDatedBound(): void
    {
        $truce = Entry::period('truce', 'The truce', Bound::fromString('1420'), Bound::open());
        $reign = Entry::period('reign', 'The reign', Bound::unknown(), Bound::fromString('1412'));

        self::assertFalse($truce->isEvent());
        self::assertFalse($reign->isEvent());
        self::assertFalse(Entry::period('p', 'P', Bound::fromString('1420'), Bound::fromString('1421'))->isEvent());

        $this->expectExceptionMessageIsOrContains('Entry "myth" has at least one dated bound.');

        Entry::period('myth', 'A myth', Bound::unknown(), Bound::open());
    }

    public function testTheIdentifierAndTheTitleAreChecked(): void
    {
        foreach ([static fn (): Entry => Entry::event('a b', 'T', WorldDate::inYear(1)), static fn (): Entry => Entry::event('a', ' ', WorldDate::inYear(1))] as $build) {
            try {
                $build();
                self::fail('An entry out of its shape was built.');
            } catch (InvalidLarpTimeline) {
                self::addToAssertionCount(1);
            }
        }

        self::assertSame('42', Entry::event('42', 'T', WorldDate::inYear(1))->id);
    }

    public function testTheWithersGiveANewEntry(): void
    {
        $entry = Entry::event('battle', 'The battle', WorldDate::inYear(1420));
        $reveal = RevealTime::fromString('2027-07-14T18:00:00Z');
        $changed = $entry
            ->withTitle('The battle of the ford')
            ->withStart(Bound::fromString('1419'))
            ->withEnd(Bound::open())
            ->withAudience(Audience::team())
            ->withRevealAt($reveal)
            ->withLinks(new Link('plot', 'ford'), new Link('character', '42'));

        self::assertSame('The battle', $entry->title);
        self::assertSame('battle', $changed->id);
        self::assertSame('The battle of the ford', $changed->title);
        self::assertSame('1419', $changed->start->toString());
        self::assertSame('..', $changed->end->toString());
        self::assertEquals(Audience::team(), $changed->audience);
        self::assertSame($reveal, $changed->revealAt);
        self::assertSame(['plot:ford', 'character:42'], array_map(static fn (Link $link): string => $link->toString(), $changed->links));
        self::assertNull($changed->withRevealAt(null)->revealAt);
        self::assertSame('1420', $changed->withBounds(Bound::fromString('1420'), Bound::unknown())->start->toString());
        self::assertSame('', $changed->withBounds(Bound::fromString('1420'), Bound::unknown())->end->toString());

        // Every wither keeps what it does not change.
        foreach ([$changed->withTitle('T'), $changed->withBounds($changed->start, $changed->end), $changed->withAudience(Audience::team()), $changed->withRevealAt($reveal), $changed->withLinks(...$changed->links)] as $copy) {
            self::assertSame($changed->start, $copy->start);
            self::assertSame($changed->end, $copy->end);
            self::assertEquals($changed->audience, $copy->audience);
            self::assertSame($changed->revealAt, $copy->revealAt);
            self::assertSame($changed->links, $copy->links);
            self::assertSame('battle', $copy->id);
        }

        self::assertSame('The battle of the ford', $changed->withLinks()->title);
    }

    public function testAWitherKeepsOneDatedBound(): void
    {
        $this->expectException(InvalidLarpTimeline::class);

        Entry::period('p', 'P', Bound::fromString('1420'), Bound::open())->withStart(Bound::unknown());
    }

    public function testTheEndAloneCannotBeTheLastDatedBoundRemoved(): void
    {
        $this->expectException(InvalidLarpTimeline::class);

        Entry::period('p', 'P', Bound::open(), Bound::fromString('1420'))->withEnd(Bound::unknown());
    }

    public function testAnEntryHasUpTo50LinksEachOnce(): void
    {
        $links = array_map(static fn (int $i): Link => new Link('plot', 'p'.$i), range(1, 50));
        $entry = Entry::event('e', 'E', WorldDate::inYear(1));

        self::assertCount(50, $entry->withLinks(...$links)->links);
        self::assertSame([$links[0]], $entry->withLinks(...['named' => $links[0]])->links);

        try {
            $entry->withLinks(...[...$links, new Link('plot', 'p51')]);
            self::fail('A 51st link was accepted.');
        } catch (InvalidLarpTimeline $invalidLarpTimeline) {
            self::assertSame('Entry "e" has at most 50 links; it is given 51.', $invalidLarpTimeline->getMessage());
        }

        $this->expectExceptionMessageIsOrContains('Entry "e" has each link once; "plot:p1" is given twice.');

        $entry->withLinks(new Link('plot', 'p1'), new Link('plot', 'p2'), new Link('plot', 'p1'));
    }

    public function testAnEntryKnowsWhatItIsLinkedTo(): void
    {
        $entry = Entry::event('e', 'E', WorldDate::inYear(1))->withLinks(new Link('plot', 'ford'), new Link('character', '42'));

        self::assertTrue($entry->isLinkedTo(new Link('character', '42')));
        self::assertFalse($entry->isLinkedTo(new Link('plot', '42')));
        self::assertFalse($entry->isLinkedTo(new Link('character', 'ford')));
        self::assertFalse(Entry::event('e', 'E', WorldDate::inYear(1))->withLinks(new Link('plot', 'ford'))->isLinkedTo(new Link('character', '42')));
    }

    public function testAPlayerSeesAnEntryForThemOnceRevealed(): void
    {
        $entry = Entry::event('e', 'E', WorldDate::inYear(1))
            ->withAudience(Audience::keys('faction:north'))
            ->withRevealAt(RevealTime::fromString('2027-07-14T18:00:00Z'));
        $before = new DateTimeImmutable('2027-07-14 17:59:59 UTC');
        $after = new DateTimeImmutable('2027-07-14 18:00:00 UTC');

        self::assertFalse($entry->isSeenBy(Viewer::player('faction:north'), $before));
        self::assertTrue($entry->isSeenBy(Viewer::player('faction:north'), $after));
        self::assertFalse($entry->isSeenBy(Viewer::player('faction:south'), $after));
        self::assertTrue($entry->isSeenBy(Viewer::team(), $before));
        self::assertTrue($entry->withRevealAt(null)->isSeenBy(Viewer::player('faction:north'), $before));
        self::assertFalse($entry->withRevealAt(null)->isSeenBy(Viewer::player(), $before));
    }
}
