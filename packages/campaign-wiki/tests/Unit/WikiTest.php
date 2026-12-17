<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Tests\Unit;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CampaignWiki\Appearance;
use Tilttek\CampaignWiki\Block;
use Tilttek\CampaignWiki\BlockView;
use Tilttek\CampaignWiki\Event\AppearanceAdded;
use Tilttek\CampaignWiki\Event\AppearanceRemoved;
use Tilttek\CampaignWiki\Event\PageChanged;
use Tilttek\CampaignWiki\Event\PageCreated;
use Tilttek\CampaignWiki\Event\PageRemoved;
use Tilttek\CampaignWiki\Exception\InvalidWiki;
use Tilttek\CampaignWiki\Exception\PageNotFound;
use Tilttek\CampaignWiki\Exception\WikiConflict;
use Tilttek\CampaignWiki\Exception\WikiRefused;
use Tilttek\CampaignWiki\Page;
use Tilttek\CampaignWiki\PageKind;
use Tilttek\CampaignWiki\PageLink;
use Tilttek\CampaignWiki\PageView;
use Tilttek\CampaignWiki\Segment;
use Tilttek\CampaignWiki\SegmentKind;
use Tilttek\CampaignWiki\Store\InMemoryWikiStore;
use Tilttek\CampaignWiki\Tests\Unit\Fixture\DelegatingWikiStore;
use Tilttek\CampaignWiki\Tests\Unit\Fixture\Observed;
use Tilttek\CampaignWiki\Wiki;
use Tilttek\PlayerKnowledge\Knowledge;
use Tilttek\PlayerKnowledge\KnowledgeSnapshot;
use Tilttek\PlayerKnowledge\Store\InMemoryKnowledgeStore;

#[CoversClass(Wiki::class)]
#[CoversClass(PageNotFound::class)]
#[CoversClass(WikiConflict::class)]
#[CoversClass(WikiRefused::class)]
#[CoversClass(InvalidWiki::class)]
#[CoversClass(PageCreated::class)]
#[CoversClass(PageChanged::class)]
#[CoversClass(PageRemoved::class)]
#[CoversClass(AppearanceAdded::class)]
#[CoversClass(AppearanceRemoved::class)]
final class WikiTest extends TestCase
{
    private InMemoryWikiStore $store;

    private Observed $observed;

    private Wiki $wiki;

    private KnowledgeSnapshot $gm;

    #[Override]
    protected function setUp(): void
    {
        $knowledge = new Knowledge(new InMemoryKnowledgeStore());
        $knowledge->record('duke-ghoul', 'c1', 'The duke is a ghoul');
        $knowledge->record('cult', 'c1', 'The cult exists');
        $knowledge->record('far', 'c2', 'A secret of another campaign');

        $this->store = new InMemoryWikiStore();
        $this->observed = new Observed();
        $this->wiki = new Wiki($this->store, $knowledge, $this->observed);
        $this->gm = new KnowledgeSnapshot('c1', true, []);
    }

    public function testAPageIsCreatedWithoutBlocksAndTold(): void
    {
        $page = $this->wiki->create('duke', 'c1', 'Duke Orlo', PageKind::Person, ['The Duke'], 'duke-ghoul');

        self::assertSame(1, $page->version);
        self::assertSame(['Duke Orlo', 'The Duke'], $page->names());
        self::assertSame('duke-ghoul', $page->secret);
        self::assertSame([], $page->blocks);
        self::assertSame($page, $this->wiki->page('duke'));
        self::assertEquals([new PageCreated('duke', 'c1')], $this->observed->events);
    }

    public function testAPageDefaultsToAnOpenPageOfOtherKind(): void
    {
        $page = $this->wiki->create('inn', 'c1', 'The Inn');

        self::assertSame(PageKind::Other, $page->kind);
        self::assertSame([], $page->aliases);
        self::assertNull($page->secret);
    }

    public function testAServiceWithoutObserverWorks(): void
    {
        $wiki = new Wiki(new InMemoryWikiStore(), new Knowledge(new InMemoryKnowledgeStore()));
        $page = $wiki->create('inn', 'c1', 'The Inn');
        $wiki->write('inn', 1, [new Block('b', 'Text.')]);

        self::assertSame(2, $wiki->page('inn')->version);
        self::assertSame('inn', $page->id);
    }

