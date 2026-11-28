<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Throwable;
use Tilttek\HomebrewHub\Draft;
use Tilttek\HomebrewHub\Event\EndorsementWithdrawn;
use Tilttek\HomebrewHub\Event\HomebrewEndorsed;
use Tilttek\HomebrewHub\Event\HomebrewRemixed;
use Tilttek\HomebrewHub\Event\HomebrewRetired;
use Tilttek\HomebrewHub\Event\ReleasePublished;
use Tilttek\HomebrewHub\Exception\HomebrewConflict;
use Tilttek\HomebrewHub\Exception\HomebrewException;
use Tilttek\HomebrewHub\Exception\HomebrewNotFound;
use Tilttek\HomebrewHub\Exception\HomebrewRefused;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Homebrew;
use Tilttek\HomebrewHub\HomebrewHub;
use Tilttek\HomebrewHub\HomebrewSearch;
use Tilttek\HomebrewHub\Licence;
use Tilttek\HomebrewHub\Origin;
use Tilttek\HomebrewHub\Release;
use Tilttek\HomebrewHub\SearchOrder;
use Tilttek\HomebrewHub\Store\InMemoryHomebrewStore;
use Tilttek\HomebrewHub\Tests\Unit\Fixture\Observed;
use Tilttek\HomebrewHub\View\HomebrewCard;
use Tilttek\TableRules\Rule;

#[CoversClass(HomebrewHub::class)]
#[CoversClass(HomebrewNotFound::class)]
#[CoversClass(HomebrewRefused::class)]
#[CoversClass(HomebrewConflict::class)]
#[CoversClass(InMemoryHomebrewStore::class)]
#[CoversClass(ReleasePublished::class)]
#[CoversClass(HomebrewRemixed::class)]
#[CoversClass(HomebrewEndorsed::class)]
#[CoversClass(EndorsementWithdrawn::class)]
#[CoversClass(HomebrewRetired::class)]
final class HomebrewHubTest extends TestCase
{
    private MockClock $now;

    private Observed $observed;

    private InMemoryHomebrewStore $store;

    private HomebrewHub $hub;

    protected function setUp(): void
    {
        $this->now = new MockClock(new DateTimeImmutable('2027-02-01 10:00:00', new DateTimeZone('UTC')));
        $this->observed = new Observed();
        $this->store = new InMemoryHomebrewStore();
        $this->hub = new HomebrewHub($this->store, $this->now, $this->observed);
    }

    public function testTheFirstPublicationMakesTheHomebrew(): void
    {
        $homebrew = $this->hub->publish('gritty', 'author-1', $this->draft('Rests take a week.', summary: 'Grim.', tags: ['grim']));

        self::assertSame(1, $homebrew->version);
        self::assertSame('author-1', $homebrew->author);
        self::assertSame('Gritty healing', $homebrew->title);
        self::assertSame('Grim.', $homebrew->summary);
        self::assertSame(['grim'], $homebrew->tags);
        self::assertCount(1, $homebrew->releases);
        self::assertSame(1, $homebrew->latest()->number());
        self::assertSame('author-1', $homebrew->latest()->publishedBy());
        self::assertSame('2027-02-01T10:00:00+00:00', $homebrew->latest()->publishedAt()->format(\DATE_ATOM));
        self::assertSame(Licence::Attribution, $homebrew->latest()->licence);
        self::assertSame([], $homebrew->lineage);
        self::assertEquals([new ReleasePublished('gritty', 1)], $this->observed->take());
        self::assertSame($homebrew, $this->hub->homebrew('gritty'));
        self::assertSame($homebrew->latest(), $this->hub->release('gritty', 1));
    }

