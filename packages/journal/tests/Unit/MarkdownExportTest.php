<?php

declare(strict_types=1);

namespace Tilttek\Journal\Tests\Unit;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Journal\Audience;
use Tilttek\Journal\BlockKind;
use Tilttek\Journal\BlockOrigin;
use Tilttek\Journal\BlockView;
use Tilttek\Journal\EntryState;
use Tilttek\Journal\EntryView;
use Tilttek\Journal\Exception\InvalidJournal;
use Tilttek\Journal\Export\MarkdownExport;
use Tilttek\Journal\Genre;
use Tilttek\Journal\Segment;

#[CoversClass(MarkdownExport::class)]
#[CoversClass(InvalidJournal::class)]
final class MarkdownExportTest extends TestCase
{
    public function testEntriesAreWrittenAsOneDocument(): void
    {
        $session = new EntryView('e1', 'c1', Genre::Session, 'gm', 'Session #1 [the siege]', Audience::Everyone, EntryState::Published, [
            $this->block('b1', BlockKind::Text, Segment::text('We met '), Segment::link('the *duke*', 'duke'), Segment::text(' at **dawn**.')),
            $this->block('b2', BlockKind::Roll, Segment::text("2d6: 9\r\nhit")),
            $this->block('b3', BlockKind::Oracle, Segment::text('Is it safe? No.')),
            $this->block('b4', BlockKind::Prompt, Segment::text("What do you fear?\nThe dark.")),
            $this->block('b5', BlockKind::Event, Segment::text('Found a key.')),
        ], 's1', new DateTimeImmutable('2026-12-01T23:30:00-05:00'));
        $draft = new EntryView('e2', 'c1', Genre::Solo, 'ana', 'Alone', Audience::Author, EntryState::Draft, []);

        self::assertSame(
            "<a id=\"entry-e1\"></a>\n\n## Session \\#1 \\[the siege\\]\n\n*2026-12-01*\n\n"
            ."We met [the \\*duke\\*](duke.md) at **dawn**.\n\n> 2d6: 9\n> hit\n\n> Is it safe? No.\n\n> What do you fear?\n> The dark.\n\nFound a key."
            ."\n\n<a id=\"entry-e2\"></a>\n\n## Alone\n",
            new MarkdownExport()->document([$session, $draft]),
        );
    }

    public function testNoEntryGivesAnEmptyLine(): void
    {
        self::assertSame("\n", new MarkdownExport()->document([]));
    }

    public function testLinksFollowTheGivenPattern(): void
    {
        $entry = new EntryView('e1', 'c1', Genre::Solo, 'ana', 'Alone', Audience::Everyone, EntryState::Draft, [
            $this->block('b1', BlockKind::Text, Segment::link('Inn', 'the inn')),
        ]);

        self::assertStringContainsString('[Inn](https://example.org/wiki/the%20inn)', new MarkdownExport('https://example.org/wiki/%s')->entry($entry));
    }

    public function testTheAnchorOfAnEntry(): void
    {
        self::assertSame('entry-e1', MarkdownExport::anchor('e1'));
    }

    public function testALinkPatternWithoutItsPlaceIsRefused(): void
    {
        foreach (['wiki.md', '%s-%s.md', '%d.md', '100%/%s'] as $pattern) {
            try {
                new MarkdownExport($pattern);
                self::fail(\sprintf('The pattern %s was taken.', $pattern));
            } catch (InvalidJournal $exception) {
                self::assertSame('The link of a page holds "%s" once, and no other "%".', $exception->getMessage());
            }
        }
    }

    private function block(string $id, BlockKind $kind, Segment ...$segments): BlockView
    {
        return new BlockView($id, $kind, Audience::Everyone, BlockOrigin::Written, array_values($segments));
    }
}