    public function testANameAnotherPageHoldsIsRefused(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke Orlo', aliases: ['The Duke']);
        $this->observed->clear();

        try {
            $this->wiki->create('count', 'c1', 'Count Ash', aliases: ['the  duke']);
            self::fail('The name was taken.');
        } catch (WikiRefused $wikiRefused) {
            self::assertSame('The name "the duke" is unavailable in the campaign.', $wikiRefused->getMessage());
        }

        self::assertNull($this->store->page('count'));
        self::assertSame([], $this->observed->events);
        self::assertSame('ash', $this->wiki->create('ash', 'c2', 'Duke Orlo')->id, 'Another campaign may hold the name.');
    }

    public function testANameASecretPageHoldsIsRefusedInTheWordsOfAnyOther(): void
    {
        $this->wiki->create('traitor-7f3a', 'c1', 'The Masked One', secret: 'cult');
        $this->wiki->create('inn', 'c1', 'The Green Inn');

        $refusals = [];

        foreach (['The Masked One', 'The Green Inn'] as $name) {
            try {
                $this->wiki->create('guess', 'c1', $name);
                self::fail('The name was taken.');
            } catch (WikiRefused $wikiRefused) {
                $refusals[] = str_replace(mb_strtolower($name), '<name>', $wikiRefused->getMessage());
                self::assertStringNotContainsString('traitor-7f3a', $wikiRefused->getMessage());
                self::assertStringNotContainsStringIgnoringCase('page', $wikiRefused->getMessage(), 'Nor that a page holds it.');
            }
        }

        self::assertSame(['The name "<name>" is unavailable in the campaign.', 'The name "<name>" is unavailable in the campaign.'], $refusals, 'A secret page is not told apart.');
        self::assertNull($this->store->page('guess'));
    }

    public function testASecretNotOfTheCampaignIsRefused(): void
    {
        foreach (['far', 'unknown'] as $secret) {
            try {
                $this->wiki->create('duke', 'c1', 'Duke', secret: $secret);
                self::fail('The secret is not one of the campaign.');
            } catch (WikiRefused $refused) {
                self::assertSame(\sprintf('The secret %s is not one of the campaign c1.', $secret), $refused->getMessage());
            }
        }

        self::assertNull($this->store->page('duke'));
    }

    public function testACampaignHolds10000Pages(): void
    {
        $store = new class extends DelegatingWikiStore {
            public int $count = 9_999;

            #[Override]
            public function countPages(string $campaign): int
            {
                return $this->count;
            }
        };
        $wiki = new Wiki($store, new Knowledge(new InMemoryKnowledgeStore()));

        self::assertSame(1, $wiki->create('last', 'c1', 'Last')->version);

        $store->count = 10_000;
        $this->expectException(WikiRefused::class);
        $this->expectExceptionMessageIsOrContains('The campaign c1 holds 10000 pages already.');

        $wiki->create('more', 'c1', 'More');
    }

    public function testAMissingPageIsNotFound(): void
    {
        $this->expectException(PageNotFound::class);
        $this->expectExceptionMessageIsOrContains('No page nowhere.');

        $this->wiki->page('nowhere');
    }

    public function testPagesAreListedInTheOrderCreated(): void
    {
        $this->wiki->create('b', 'c1', 'B', secret: 'cult');
        $this->wiki->create('a', 'c1', 'A');
        $this->wiki->create('z', 'c2', 'Z');

        self::assertSame(['b', 'a'], array_map(static fn (Page $page): string => $page->id, $this->wiki->pages('c1')));
    }

    public function testAPageIsRenamed(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke Orlo', PageKind::Person, ['Orlo']);
        $this->observed->clear();

        $renamed = $this->wiki->rename('duke', 1, 'Count Orlo', ['The Count'], PageKind::Faction);

        self::assertSame(['Count Orlo', 'The Count'], $renamed->names());
        self::assertSame(PageKind::Faction, $renamed->kind);
        self::assertSame(2, $renamed->version);
        self::assertEquals([new PageChanged('duke', 'c1')], $this->observed->events);
        self::assertSame('duke', $this->wiki->resolve('c1', 'the count', $this->gm)?->id);
        self::assertNull($this->wiki->resolve('c1', 'Orlo', $this->gm), 'The old name is free.');
    }