    public function testTheAuthorPublishesTheNextRelease(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rests take a week.'));
        $this->now->sleep(60);
        $homebrew = $this->hub->publish('gritty', 'author-1', $this->draft('Rests take two weeks.', title: 'Grittier healing', note: 'Longer rests.', tags: ['grim']));

        self::assertSame(2, $homebrew->version);
        self::assertSame(2, $homebrew->latest()->number());
        self::assertSame('Grittier healing', $homebrew->title);
        self::assertSame(['grim'], $homebrew->tags);
        self::assertSame('Longer rests.', $homebrew->latest()->note());
        self::assertSame('2027-02-01T10:01:00+00:00', $homebrew->latest()->publishedAt()->format(\DATE_ATOM));
        self::assertEquals([new ReleasePublished('gritty', 1), new ReleasePublished('gritty', 2)], $this->observed->take());
    }

    public function testALicenceChangeAloneIsANewRelease(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rests take a week.'));
        $homebrew = $this->hub->publish('gritty', 'author-1', $this->draft('Rests take a week.', licence: Licence::PublicDomain));

        self::assertSame(Licence::PublicDomain, $homebrew->latest()->licence);
    }

    public function testTheSameReleaseAgainIsRefused(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rests take a week.'));
        $this->observed->take();

        $this->expectRefusal('The latest release of the homebrew gritty is already that.');

        try {
            $this->hub->publish('gritty', 'author-1', $this->draft('Rests take a week.', note: 'Only the note.'));
        } finally {
            self::assertSame([], $this->observed->take());
            self::assertSame(1, $this->hub->homebrew('gritty')->version);
        }
    }

    public function testOnlyTheAuthorPublishes(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rests take a week.'));

        $this->expectRefusal('Only the author of the homebrew gritty publishes it.');

        $this->hub->publish('gritty', 'author-2', $this->draft('Rests take two weeks.'));
    }

    public function testARetiredHomebrewIsNotPublished(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rests take a week.'));
        $this->hub->retire('gritty', 'author-1');

        $this->expectRefusal('The homebrew gritty is retired.');

        $this->hub->publish('gritty', 'author-1', $this->draft('Rests take two weeks.'));
    }

    public function testAHomebrewHasAtMostTheMostReleases(): void
    {
        for ($release = 1; $release <= Homebrew::MAX_RELEASES; ++$release) {
            $this->hub->publish('gritty', 'author-1', $this->draft('Rest '.$release.'.'));
        }

        self::assertSame(50, $this->hub->homebrew('gritty')->latest()->number());
        $this->expectRefusal('The homebrew gritty has the most releases.');

        $this->hub->publish('gritty', 'author-1', $this->draft('Rest 51.'));
    }

    public function testAPublicationChecksTheIdentifiers(): void
    {
        try {
            $this->hub->publish(str_repeat('h', 49), 'author-1', $this->draft('Rest.'));
            self::fail('A long identifier is refused.');
        } catch (InvalidHomebrew $invalidHomebrew) {
            self::assertStringStartsWith('The identifier of a homebrew is 1 to 48', $invalidHomebrew->getMessage());
        }

        $this->expectException(InvalidHomebrew::class);
        $this->expectExceptionMessageIsOrContains('The identifier of an author is 1 to 128');

        $this->hub->publish('gritty', 'author@example', $this->draft('Rest.'));
    }

    public function testARemixCreditsItsSourceAndItsLineage(): void
    {
        $this->hub->publish('original', 'author-1', $this->draft('Rests take a week.', title: 'Original'));
        $this->hub->publish('original', 'author-1', $this->draft('Rests take two weeks.', title: 'Original'));

        $first = $this->hub->remix('first', 'author-2', 'original', 1, $this->draft('Rests take three days.', title: 'First remix'));
        $this->observed->take();
        $second = $this->hub->remix('second', 'author-3', 'first', 1, $this->draft('Rests take a day.', title: 'Second remix', licence: Licence::PublicDomain));

        self::assertEquals([new Origin('original', 1, 'author-1', 'Original', Licence::Attribution)], $first->lineage);
        self::assertEquals([
            new Origin('original', 1, 'author-1', 'Original', Licence::Attribution),
            new Origin('first', 1, 'author-2', 'First remix', Licence::Attribution),
        ], $second->lineage);
        self::assertSame('author-3', $second->author);
        self::assertSame(1, $second->version);
        self::assertSame(Licence::PublicDomain, $second->latest()->licence);
        self::assertSame('Rests take a day.', $second->latest()->rules()[0]->text);
        self::assertEquals([new HomebrewRemixed('second', 'first', 1), new ReleasePublished('second', 1)], $this->observed->take());
    }

