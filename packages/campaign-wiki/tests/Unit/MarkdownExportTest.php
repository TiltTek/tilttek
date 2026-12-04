<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CampaignWiki\BlockView;
use Tilttek\CampaignWiki\Export\MarkdownExport;
use Tilttek\CampaignWiki\PageKind;
use Tilttek\CampaignWiki\PageView;
use Tilttek\CampaignWiki\Segment;

#[CoversClass(MarkdownExport::class)]
final class MarkdownExportTest extends TestCase
{
    public function testAPageIsAnAnchorAHeadingItsNamesAndItsBlocks(): void
    {
        $page = new PageView('duke', 'c1', 'Duke *Orlo* #1', PageKind::Person, ['The [Duke]', 'Orlo_'], [
            new BlockView('b1', [Segment::text('Rules **the** '), Segment::link('inn (old)', 'inn'), Segment::text('.')]),
            new BlockView('b2', [Segment::text('Fears '), Segment::wanted('Count_Ash'), Segment::text(' and '), Segment::text('The Cult')]),
        ]);

        self::assertSame(
            "<a id=\"page-duke\"></a>\n\n## Duke \\*Orlo\\* \\#1\n\n*The \\[Duke\\], Orlo\\_*\n\nRules **the** [inn \\(old\\)](#page-inn).\n\nFears *Count\\_Ash* and The Cult",
            MarkdownExport::page($page),
        );
    }

    public function testAPageWithoutAliasesOrBlocksIsItsHeading(): void
    {
        self::assertSame("<a id=\"page-inn\"></a>\n\n## Inn", MarkdownExport::page(new PageView('inn', 'c1', 'Inn', PageKind::Place, [], [])));
    }

    public function testEverySpecialCharacterOfATitleIsEscaped(): void
    {
        self::assertSame(
            "<a id=\"page-p\"></a>\n\n## a\\\\b\\`c\\*d\\_e\\{f\\}g\\[h\\]i\\<j\\>k\\(l\\)m\\#n\\+o\\!p\\|q\\~r\\-s.t",
            MarkdownExport::page(new PageView('p', 'c1', 'a\\b`c*d_e{f}g[h]i<j>k(l)m#n+o!p|q~r-s.t', PageKind::Other, [], [])),
        );
    }

    public function testADocumentJoinsItsPages(): void
    {
        $inn = new PageView('inn', 'c1', 'Inn', PageKind::Place, [], []);
        $duke = new PageView('duke', 'c1', 'Duke', PageKind::Person, [], [new BlockView('b', [Segment::text('Text.')])]);

        self::assertSame(
            "<a id=\"page-inn\"></a>\n\n## Inn\n\n<a id=\"page-duke\"></a>\n\n## Duke\n\nText.\n",
            MarkdownExport::document([$inn, $duke]),
        );
        self::assertSame("\n", MarkdownExport::document([]));
        self::assertSame('page-duke', MarkdownExport::anchor('duke'));
    }
}