    public function testARenameKeepsWhatIsNotGiven(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke Orlo', PageKind::Person, ['Orlo']);

        self::assertSame(['Duke Orlo', 'Orlo'], $this->wiki->rename('duke', 1, kind: PageKind::Lore)->names());
        self::assertSame(PageKind::Lore, $this->wiki->rename('duke', 2, 'Duke')->kind);
        self::assertSame('Duke', $this->wiki->rename('duke', 3, aliases: [])->title);
    }

    public function testEachPartOfARenameIsAChange(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke', PageKind::Person, ['Orlo']);

        self::assertSame(2, $this->wiki->rename('duke', 1, 'Duke Orlo')->version);
        self::assertSame(3, $this->wiki->rename('duke', 2, kind: PageKind::Lore)->version);
        self::assertSame(4, $this->wiki->rename('duke', 3, aliases: ['Orlo', 'Him'])->version);
    }

    public function testARenameThatChangesNothingKeepsAndTellsNothing(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke', PageKind::Person, ['Orlo']);
        $this->observed->clear();

        $same = $this->wiki->rename('duke', 1, 'Duke', ['Orlo'], PageKind::Person);

        self::assertSame(1, $same->version);
        self::assertSame([], $this->observed->events);
    }

    public function testARenameMayTakeANameItHeldAlready(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke', aliases: ['Orlo']);

        self::assertSame(['Orlo', 'Duke'], $this->wiki->rename('duke', 1, 'Orlo', ['Duke'])->names());
    }

    public function testARenameToANameAnotherPageHoldsIsRefused(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');
        $this->wiki->create('ash', 'c1', 'Ash');

        $this->expectException(WikiRefused::class);
        $this->expectExceptionMessageIsOrContains('The name "duke" is unavailable in the campaign.');

        $this->wiki->rename('ash', 1, 'DUKE');
    }

    public function testAChangeOnAStaleVersionIsAConflict(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');
        $this->wiki->rename('duke', 1, 'Duke Orlo');

        $this->observed->clear();

        foreach ([
            fn (): Page => $this->wiki->rename('duke', 1, 'Count'),
            fn (): Page => $this->wiki->write('duke', 1, []),
            fn (): Page => $this->wiki->hide('duke', 1, null),
            fn () => $this->wiki->remove('duke', 3),
        ] as $change) {
            try {
                $change();
                self::fail('The version is stale.');
            } catch (WikiConflict $conflict) {
                self::assertSame('The page duke changed since it was read.', $conflict->getMessage());
            }
        }

        self::assertSame([], $this->observed->events);
        self::assertSame(2, $this->wiki->page('duke')->version);
    }

    public function testBlocksAreWritten(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');
        $this->observed->clear();
        $blocks = [new Block('b1', 'Rules the city.'), new Block('b2', 'A ghoul.', 'duke-ghoul')];

        $page = $this->wiki->write('duke', 1, $blocks);

        self::assertSame($blocks, $page->blocks);
        self::assertSame(2, $page->version);
        self::assertEquals([new PageChanged('duke', 'c1')], $this->observed->events);
    }

    public function testWritingTheSameBlocksKeepsAndTellsNothing(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');
        $this->wiki->write('duke', 1, [new Block('b1', 'One.'), new Block('b2', 'Two.', 'cult')]);

        $this->observed->clear();

        $page = $this->wiki->write('duke', 2, [new Block('b1', 'One.'), new Block('b2', 'Two.', 'cult')]);

        self::assertSame(2, $page->version);
        self::assertSame([], $this->observed->events);
        self::assertSame(3, $this->wiki->write('duke', 2, [])->version, 'No blocks is a change.');
    }

    public function testEachDifferenceOfTheBlocksIsAChange(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');
        $this->wiki->write('duke', 1, [new Block('b1', 'One.'), new Block('b2', 'Two.')]);

        self::assertSame(3, $this->wiki->write('duke', 2, [new Block('b1', 'One.'), new Block('b2', 'Two!')])->version);
        self::assertSame(4, $this->wiki->write('duke', 3, [new Block('b1', 'One.')])->version);
        self::assertSame(5, $this->wiki->write('duke', 4, [new Block('b1', 'One.'), new Block('b3', 'Three.')])->version);
    }

    public function testABlockHiddenBehindASecretNotOfTheCampaignIsRefused(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');

        $this->expectException(WikiRefused::class);
        $this->expectExceptionMessageIsOrContains('The secret far is not one of the campaign c1.');

        $this->wiki->write('duke', 1, [new Block('b1', 'One.'), new Block('b2', 'Far.', 'far')]);
    }

