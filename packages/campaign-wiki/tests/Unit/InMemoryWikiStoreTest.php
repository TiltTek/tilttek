<?php

declare(strict_types=1);

namespace Tilttek\CampaignWiki\Tests\Unit;

use Override;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\CampaignWiki\Appearance;
use Tilttek\CampaignWiki\Block;
use Tilttek\CampaignWiki\Exception\WikiConflict;
use Tilttek\CampaignWiki\Page;
use Tilttek\CampaignWiki\Store\InMemoryWikiStore;

#[CoversClass(InMemoryWikiStore::class)]
#[CoversClass(WikiConflict::class)]
final class InMemoryWikiStoreTest extends TestCase
{
    private InMemoryWikiStore $store;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryWikiStore();
    }

    public function testNothingIsKeptForAnIdentifierNeverSaved(): void
    {
        self::assertNull($this->store->page('p1'));
        self::assertSame([], $this->store->pages('c1'));
        self::assertSame(0, $this->store->countPages('c1'));
        self::assertSame([], $this->store->pagesNamed('c1', ['duke']));
        self::assertSame([], $this->store->pagesMentioning('c1', ['duke']));
        self::assertSame([], $this->store->appearances('p1'));
    }

    public function testANewPageIsKeptAtVersionOne(): void
    {
        $kept = $this->store->save(new Page('p1', 'c1', 'Duke'));

        self::assertSame(1, $kept->version);
        self::assertSame($kept, $this->store->page('p1'));
        self::assertSame([$kept], $this->store->pages('c1'));
        self::assertSame(1, $this->store->countPages('c1'));
        self::assertSame(0, $this->store->countPages('c2'));
    }

    public function testEachSaveRaisesTheVersionByOne(): void
    {
        $kept = $this->store->save(new Page('p1', 'c1', 'Duke'));
        $again = $this->store->save($kept->with(title: 'Count'));

        self::assertSame(2, $again->version);
        self::assertSame('Count', $this->store->page('p1')?->title);
    }

    public function testANewPageOfAKeptIdentifierIsAConflict(): void
    {
        $this->store->save(new Page('p1', 'c1', 'Duke'));

        $this->expectException(WikiConflict::class);
        $this->expectExceptionMessageIsOrContains('The page p1 changed since it was read.');

        $this->store->save(new Page('p1', 'c1', 'Count'));
    }

    public function testAStalePageIsAConflict(): void
    {
        $kept = $this->store->save(new Page('p1', 'c1', 'Duke'));
        $this->store->save($kept);

        $this->expectException(WikiConflict::class);

        $this->store->save($kept->with(title: 'Count'));
    }

    public function testAPageNeverMovesToAnotherCampaign(): void
    {
        $this->store->save(new Page('p1', 'c1', 'Duke'));

        $this->expectException(WikiConflict::class);

        $this->store->save(new Page('p1', 'c2', 'Duke', version: 1));
    }

    public function testANameAnotherPageOfTheCampaignHoldsIsAConflict(): void
    {
        $this->store->save(new Page('p1', 'c1', 'Duke', aliases: ['Orlo']));
        $this->store->save(new Page('p3', 'c2', 'Orlo'));

        try {
            $this->store->save(new Page('p2', 'c1', 'Count', aliases: ['ORLO']));
            self::fail('The name is held.');
        } catch (WikiConflict $wikiConflict) {
            self::assertSame('Another page of the campaign c1 holds the name "orlo".', $wikiConflict->getMessage());
        }

        self::assertNull($this->store->page('p2'));
        self::assertSame([], $this->store->pagesNamed('c1', ['count']));
    }

    public function testPagesAreFoundByTheKeysOfTheirNames(): void
    {
        $duke = $this->store->save(new Page('p1', 'c1', 'Duke', aliases: ['Orlo']));
        $inn = $this->store->save(new Page('p2', 'c1', 'Inn'));
        $this->store->save(new Page('p3', 'c2', 'Duke'));

        self::assertSame(['orlo' => $duke, 'inn' => $inn], $this->store->pagesNamed('c1', ['orlo', 'nobody', 'inn']));
    }

    public function testARenameFreesTheOldNames(): void
    {
        $kept = $this->store->save(new Page('p1', 'c1', 'Duke', aliases: ['Orlo']));
        $renamed = $this->store->save($kept->with(title: 'Count', aliases: []));

        self::assertSame(['count' => $renamed], $this->store->pagesNamed('c1', ['duke', 'orlo', 'count']));
        self::assertSame(1, $this->store->save(new Page('p2', 'c1', 'Orlo'))->version);
    }

    public function testPagesAreFoundByWhatTheyMention(): void
    {
        $inn = $this->store->save(new Page('p1', 'c1', 'Inn', blocks: [new Block('b', 'Owned by [[Duke]].')]));
        $this->store->save(new Page('p2', 'c1', 'Tower', blocks: [new Block('b', 'Plain.')]));
        $cult = $this->store->save(new Page('p3', 'c1', 'Cult', blocks: [new Block('a', 'No.'), new Block('b', 'Serves [[Orlo]].')]));
        $this->store->save(new Page('p4', 'c2', 'Far', blocks: [new Block('b', '[[Duke]]')]));

        self::assertSame([$inn, $cult], $this->store->pagesMentioning('c1', ['duke', 'orlo']));
        self::assertSame([$cult], $this->store->pagesMentioning('c1', ['orlo']));
    }

    public function testWhatAPageMentionsFollowsItsBlocks(): void
    {
        $inn = $this->store->save(new Page('p1', 'c1', 'Inn', blocks: [new Block('b', 'Owned by [[Duke]].')]));
        $other = $this->store->save(new Page('p2', 'c1', 'Tower', blocks: [new Block('b', 'Near [[Duke]].')]));

        $inn = $this->store->save($inn->with(blocks: [new Block('b', 'Owned by [[Orlo]].')]));

        self::assertSame([$other], $this->store->pagesMentioning('c1', ['duke']));
        self::assertSame([$inn], $this->store->pagesMentioning('c1', ['orlo']));

        $this->store->delete($inn);

        self::assertSame([], $this->store->pagesMentioning('c1', ['orlo']));
        self::assertSame([$other], $this->store->pagesMentioning('c1', ['duke']));
    }

    public function testAPageIsErasedWithItsAppearancesAndNames(): void
    {
        $kept = $this->store->save(new Page('p1', 'c1', 'Duke'));
        $other = $this->store->save(new Page('p2', 'c1', 'Inn'));
        $this->store->addAppearance('p1', new Appearance('session', 's1'));
        $this->store->addAppearance('p2', new Appearance('session', 's1'));

        $this->store->delete($kept);

        self::assertNull($this->store->page('p1'));
        self::assertSame([], $this->store->appearances('p1'));
        self::assertCount(1, $this->store->appearances('p2'));
        self::assertSame(['inn' => $other], $this->store->pagesNamed('c1', ['duke', 'inn']));
    }

    public function testErasingAStalePageIsAConflict(): void
    {
        $kept = $this->store->save(new Page('p1', 'c1', 'Duke'));
        $this->store->save($kept);

        $this->expectException(WikiConflict::class);

        $this->store->delete($kept);
    }

    public function testErasingAPageNeverKeptIsAConflict(): void
    {
        $this->expectException(WikiConflict::class);

        $this->store->delete(new Page('p1', 'c1', 'Duke'));
    }

    public function testAppearancesAreKeptOnceInOrderAndTakenBack(): void
    {
        self::assertTrue($this->store->addAppearance('p1', new Appearance('session', 's1')));
        self::assertTrue($this->store->addAppearance('p1', new Appearance('session', 's2', 'x')));
        self::assertTrue($this->store->addAppearance('p1', new Appearance('handout', 's1')));
        self::assertFalse($this->store->addAppearance('p1', new Appearance('session', 's1', 'y')));

        self::assertEquals([new Appearance('session', 's1'), new Appearance('session', 's2', 'x'), new Appearance('handout', 's1')], $this->store->appearances('p1'));

        self::assertTrue($this->store->removeAppearance('p1', 'session', 's1'));
        self::assertFalse($this->store->removeAppearance('p1', 'session', 's1'));
        self::assertFalse($this->store->removeAppearance('p1', 'session', 's9'));
        self::assertEquals([new Appearance('session', 's2', 'x'), new Appearance('handout', 's1')], $this->store->appearances('p1'));
        self::assertTrue($this->store->removeAppearance('p1', 'handout', 's1'));
        self::assertEquals([new Appearance('session', 's2', 'x')], $this->store->appearances('p1'));
    }
}