    public function testARemixStartsFromTheReleaseItRemixes(): void
    {
        $this->hub->publish('original', 'author-1', $this->draft('Rests take a week.', title: 'Original'));
        $source = $this->hub->release('original', 1);
        $remix = $this->hub->remix('fork', 'author-2', 'original', 1, Draft::fromRelease($source, 'Fork'));

        self::assertSame($source->rules(), $remix->latest()->rules());
        self::assertSame('Fork', $remix->title);
    }

    public function testARemixKeepsToTheLicenceOfItsSource(): void
    {
        $this->hub->publish('shared', 'author-1', $this->draft('Rest.', licence: Licence::AttributionShareAlike));

        $remix = $this->hub->remix('alike', 'author-2', 'shared', 1, $this->draft('Rest more.', licence: Licence::AttributionShareAlike));
        self::assertSame(Licence::AttributionShareAlike, $remix->latest()->licence);

        $this->expectRefusal('The licence of the homebrew shared does not allow a remix under cc-by.');

        $this->hub->remix('other', 'author-2', 'shared', 1, $this->draft('Rest more.'));
    }

    public function testTheAuthorRemixesTheirOwnHomebrewUnderAnyLicence(): void
    {
        $this->hub->publish('closed', 'author-1', $this->draft('Rest.', licence: Licence::AllRightsReserved));

        $remix = $this->hub->remix('open', 'author-1', 'closed', 1, $this->draft('Rest more.', licence: Licence::PublicDomain));

        self::assertSame(Licence::PublicDomain, $remix->latest()->licence);
        self::assertSame(Licence::AllRightsReserved, $remix->source()?->licence);
    }

    public function testAReleaseOfARemixKeepsToTheLicenceOfItsSource(): void
    {
        $this->hub->publish('shared', 'author-1', $this->draft('Rest.', licence: Licence::AttributionNonCommercial));
        $this->hub->remix('remix', 'author-2', 'shared', 1, $this->draft('Rest more.', licence: Licence::AttributionNonCommercial));
        self::assertSame(2, $this->hub->publish('remix', 'author-2', $this->draft('Rest again.', licence: Licence::AttributionNonCommercialShareAlike))->latest()->number());

        $this->expectRefusal('The licence of the homebrew shared does not allow a remix under cc-by.');

        $this->hub->publish('remix', 'author-2', $this->draft('Rest at last.'));
    }

    public function testAReleaseOfARemixOfOnesOwnHomebrewTakesAnyLicence(): void
    {
        $this->hub->publish('closed', 'author-1', $this->draft('Rest.', licence: Licence::AllRightsReserved));
        $this->hub->remix('open', 'author-1', 'closed', 1, $this->draft('Rest more.', licence: Licence::AllRightsReserved));

        self::assertSame(Licence::PublicDomain, $this->hub->publish('open', 'author-1', $this->draft('Rest again.', licence: Licence::PublicDomain))->latest()->licence);
    }

    public function testARemixIsRefusedWhenItCannotBeMade(): void
    {
        $this->hub->publish('original', 'author-1', $this->draft('Rest.'));
        $this->hub->publish('taken', 'author-2', $this->draft('Rest.'));

        $this->assertThrows(HomebrewNotFound::class, 'No homebrew has the identifier missing.', fn (): Homebrew => $this->hub->remix('fork', 'author-2', 'missing', 1, $this->draft('Rest.')));
        $this->assertThrows(HomebrewNotFound::class, 'The homebrew original has no release 2.', fn (): Homebrew => $this->hub->remix('fork', 'author-2', 'original', 2, $this->draft('Rest.')));
        $this->assertThrows(HomebrewRefused::class, 'A homebrew has the identifier taken.', fn (): Homebrew => $this->hub->remix('taken', 'author-2', 'original', 1, $this->draft('Rest.')));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a homebrew is 1 to 48', fn (): Homebrew => $this->hub->remix(str_repeat('h', 49), 'author-2', 'original', 1, $this->draft('Rest.')));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of an author is 1 to 128', fn (): Homebrew => $this->hub->remix('fork', 'a b', 'original', 1, $this->draft('Rest.')));