    public function testBlocksOutOfBoundsAreRefusedBeforeAnything(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');

        $this->expectException(InvalidWiki::class);

        $this->wiki->write('duke', 1, [new Block('b1', 'One.'), new Block('b1', 'Two.')]);
    }

    public function testAPageIsHiddenAndShown(): void
    {
        $this->wiki->create('cult', 'c1', 'The Cult');
        $this->observed->clear();

        self::assertSame('cult', $this->wiki->hide('cult', 1, 'cult')->secret);
        self::assertSame(2, $this->wiki->hide('cult', 2, 'cult')->version, 'Hiding it again changes nothing.');
        self::assertSame('duke-ghoul', $this->wiki->hide('cult', 2, 'duke-ghoul')->secret);
        self::assertNull($this->wiki->hide('cult', 3, null)->secret);
        self::assertSame(4, $this->wiki->hide('cult', 4, null)->version);
        self::assertCount(3, $this->observed->events);
    }

    public function testHidingBehindASecretNotOfTheCampaignIsRefused(): void
    {
        $this->wiki->create('cult', 'c1', 'The Cult');

        $this->expectException(WikiRefused::class);

        $this->wiki->hide('cult', 1, 'far');
    }

    public function testAPageIsRemovedWithItsAppearancesAndItsNamesFreed(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');
        $this->wiki->appear('duke', new Appearance('session', 's4'));

        $this->observed->clear();

        $this->wiki->remove('duke', 1);

        self::assertNull($this->store->page('duke'));
        self::assertSame([], $this->store->appearances('duke'));
        self::assertEquals([new PageRemoved('duke', 'c1')], $this->observed->events);
        self::assertSame('again', $this->wiki->create('again', 'c1', 'Duke')->id);
    }

    public function testRemovingAMissingPageIsNotFound(): void
    {
        $this->expectException(PageNotFound::class);

        $this->wiki->remove('nowhere', 1);
    }

    public function testAPageAppearsOnceInEachPlace(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');
        $this->observed->clear();

        self::assertTrue($this->wiki->appear('duke', new Appearance('session', 's4')));
        self::assertFalse($this->wiki->appear('duke', new Appearance('session', 's4', 'cult')));
        self::assertTrue($this->wiki->appear('duke', new Appearance('handout', 'h1', 'cult')));

        self::assertEquals([new Appearance('session', 's4'), new Appearance('handout', 'h1', 'cult')], $this->store->appearances('duke'));
        self::assertEquals([
            new AppearanceAdded('duke', 'c1', 'session', 's4'),
            new AppearanceAdded('duke', 'c1', 'handout', 'h1'),
        ], $this->observed->events);
    }

    public function testAnAppearanceTheStoreKeptMeanwhileIsNotToldTwice(): void
    {
        $store = new class extends DelegatingWikiStore {
            #[Override]
            public function addAppearance(string $page, Appearance $appearance): bool
            {
                return false;
            }
        };
        $observed = new Observed();
        $wiki = new Wiki($store, new Knowledge(new InMemoryKnowledgeStore()), $observed);
        $wiki->create('duke', 'c1', 'Duke');

        $observed->clear();

        self::assertFalse($wiki->appear('duke', new Appearance('session', 's4')));
        self::assertSame([], $observed->events);
    }

    public function testAPageHolds1000Appearances(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');

        foreach (range(1, 999) as $index) {
            $this->store->addAppearance('duke', new Appearance('session', 's'.$index));
        }

        self::assertTrue($this->wiki->appear('duke', new Appearance('session', 's1000')));
        self::assertFalse($this->wiki->appear('duke', new Appearance('session', 's1')), 'One kept already is no refusal.');

        $this->expectException(WikiRefused::class);
        $this->expectExceptionMessageIsOrContains('The page duke holds 1000 appearances already.');

        $this->wiki->appear('duke', new Appearance('session', 's1001'));
    }

    public function testAnAppearanceBehindASecretNotOfTheCampaignIsRefused(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');

        try {
            $this->wiki->appear('duke', new Appearance('session', 's4', 'far'));
            self::fail('The secret is not one of the campaign.');
        } catch (WikiRefused) {
            self::assertSame([], $this->store->appearances('duke'));
        }
    }

    public function testAnAppearanceOfAMissingPageIsNotFound(): void
    {
        $this->expectException(PageNotFound::class);

        $this->wiki->appear('nowhere', new Appearance('session', 's4'));
    }

    public function testAnAppearanceIsTakenBack(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke');
        $this->wiki->appear('duke', new Appearance('session', 's4'));

        $this->observed->clear();

        self::assertTrue($this->wiki->disappear('duke', 'session', 's4'));
        self::assertFalse($this->wiki->disappear('duke', 'session', 's4'));
        self::assertSame([], $this->store->appearances('duke'));
        self::assertEquals([new AppearanceRemoved('duke', 'c1', 'session', 's4')], $this->observed->events);
    }

    public function testTakingBackAnAppearanceOfAMissingPageIsNotFound(): void
    {
        $this->expectException(PageNotFound::class);

        $this->wiki->disappear('nowhere', 'session', 's4');
    }

    public function testAReaderSeesTheBlocksWhoseSecretItKnows(): void
    {
        $this->world();
        $wren = new KnowledgeSnapshot('c1', false, ['duke-ghoul' => null]);
        $bo = new KnowledgeSnapshot('c1', false, []);

        self::assertSame(['b1', 'b2'], $this->blockIds($this->wiki->read('duke', $wren)));
        self::assertSame(['b1'], $this->blockIds($this->wiki->read('duke', $bo)));
        self::assertSame(['b1', 'b2', 'b3'], $this->blockIds($this->wiki->read('duke', $this->gm)));
    }

    public function testAViewHoldsThePageAsItsReaderSeesIt(): void
    {
        $this->world();
        $view = $this->wiki->read('duke', $this->gm);

        self::assertSame(['duke', 'c1', 'Duke Orlo', PageKind::Person, ['The Duke'], null], [$view->id, $view->campaign, $view->title, $view->kind, $view->aliases, $view->secret]);
        self::assertSame('duke-ghoul', $view->blocks[1]->secret);
        self::assertNull($view->blocks[0]->secret);
    }

    public function testMentionsAreLinksForTheirReader(): void
    {
        $this->world();
        $bo = new KnowledgeSnapshot('c1', false, []);
        $cultist = new KnowledgeSnapshot('c1', false, ['cult' => null]);

        // b1: "Rules [[The Inn|the inn]] and fears [[The Cult]], [[Count Ash]] and [[the duke]]."
        self::assertEquals([
            Segment::text('Rules '),
            Segment::link('the inn', 'inn'),
            Segment::text(' and fears '),
            Segment::text('The Cult'),
            Segment::text(', '),
            Segment::text('Count Ash'),
            Segment::text(' and '),
            Segment::link('the duke', 'duke'),
            Segment::text('.'),
        ], $this->wiki->read('duke', $bo)->blocks[0]->segments, 'A secret page and a name no page holds read alike.');

        self::assertSame(SegmentKind::Link, $this->wiki->read('duke', $cultist)->blocks[0]->segments[3]->kind);
        self::assertSame('cult', $this->wiki->read('duke', $cultist)->blocks[0]->segments[3]->page);

        $gm = $this->wiki->read('duke', $this->gm)->blocks[0]->segments;
        self::assertEquals(Segment::link('The Cult', 'cult'), $gm[3]);
        self::assertEquals(Segment::wanted('Count Ash'), $gm[5], 'The game master sees the name no page holds.');
    }

    public function testAPageWithoutMentionsAsksNoNames(): void
    {
        $store = new class extends DelegatingWikiStore {
            public int $asked = 0;

            #[Override]
            public function pagesNamed(string $campaign, array $keys): array
            {
                ++$this->asked;

                return parent::pagesNamed($campaign, $keys);
            }
        };
        $wiki = new Wiki($store, new Knowledge(new InMemoryKnowledgeStore()));
        $wiki->create('inn', 'c1', 'Inn');
        $wiki->write('inn', 1, [new Block('b', 'Plain.'), new Block('c', 'Again.')]);

        $store->asked = 0;

        $view = $wiki->read('inn', new KnowledgeSnapshot('c1', true, []));

        self::assertSame(0, $store->asked);
        self::assertEquals([Segment::text('Plain.')], $view->blocks[0]->segments);

        $wiki->write('inn', 2, [new Block('b', '[[Inn]] and [[inn]]'), new Block('c', '[[Inn]] and [[Bo]]')]);
        $wiki->read('inn', new KnowledgeSnapshot('c1', true, []));
        self::assertSame(1, $store->asked, 'Every name of the page is asked at once.');
    }