        $this->hub->retire('original', 'author-1');
        $this->assertThrows(HomebrewRefused::class, 'The homebrew original is retired.', fn (): Homebrew => $this->hub->remix('fork', 'author-2', 'original', 1, $this->draft('Rest.')));
        self::assertNull($this->store->homebrew('fork'));
    }

    public function testARemixChainHasAtMostTheMostCredits(): void
    {
        $this->hub->publish('h0', 'author-0', $this->draft('Rest.'));
        for ($remix = 1; $remix <= Homebrew::MAX_LINEAGE; ++$remix) {
            $this->hub->remix('h'.$remix, 'author-'.$remix, 'h'.($remix - 1), 1, $this->draft('Rest '.$remix.'.'));
        }

        self::assertCount(10, $this->hub->homebrew('h10')->lineage);
        $this->expectRefusal('The homebrew h10 credits the most homebrews already.');

        $this->hub->remix('h11', 'author-11', 'h10', 1, $this->draft('Rest 11.'));
    }

    public function testAMemberEndorsesAHomebrewOnce(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rest.'));
        $this->observed->take();

        $endorsed = $this->hub->endorse('gritty', 'member-1');
        self::assertSame(['member-1'], $endorsed->endorsers);
        self::assertSame(2, $endorsed->version);
        self::assertEquals([new HomebrewEndorsed('gritty', 'member-1')], $this->observed->take());

        $again = $this->hub->endorse('gritty', 'member-1');
        self::assertSame($endorsed, $again);
        self::assertSame([], $this->observed->take());

        $withdrawn = $this->hub->withdrawEndorsement('gritty', 'member-1');
        self::assertSame([], $withdrawn->endorsers);
        self::assertSame(3, $withdrawn->version);
        self::assertEquals([new EndorsementWithdrawn('gritty', 'member-1')], $this->observed->take());

        self::assertSame($withdrawn, $this->hub->withdrawEndorsement('gritty', 'member-1'));
        self::assertSame([], $this->observed->take());
    }

    public function testAnEndorsementIsRefusedWhenItCannotBeGiven(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rest.'));
        $this->hub->endorse('gritty', 'member-1');

        $this->assertThrows(HomebrewRefused::class, 'The author of a homebrew does not endorse it.', fn (): Homebrew => $this->hub->endorse('gritty', 'author-1'));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a member is 1 to 128', fn (): Homebrew => $this->hub->endorse('gritty', 'a@b'));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a member is 1 to 128', fn (): Homebrew => $this->hub->withdrawEndorsement('gritty', 'a@b'));
        $this->assertThrows(HomebrewNotFound::class, 'No homebrew has the identifier missing.', fn (): Homebrew => $this->hub->endorse('missing', 'member-1'));

        $this->hub->retire('gritty', 'author-1');
        $this->assertThrows(HomebrewRefused::class, 'The homebrew gritty is retired.', fn (): Homebrew => $this->hub->endorse('gritty', 'member-2'));
        self::assertSame($this->hub->homebrew('gritty'), $this->hub->endorse('gritty', 'member-1'));
        self::assertSame([], $this->hub->withdrawEndorsement('gritty', 'member-1')->endorsers);
    }

    public function testAHomebrewHasAtMostTheMostEndorsements(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rest.'));
        $full = $this->hub->homebrew('gritty');
        $endorsers = array_map(static fn (int $member): string => 'm'.$member, range(1, Homebrew::MAX_ENDORSEMENTS));
        $this->store->save(new Homebrew('gritty', 'author-1', $full->title, $full->releases, endorsers: $endorsers, version: 1));

        $this->expectRefusal('The homebrew gritty has the most endorsements.');

        $this->hub->endorse('gritty', 'member-1');
    }

    public function testTheAuthorRetiresTheHomebrewOnce(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rest.'));
        $this->observed->take();
        $this->now->sleep(3_600);

        $this->assertThrows(HomebrewRefused::class, 'Only the author of the homebrew gritty retires it.', fn (): Homebrew => $this->hub->retire('gritty', 'author-2'));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of an author is 1 to 128', fn (): Homebrew => $this->hub->retire('gritty', ''));

        $retired = $this->hub->retire('gritty', 'author-1');
        self::assertTrue($retired->isRetired());
        self::assertSame('2027-02-01T11:00:00+00:00', $retired->retiredAt?->format(\DATE_ATOM));
        self::assertSame(2, $retired->version);
        self::assertEquals([new HomebrewRetired('gritty')], $this->observed->take());

        self::assertSame($retired, $this->hub->retire('gritty', 'author-1'));
        self::assertSame([], $this->observed->take());
    }

    public function testASearchGivesCardsInItsOrder(): void
    {
        $this->hub->publish('a-old', 'author-1', $this->draft('Rest.', tags: ['grim'], system: 'srd-5'));
        $this->now->sleep(60);
        $this->hub->publish('b-new', 'author-2', $this->draft('Rest.', system: 'srd-5'));
        $this->now->sleep(60);
        $this->hub->publish('c-other', 'author-1', $this->draft('Rest.', system: 'other'));
        $this->hub->endorse('a-old', 'member-1');
        $this->hub->publish('d-retired', 'author-1', $this->draft('Rest.', system: 'srd-5'));
        $this->hub->retire('d-retired', 'author-1');

        $ids = static fn (array $cards): array => array_map(static fn (HomebrewCard $card): string => $card->id, $cards);

        self::assertSame(['a-old', 'c-other', 'b-new'], $ids($this->hub->search(new HomebrewSearch())));
        self::assertSame(['c-other', 'b-new', 'a-old'], $ids($this->hub->search(new HomebrewSearch(order: SearchOrder::RecentlyReleased))));
        self::assertSame(['a-old', 'b-new'], $ids($this->hub->search(new HomebrewSearch(system: 'srd-5'))));
        self::assertSame(['a-old', 'd-retired', 'b-new'], $ids($this->hub->search(new HomebrewSearch(system: 'srd-5', includeRetired: true))));
        self::assertSame(['a-old'], $ids($this->hub->search(new HomebrewSearch(tag: 'grim'))));
        self::assertSame(['a-old', 'c-other'], $ids($this->hub->search(new HomebrewSearch(author: 'author-1'))));
        self::assertSame(['c-other'], $ids($this->hub->search(new HomebrewSearch(limit: 1, offset: 1))));
        self::assertSame([], $this->hub->search(new HomebrewSearch(offset: 3)));
    }

    public function testTheDiffSaysWhatChangedBetweenTwoReleases(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rests take a week.'));
        $this->hub->publish('gritty', 'author-1', $this->draft('Rests take two weeks.', variants: ['flanking']));

        $diff = $this->hub->diff('gritty', 1, 2);
        self::assertSame(1, $diff->from);
        self::assertSame(2, $diff->to);
        self::assertSame(['flanking'], $diff->variantsAdded);
        self::assertCount(1, $diff->changed);
        self::assertSame(['flanking'], $this->hub->diff('gritty', 2, 1)->variantsRemoved);

        $this->assertThrows(HomebrewNotFound::class, 'The homebrew gritty has no release 3.', fn (): mixed => $this->hub->diff('gritty', 1, 3));
        $this->assertThrows(HomebrewNotFound::class, 'The homebrew gritty has no release 0.', fn (): mixed => $this->hub->diff('gritty', 0, 2));
    }

    public function testWhatIsNotFoundIsSaid(): void
    {
        $this->assertThrows(HomebrewNotFound::class, 'No homebrew has the identifier missing.', fn (): mixed => $this->hub->homebrew('missing'));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a homebrew is 1 to 48', fn (): mixed => $this->hub->homebrew('a b'));

        $this->hub->publish('gritty', 'author-1', $this->draft('Rest.'));
        $this->assertThrows(HomebrewNotFound::class, 'The homebrew gritty has no release 2.', fn (): mixed => $this->hub->release('gritty', 2));
    }

    public function testAStaleHomebrewIsNotKept(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rest.'));
        $stale = $this->hub->homebrew('gritty');
        $this->hub->endorse('gritty', 'member-1');

        $this->assertThrows(HomebrewConflict::class, 'The homebrew gritty changed since it was read.', fn (): mixed => $this->store->save($stale->withEndorsement('member-2', true)));
        $this->assertThrows(HomebrewConflict::class, 'The homebrew fresh changed since it was read.', fn (): mixed => $this->store->save(new Homebrew('fresh', 'author-1', 'F', $stale->releases, version: 3)));
        self::assertSame(['member-1'], $this->hub->homebrew('gritty')->endorsers);
    }

    public function testEveryReleaseIsKeptWhenANewOneIsPublished(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rests take a week.'));
        $this->hub->publish('gritty', 'author-1', $this->draft('Rests take two weeks.'));

        $homebrew = $this->hub->publish('gritty', 'author-1', $this->draft('Rests take three weeks.'));

        self::assertCount(3, $homebrew->releases);
        self::assertSame([1, 2, 3], array_map(static fn (Release $release): int => $release->number(), $homebrew->releases));
    }

    public function testTheIdentifierOfTheHomebrewIsCheckedBeforeThatOfItsAuthor(): void
    {
        $this->hub->publish('gritty', 'author-1', $this->draft('Rest.'));

        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a homebrew is 1 to 48', fn (): Homebrew => $this->hub->publish('a b', 'a@b', $this->draft('Rest.')));
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a homebrew is 1 to 48', fn (): Homebrew => $this->hub->remix('a b', 'a@b', 'gritty', 1, $this->draft('Rest.')));
    }

    public function testTheMemberIsCheckedBeforeTheHomebrewIsLookedFor(): void
    {
        $this->assertThrows(InvalidHomebrew::class, 'The identifier of a member is 1 to 128', fn (): Homebrew => $this->hub->endorse('missing', 'a@b'));
    }

    public function testEveryExceptionIsAHomebrewException(): void
    {
        self::assertContainsOnlyInstancesOf(HomebrewException::class, [HomebrewNotFound::homebrew('h'), HomebrewNotFound::release('h', 1), HomebrewNotFound::subscription('t', 'h'), HomebrewRefused::because('r'), HomebrewConflict::homebrew('h'), HomebrewConflict::subscription('t', 'h'), InvalidHomebrew::because('i')]);
    }

    public function testAHubWithoutObserverWorks(): void
    {
        $hub = new HomebrewHub(new InMemoryHomebrewStore(), $this->now);

        self::assertSame(1, $hub->publish('gritty', 'author-1', $this->draft('Rest.'))->version);
    }

    /**
     * @param list<string> $variants
     * @param list<string> $tags
     */
    private function draft(
        string $text,
        string $title = 'Gritty healing',
        Licence $licence = Licence::Attribution,
        ?string $note = null,
        ?string $summary = null,
        array $tags = [],
        ?string $system = null,
        array $variants = [],
    ): Draft {
        return new Draft($title, [new Rule('rest', 'Rest', $text, 'healing')], $licence, $variants, $system, $note, $summary, $tags);
    }

    private function expectRefusal(string $message): void
    {
        $this->expectException(HomebrewRefused::class);
        $this->expectExceptionMessageIsOrContains($message);
    }

    /**
     * @param class-string<Throwable> $class
     * @param non-empty-string        $message
     * @param callable(): mixed       $call
     */
    private function assertThrows(string $class, string $message, callable $call): void
    {
        try {
            $call();
        } catch (Throwable $throwable) {
            self::assertInstanceOf($class, $throwable);
            self::assertStringStartsWith($message, $throwable->getMessage());

            return;
        }

        self::fail(\sprintf('%s is thrown.', $class));
    }
}