    public function testASecretPageIsNotFoundForWhoDoesNotKnowIt(): void
    {
        $this->world();

        self::assertSame('cult', $this->wiki->read('cult', new KnowledgeSnapshot('c1', false, ['cult' => null]))->id);
        self::assertSame('cult', $this->wiki->read('cult', $this->gm)->secret);

        $this->expectException(PageNotFound::class);
        $this->expectExceptionMessageIsOrContains('No page cult.');

        $this->wiki->read('cult', new KnowledgeSnapshot('c1', false, []));
    }

    public function testAPageOfAnotherCampaignIsNotFound(): void
    {
        $this->world();

        $this->expectException(PageNotFound::class);

        $this->wiki->read('duke', new KnowledgeSnapshot('c2', true, []));
    }

    public function testAMissingPageIsNotFoundForAReader(): void
    {
        $this->expectException(PageNotFound::class);

        $this->wiki->read('nowhere', $this->gm);
    }

    public function testTheIndexListsThePagesTheReaderSees(): void
    {
        $this->world();

        self::assertEquals([new PageLink('duke', 'Duke Orlo', PageKind::Person), new PageLink('inn', 'The Inn', PageKind::Place)], $this->wiki->index('c1', new KnowledgeSnapshot('c1', false, [])));
        self::assertSame(['duke', 'inn', 'cult'], array_map(static fn (PageLink $link): string => $link->id, $this->wiki->index('c1', $this->gm)));
        self::assertSame([], $this->wiki->index('c2', $this->gm), 'A snapshot reads its own campaign only.');
    }

    public function testANameResolvesToAPageTheReaderSees(): void
    {
        $this->world();
        $bo = new KnowledgeSnapshot('c1', false, []);

        self::assertEquals(new PageLink('duke', 'Duke Orlo', PageKind::Person), $this->wiki->resolve('c1', '  THE   duke ', $bo));
        self::assertNull($this->wiki->resolve('c1', 'The Cult', $bo));
        self::assertSame('cult', $this->wiki->resolve('c1', 'The Cult', $this->gm)?->id);
        self::assertNull($this->wiki->resolve('c1', 'Nobody', $this->gm));
        self::assertNull($this->wiki->resolve('c2', 'The Duke', $this->gm));
        self::assertNull($this->wiki->resolve('c1', "\xC3\x28", $this->gm));
    }

    public function testMentionedInListsThePagesThatMentionAPageWhereTheReaderSeesIt(): void
    {
        $this->world();
        $bo = new KnowledgeSnapshot('c1', false, []);
        $wren = new KnowledgeSnapshot('c1', false, ['duke-ghoul' => null]);
        $cultist = new KnowledgeSnapshot('c1', false, ['cult' => null]);

        // The inn mentions the duke in an open block; the cult page, secret, mentions him; the duke mentions himself.
        self::assertSame(['inn'], $this->ids($this->wiki->mentionedIn('duke', $bo)));
        self::assertSame(['inn', 'cult'], $this->ids($this->wiki->mentionedIn('duke', $cultist)));
        self::assertSame(['inn', 'cult'], $this->ids($this->wiki->mentionedIn('duke', $this->gm)));

        // Only b2 of the duke, behind duke-ghoul, mentions the tower.
        $this->wiki->create('tower', 'c1', 'The Tower', PageKind::Place);
        self::assertSame([], $this->ids($this->wiki->mentionedIn('tower', $bo)));
        self::assertSame(['duke'], $this->ids($this->wiki->mentionedIn('tower', $wren)));
        self::assertSame(['duke'], $this->ids($this->wiki->mentionedIn('inn', $bo)));
    }

    public function testMentionedInOfAPageTheReaderMayNotReadIsNotFound(): void
    {
        $this->world();

        $this->expectException(PageNotFound::class);

        $this->wiki->mentionedIn('cult', new KnowledgeSnapshot('c1', false, []));
    }

    public function testAppearancesAreThoseTheReaderSees(): void
    {
        $this->world();
        $this->wiki->appear('duke', new Appearance('session', 's4'));
        $this->wiki->appear('duke', new Appearance('session', 's5', 'cult'));

        self::assertEquals([new Appearance('session', 's4')], $this->wiki->appearances('duke', new KnowledgeSnapshot('c1', false, [])));
        self::assertCount(2, $this->wiki->appearances('duke', new KnowledgeSnapshot('c1', false, ['cult' => null])));

        $this->expectException(PageNotFound::class);

        $this->wiki->appearances('cult', new KnowledgeSnapshot('c1', false, []));
    }

    public function testTheExportHoldsEveryPageTheReaderSeesAsItSeesIt(): void
    {
        $this->world();
        $bo = new KnowledgeSnapshot('c1', false, []);

        $export = $this->wiki->export('c1', $bo);

        self::assertSame(['duke', 'inn'], array_map(static fn (PageView $view): string => $view->id, $export));
        self::assertEquals($this->wiki->read('duke', $bo), $export[0]);
        self::assertCount(3, $this->wiki->export('c1', $this->gm));
        self::assertSame([], $this->wiki->export('c2', $this->gm));
    }

    public function testAReaderOfOneCampaignReadsNothingOfAnotherWhateverItAsks(): void
    {
        $this->world();
        $this->wiki->create('far-place', 'c2', 'Far Place');
        $this->wiki->write('far-place', 1, [new Block('f1', 'Near [[Far Place]].')]);

        self::assertSame([], $this->wiki->index('c2', $this->gm));
        self::assertNull($this->wiki->resolve('c2', 'Far Place', $this->gm));
        self::assertSame([], $this->wiki->export('c2', $this->gm));
        self::assertSame('far-place', $this->wiki->resolve('c2', 'Far Place', new KnowledgeSnapshot('c2', true, []))?->id);
    }

    public function testWhatTheReaderSeesIsListedFromZeroWhateverIsHiddenBefore(): void
    {
        $this->wiki->create('hidden', 'c1', 'Hidden', secret: 'cult');
        $this->wiki->create('open', 'c1', 'Open');
        $this->wiki->create('late', 'c1', 'Late');
        $this->wiki->appear('open', new Appearance('session', 's1', 'cult'));
        $this->wiki->appear('open', new Appearance('session', 's2'));

        $bo = new KnowledgeSnapshot('c1', false, []);

        self::assertSame([0, 1], array_keys($this->wiki->index('c1', $bo)));
        self::assertSame(['open', 'late'], array_map(static fn (PageLink $link): string => $link->id, $this->wiki->index('c1', $bo)));
        self::assertSame([0], array_keys($this->wiki->appearances('open', $bo)));
        self::assertEquals([new Appearance('session', 's2')], $this->wiki->appearances('open', $bo));
    }

    public function testTheNamesAskedOfTheStoreAreAList(): void
    {
        $store = new class extends DelegatingWikiStore {
            public bool $list = true;

            #[Override]
            public function pagesNamed(string $campaign, array $keys): array
            {
                $this->list = $this->list && [] === array_diff_key($keys, array_keys($keys));

                return parent::pagesNamed($campaign, $keys);
            }
        };
        $wiki = new Wiki($store, new Knowledge(new InMemoryKnowledgeStore()));
        $wiki->create('inn', 'c1', 'Inn');
        $wiki->write('inn', 1, [new Block('b', '[[Inn]] and [[Bo]]')]);

        $wiki->read('inn', new KnowledgeSnapshot('c1', true, []));

        self::assertTrue($store->list);
    }

    private function world(): void
    {
        $this->wiki->create('duke', 'c1', 'Duke Orlo', PageKind::Person, ['The Duke']);
        $this->wiki->create('inn', 'c1', 'The Inn', PageKind::Place);
        $this->wiki->create('cult', 'c1', 'The Cult', PageKind::Faction, secret: 'cult');
        $this->wiki->write('duke', 1, [
            new Block('b1', 'Rules [[The Inn|the inn]] and fears [[The Cult]], [[Count Ash]] and [[the duke]].'),
            new Block('b2', 'Feeds at [[The Inn]] by night, sleeps in [[The Tower]].', 'duke-ghoul'),
            new Block('b3', 'Leads the cult.', 'cult'),
        ]);
        $this->wiki->write('inn', 1, [new Block('i1', 'Owned by [[Duke Orlo]].')]);
        $this->wiki->write('cult', 1, [new Block('k1', 'Serves [[The Duke]].')]);

        $this->observed->clear();
    }

    /**
     * @return list<string>
     */
    private function blockIds(PageView $view): array
    {
        return array_map(static fn (BlockView $block): string => $block->id, $view->blocks);
    }

    /**
     * @param list<PageLink> $links
     *
     * @return list<string>
     */
    private function ids(array $links): array
    {
        return array_map(static fn (PageLink $link): string => $link->id, $links);
    }
}
