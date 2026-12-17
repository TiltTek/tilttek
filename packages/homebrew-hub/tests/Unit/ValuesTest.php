<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\HomebrewHub\Draft;
use Tilttek\HomebrewHub\Exception\InvalidHomebrew;
use Tilttek\HomebrewHub\Homebrew;
use Tilttek\HomebrewHub\HomebrewSearch;
use Tilttek\HomebrewHub\Internal\Identifier;
use Tilttek\HomebrewHub\Internal\Text;
use Tilttek\HomebrewHub\Licence;
use Tilttek\HomebrewHub\Origin;
use Tilttek\HomebrewHub\Release;
use Tilttek\HomebrewHub\SearchOrder;
use Tilttek\HomebrewHub\Subscription;
use Tilttek\HomebrewHub\View\HomebrewCard;
use Tilttek\HomebrewHub\View\SubscriptionState;
use Tilttek\HomebrewHub\View\SubscriptionView;
use Tilttek\TableRules\Diff\RulebookDiff;
use Tilttek\TableRules\Exception\InvalidRules;
use Tilttek\TableRules\Rule;
use Tilttek\TableRules\RulebookVersion;

#[CoversClass(Draft::class)]
#[CoversClass(Release::class)]
#[CoversClass(Origin::class)]
#[CoversClass(Homebrew::class)]
#[CoversClass(Subscription::class)]
#[CoversClass(HomebrewSearch::class)]
#[CoversClass(HomebrewCard::class)]
#[CoversClass(SubscriptionView::class)]
#[CoversClass(Identifier::class)]
#[CoversClass(Text::class)]
#[CoversClass(InvalidHomebrew::class)]
final class ValuesTest extends TestCase
{
    private DateTimeImmutable $at;

    protected function setUp(): void
    {
        $this->at = new DateTimeImmutable('2027-02-01 10:00:00', new DateTimeZone('UTC'));
    }

    public function testADraftKeepsItsListingAndItsRules(): void
    {
        $draft = new Draft(
            "  Gritty healing \t",
            [new Rule('rest', 'Rest', 'A long rest takes a week.'), new Rule('potions', 'Potions', 'Potions heal half.', 'healing')],
            Licence::Attribution,
            ['slow-healing', 'flanking'],
            'srd-5',
            "Healing is slower.\n\n",
            "\n  Slower healing for a grim campaign.  \r\nRests take longer.\n\n",
            ['grim', 'healing'],
        );

        self::assertSame('Gritty healing', $draft->title);
        self::assertSame("Slower healing for a grim campaign.\nRests take longer.", $draft->summary);
        self::assertSame(['grim', 'healing'], $draft->tags);
        self::assertSame(['flanking', 'slow-healing'], $draft->variants);
        self::assertSame('Healing is slower.', $draft->note);
        self::assertSame('srd-5', $draft->system);
        self::assertSame(Licence::Attribution, $draft->licence);
        self::assertSame([
            'title' => 'Gritty healing',
            'summary' => "Slower healing for a grim campaign.\nRests take longer.",
            'tags' => ['grim', 'healing'],
            'licence' => 'cc-by',
            'system' => 'srd-5',
            'variants' => ['flanking', 'slow-healing'],
            'note' => 'Healing is slower.',
            'rules' => [
                ['id' => 'rest', 'title' => 'Rest', 'text' => 'A long rest takes a week.', 'category' => null],
                ['id' => 'potions', 'title' => 'Potions', 'text' => 'Potions heal half.', 'category' => 'healing'],
            ],
        ], $draft->toArray());
    }

    public function testADraftSortsItsTagsAndDropsAnEmptySummary(): void
    {
        $draft = new Draft('Dice', [new Rule('dice', 'Dice', 'Roll in the open.')], Licence::PublicDomain, summary: " \n\t\n ", tags: ['zeta', 'alpha', 'mid']);

        self::assertNull($draft->summary);
        self::assertSame(['alpha', 'mid', 'zeta'], $draft->tags);
        self::assertSame("One\nTwo\nThree", new Draft('Dice', [new Rule('dice', 'Dice', 'Roll.')], Licence::PublicDomain, summary: "One\rTwo\r\nThree")->summary);
        self::assertNull($draft->note);
        self::assertSame([], $draft->variants);
    }

    public function testADraftBecomesTheVersionOfATablesRules(): void
    {
        $draft = new Draft('Dice', [new Rule('dice', 'Dice', 'Roll in the open.')], Licence::PublicDomain, ['flanking'], 'srd-5', 'First.');
        $version = $draft->toVersion(3, $this->at, 'author-1');

        self::assertSame(3, $version->number);
        self::assertSame($this->at, $version->publishedAt);
        self::assertSame('author-1', $version->publishedBy);
        self::assertSame(['flanking'], $version->variants);
        self::assertSame('srd-5', $version->system);
        self::assertSame('First.', $version->note);
        self::assertTrue($version->requiresAcceptance);
        self::assertSame($draft->rules, $version->rules);
    }

    public function testADraftStartsFromARelease(): void
    {
        $release = new Release(new RulebookVersion(2, [new Rule('dice', 'Dice', 'Roll in the open.')], $this->at, 'author-1', ['flanking'], 'srd-5', 'Second.'), Licence::AttributionShareAlike);

        $same = Draft::fromRelease($release, 'Open dice');
        self::assertSame('Open dice', $same->title);
        self::assertSame(Licence::AttributionShareAlike, $same->licence);
        self::assertSame($release->rules(), $same->rules);
        self::assertSame(['flanking'], $same->variants);
        self::assertSame('srd-5', $same->system);
        self::assertNull($same->note);
        self::assertNull($same->summary);
        self::assertSame([], $same->tags);

        $other = Draft::fromRelease($release, 'Open dice', Licence::PublicDomain, 'Dice for all.', ['dice']);
        self::assertSame(Licence::PublicDomain, $other->licence);
        self::assertSame('Dice for all.', $other->summary);
        self::assertSame(['dice'], $other->tags);
    }

    /**
     * @return iterable<string, array{callable(): mixed, string}>
     */
    public static function invalidDrafts(): iterable
    {
        $rule = new Rule('dice', 'Dice', 'Roll.');

        yield 'empty title' => [static fn (): Draft => new Draft(" \t", [$rule], Licence::PublicDomain), 'The title of a homebrew is empty.'];
        yield 'title on two lines' => [static fn (): Draft => new Draft("Dice\nrules", [$rule], Licence::PublicDomain), 'The title of a homebrew is one line.'];
        yield 'title too long' => [static fn (): Draft => new Draft(str_repeat('é', 121), [$rule], Licence::PublicDomain), 'The title of a homebrew is 120 characters at most.'];
        yield 'title not UTF-8' => [static fn (): Draft => new Draft("\xC3\x28", [$rule], Licence::PublicDomain), 'The title of a homebrew is not valid UTF-8.'];
        yield 'title with a control character' => [static fn (): Draft => new Draft("Dice\x07", [$rule], Licence::PublicDomain), 'The title of a homebrew holds a control character.'];
        yield 'title with a bidirectional override' => [static fn (): Draft => new Draft("Dice\u{202E}", [$rule], Licence::PublicDomain), 'The title of a homebrew holds a control character.'];
        yield 'title with an isolate' => [static fn (): Draft => new Draft("Dice\u{2066}", [$rule], Licence::PublicDomain), 'The title of a homebrew holds a control character.'];
        yield 'title with a delete' => [static fn (): Draft => new Draft("Dice\x7F", [$rule], Licence::PublicDomain), 'The title of a homebrew holds a control character.'];
        yield 'summary too long' => [static fn (): Draft => new Draft('Dice', [$rule], Licence::PublicDomain, summary: str_repeat('é', 1_001)), 'The summary of a homebrew is 1000 characters at most.'];
        yield 'summary of too many lines' => [static fn (): Draft => new Draft('Dice', [$rule], Licence::PublicDomain, summary: implode("\n", array_fill(0, 21, 'a'))), 'The summary of a homebrew is 20 lines at most.'];
        yield 'summary with a control character' => [static fn (): Draft => new Draft('Dice', [$rule], Licence::PublicDomain, summary: "a\x00"), 'The summary of a homebrew holds a control character.'];
        yield 'too many tags' => [static fn (): Draft => new Draft('Dice', [$rule], Licence::PublicDomain, tags: array_map(static fn (int $tag): string => 't'.$tag, range(1, 11))), 'A homebrew has 10 tags at most.'];
        yield 'tag twice' => [static fn (): Draft => new Draft('Dice', [$rule], Licence::PublicDomain, tags: ['dice', 'dice']), 'A tag is given twice.'];
        yield 'tag not an identifier' => [static fn (): Draft => new Draft('Dice', [$rule], Licence::PublicDomain, tags: ['a b']), 'The identifier of a tag is 1 to 48 letters, digits, "_", ".", ":" or "-", starting with a letter.'];
        yield 'tag too long' => [static fn (): Draft => new Draft('Dice', [$rule], Licence::PublicDomain, tags: [str_repeat('t', 49)]), 'The identifier of a tag is 1 to 48 letters, digits, "_", ".", ":" or "-", starting with a letter.'];
        yield 'rule identifier too long' => [static fn (): Draft => new Draft('Dice', [new Rule(str_repeat('r', 80), 'Dice', 'Roll.')], Licence::PublicDomain), 'The identifier of a rule of a homebrew is 79 characters at most.'];
        yield 'nothing' => [static fn (): Draft => new Draft('Dice', [], Licence::PublicDomain), 'A version holds at least one rule or one variant.'];
        yield 'rule twice' => [static fn (): Draft => new Draft('Dice', [$rule, $rule], Licence::PublicDomain), 'The rule dice is given twice.'];
    }

    /**
     * @param callable(): mixed $make
     */
    #[DataProvider('invalidDrafts')]
    public function testADraftOutOfItsBoundsIsRefused(callable $make, string $message): void
    {
        $this->expectException(InvalidHomebrew::class);
        $this->expectExceptionMessageIsOrContains($message);

        $make();
    }

    public function testADraftAtItsBoundsIsTaken(): void
    {
        $draft = new Draft(
            str_repeat('é', 120),
            [new Rule(str_repeat('r', 79), 'Dice', 'Roll.')],
            Licence::PublicDomain,
            summary: implode("\n", array_fill(0, 20, 'a')),
            tags: [...array_map(static fn (int $tag): string => 't'.$tag, range(1, 9)), str_repeat('t', 48)],
        );

        self::assertSame(120, preg_match_all('/./su', $draft->title));
        self::assertCount(10, $draft->tags);
        self::assertSame(19, substr_count((string) $draft->summary, "\n"));
        self::assertSame(1_000, preg_match_all('/./su', (string) new Draft('Dice', [new Rule('dice', 'Dice', 'Roll.')], Licence::PublicDomain, summary: str_repeat('é', 1_000))->summary));
    }

    public function testTheRefusalOfTheTableRulesIsKeptAsTheCause(): void
    {
        try {
            new Draft('Dice', [], Licence::PublicDomain);
            self::fail('An empty draft is refused.');
        } catch (InvalidHomebrew $invalidHomebrew) {
            self::assertInstanceOf(InvalidRules::class, $invalidHomebrew->getPrevious());
        }
    }

    public function testAReleaseReadsItsVersion(): void
    {
        $version = new RulebookVersion(4, [new Rule('dice', 'Dice', 'Roll.')], $this->at, 'author-1', ['flanking'], 'srd-5', 'Fourth.');
        $release = new Release($version, Licence::AttributionNonCommercial);

        self::assertSame(4, $release->number());
        self::assertSame($version->rules, $release->rules());
        self::assertSame(['flanking'], $release->variants());
        self::assertSame('srd-5', $release->system());
        self::assertSame('Fourth.', $release->note());
        self::assertSame($this->at, $release->publishedAt());
        self::assertSame('author-1', $release->publishedBy());
        self::assertSame([
            'number' => 4,
            'licence' => 'cc-by-nc',
            'rules' => [['id' => 'dice', 'title' => 'Dice', 'text' => 'Roll.', 'category' => null]],
            'variants' => ['flanking'],
            'system' => 'srd-5',
            'note' => 'Fourth.',
            'publishedAt' => '2027-02-01T10:00:00+00:00',
            'publishedBy' => 'author-1',
        ], $release->toArray());
    }

    public function testTwoReleasesAreTheSameByTheirRulesAndTheirLicence(): void
    {
        $rules = [new Rule('dice', 'Dice', 'Roll.')];
        $first = new Release(new RulebookVersion(1, $rules, $this->at, 'author-1', note: 'One.'), Licence::Attribution);

        self::assertTrue($first->sameAs(new Release(new RulebookVersion(2, $rules, $this->at->modify('+1 day'), 'author-2', note: 'Two.'), Licence::Attribution)));
        self::assertFalse($first->sameAs(new Release(new RulebookVersion(2, $rules, $this->at, 'author-1'), Licence::PublicDomain)));
        self::assertFalse($first->sameAs(new Release(new RulebookVersion(2, [new Rule('dice', 'Dice', 'Roll twice.')], $this->at, 'author-1'), Licence::Attribution)));
    }

    public function testAReleaseHasAtMostTheHighestNumber(): void
    {
        $rules = [new Rule('dice', 'Dice', 'Roll.')];
        self::assertSame(50, new Release(new RulebookVersion(50, $rules, $this->at, 'author-1'), Licence::PublicDomain)->number());

        $this->expectException(InvalidHomebrew::class);
        $this->expectExceptionMessageIsOrContains('The number of a release is 1 to 50.');

        new Release(new RulebookVersion(51, $rules, $this->at, 'author-1'), Licence::PublicDomain);
    }

    public function testAnOriginKeepsTheCredit(): void
    {
        $origin = new Origin('gritty', 2, 'author-1', ' Gritty healing ', Licence::AttributionShareAlike);

        self::assertSame('Gritty healing', $origin->title);
        self::assertSame(['homebrew' => 'gritty', 'release' => 2, 'author' => 'author-1', 'title' => 'Gritty healing', 'licence' => 'cc-by-sa'], $origin->toArray());
        self::assertSame(1, new Origin('gritty', 1, 'author-1', 'G', Licence::PublicDomain)->release);
        self::assertSame(50, new Origin('gritty', 50, 'author-1', 'G', Licence::PublicDomain)->release);
    }

    /**
     * @return iterable<string, array{callable(): mixed, string}>
     */
    public static function invalidValues(): iterable
    {
        $at = new DateTimeImmutable('2027-02-01 10:00:00', new DateTimeZone('UTC'));
        $release = static fn (int $number): Release => new Release(new RulebookVersion($number, [new Rule('dice', 'Dice', 'Roll.')], $at, 'author-1'), Licence::PublicDomain);

        yield 'origin of release 0' => [static fn (): Origin => new Origin('gritty', 0, 'author-1', 'G', Licence::PublicDomain), 'The number of a release is 1 to 50.'];
        yield 'origin of release 51' => [static fn (): Origin => new Origin('gritty', 51, 'author-1', 'G', Licence::PublicDomain), 'The number of a release is 1 to 50.'];
        yield 'origin of a long homebrew' => [static fn (): Origin => new Origin(str_repeat('h', 49), 1, 'author-1', 'G', Licence::PublicDomain), 'The identifier of a homebrew is 1 to 48 letters'];
        yield 'origin of an author with an at sign' => [static fn (): Origin => new Origin('gritty', 1, 'author@example', 'G', Licence::PublicDomain), 'The identifier of an author is 1 to 128 letters'];
        yield 'homebrew identifier too long' => [static fn (): Homebrew => new Homebrew(str_repeat('h', 49), 'author-1', 'G', [$release(1)]), 'The identifier of a homebrew is 1 to 48 letters'];
        yield 'homebrew identifier starting with a digit' => [static fn (): Homebrew => new Homebrew('1gritty', 'author-1', 'G', [$release(1)]), 'The identifier of a homebrew is 1 to 48 letters'];
        yield 'homebrew author not an identifier' => [static fn (): Homebrew => new Homebrew('gritty', '', 'G', [$release(1)]), 'The identifier of an author is 1 to 128 letters'];
        yield 'homebrew author too long' => [static fn (): Homebrew => new Homebrew('gritty', str_repeat('a', 129), 'G', [$release(1)]), 'The identifier of an author is 1 to 128 letters'];
        yield 'homebrew without release' => [static fn (): Homebrew => new Homebrew('gritty', 'author-1', 'G', []), 'A homebrew has 1 to 50 releases.'];
        yield 'homebrew with a gap' => [static fn (): Homebrew => new Homebrew('gritty', 'author-1', 'G', [$release(1), $release(3)]), 'The releases of a homebrew are numbered from 1, oldest first.'];
        yield 'homebrew starting at 2' => [static fn (): Homebrew => new Homebrew('gritty', 'author-1', 'G', [$release(2)]), 'The releases of a homebrew are numbered from 1, oldest first.'];
        yield 'homebrew with too long a lineage' => [static fn (): Homebrew => new Homebrew('gritty', 'author-1', 'G', [$release(1)], lineage: array_fill(0, 11, new Origin('source', 1, 'author-2', 'S', Licence::PublicDomain))), 'A homebrew credits 10 homebrews at most.'];
        yield 'homebrew endorsed twice by a member' => [static fn (): Homebrew => new Homebrew('gritty', 'author-1', 'G', [$release(1)], endorsers: ['member-1', 'member-1']), 'A member endorses a homebrew once, and its author never does.'];
        yield 'homebrew endorsed by its author' => [static fn (): Homebrew => new Homebrew('gritty', 'author-1', 'G', [$release(1)], endorsers: ['author-1']), 'A member endorses a homebrew once, and its author never does.'];
        yield 'homebrew endorsed by no identifier' => [static fn (): Homebrew => new Homebrew('gritty', 'author-1', 'G', [$release(1)], endorsers: ['a b']), 'The identifier of a member is 1 to 128 letters'];
        yield 'homebrew at a negative version' => [static fn (): Homebrew => new Homebrew('gritty', 'author-1', 'G', [$release(1)], version: -1), 'The version of a homebrew is 0 or more.'];
        yield 'subscription of release 0' => [static fn (): Subscription => new Subscription('table-1', 'gritty', 0, $at, 'gm-1'), 'The number of a release is 1 to 50.'];
        yield 'subscription of release 51' => [static fn (): Subscription => new Subscription('table-1', 'gritty', 51, $at, 'gm-1'), 'The number of a release is 1 to 50.'];
        yield 'subscription of no table' => [static fn (): Subscription => new Subscription('', 'gritty', 1, $at, 'gm-1'), 'The identifier of a table is 1 to 128 letters'];
        yield 'subscription of a long homebrew' => [static fn (): Subscription => new Subscription('table-1', str_repeat('h', 49), 1, $at, 'gm-1'), 'The identifier of a homebrew is 1 to 48 letters'];
        yield 'subscription by no one' => [static fn (): Subscription => new Subscription('table-1', 'gritty', 1, $at, 'gm 1'), 'The identifier of who adopted a homebrew is 1 to 128 letters'];
        yield 'subscription at a negative version' => [static fn (): Subscription => new Subscription('table-1', 'gritty', 1, $at, 'gm-1', -1), 'The version of a subscription is 0 or more.'];
        yield 'subscription of too many rules' => [static fn (): Subscription => new Subscription('table-1', 'gritty', 1, $at, 'gm-1', rules: array_map(static fn (int $rule): string => 'gritty.r'.$rule, range(1, 201))), 'A subscription holds 200 rules at most.'];
        yield 'subscription of a rule that is not one' => [static fn (): Subscription => new Subscription('table-1', 'gritty', 1, $at, 'gm-1', rules: ['gritty.rest', 'a rule']), 'The identifier of a rule of a subscription is 1 to 128 letters'];
        yield 'search of no system' => [static fn (): HomebrewSearch => new HomebrewSearch(system: 'srd 5'), 'The identifier of a game system is 1 to 128 letters'];
        yield 'search of a long tag' => [static fn (): HomebrewSearch => new HomebrewSearch(tag: str_repeat('t', 49)), 'The identifier of a tag is 1 to 48 letters'];
        yield 'search of no author' => [static fn (): HomebrewSearch => new HomebrewSearch(author: 'a@b'), 'The identifier of an author is 1 to 128 letters'];
        yield 'search of no homebrew' => [static fn (): HomebrewSearch => new HomebrewSearch(limit: 0), 'A search gives 1 to 100 homebrews a page.'];
        yield 'search of too many' => [static fn (): HomebrewSearch => new HomebrewSearch(limit: 101), 'A search gives 1 to 100 homebrews a page.'];
        yield 'search before the start' => [static fn (): HomebrewSearch => new HomebrewSearch(offset: -1), 'A search starts 0 to 10000 homebrews in.'];
        yield 'search too far' => [static fn (): HomebrewSearch => new HomebrewSearch(offset: 10_001), 'A search starts 0 to 10000 homebrews in.'];
    }

    /**
     * @param callable(): mixed $make
     */
    #[DataProvider('invalidValues')]
    public function testAValueOutOfItsBoundsIsRefused(callable $make, string $message): void
    {
        $this->expectException(InvalidHomebrew::class);
        $this->expectExceptionMessageIsOrContains($message);

        $make();
    }

    public function testTheDefaultsOfTheValuesAreNeverKept(): void
    {
        self::assertSame(0, new Homebrew('gritty', 'author-1', 'G', [$this->release(1)])->version);
        self::assertSame(0, new Subscription('table-1', 'gritty', 1, $this->at, 'gm-1')->version);
        self::assertSame(0, InvalidHomebrew::because('Out of bounds.')->getCode());
    }

    public function testASearchGivesOneHomebrewAPage(): void
    {
        self::assertSame(1, new HomebrewSearch(limit: 1)->limit);
    }

    public function testAHomebrewReadsItsReleasesLineageAndEndorsements(): void
    {
        $first = $this->release(1);
        $second = $this->release(2);
        $origin = new Origin('source', 3, 'author-2', 'Source', Licence::Attribution);
        $original = new Origin('original', 1, 'author-3', 'Original', Licence::PublicDomain);
        $homebrew = new Homebrew('gritty', 'author-1', ' Gritty ', [$first, $second], 'Grim.', ['b', 'a'], [$original, $origin], ['member-2', 'member-1'], version: 3);

        self::assertSame('Gritty', $homebrew->title);
        self::assertSame('Grim.', $homebrew->summary);
        self::assertSame(['a', 'b'], $homebrew->tags);
        self::assertSame($second, $homebrew->latest());
        self::assertSame($first, $homebrew->release(1));
        self::assertSame($second, $homebrew->release(2));
        self::assertNull($homebrew->release(3));
        self::assertNull($homebrew->release(0));
        self::assertSame($origin, $homebrew->source());
        self::assertSame(['member-1', 'member-2'], $homebrew->endorsers);
        self::assertSame(2, $homebrew->endorsements());
        self::assertTrue($homebrew->isEndorsedBy('member-1'));
        self::assertFalse($homebrew->isEndorsedBy('member-3'));
        self::assertFalse($homebrew->isRetired());
        self::assertSame(3, $homebrew->version);
        self::assertNull(new Homebrew('alone', 'author-1', 'A', [$first])->source());
    }

    public function testAHomebrewChangesIntoAnother(): void
    {
        $homebrew = new Homebrew('gritty', 'author-1', 'Gritty', [$this->release(1)], 'Grim.', ['grim'], [], ['member-1'], version: 4);
        $draft = new Draft('Grittier', [new Rule('dice', 'Dice', 'Roll.')], Licence::PublicDomain, summary: 'Grimmer.', tags: ['grimmer']);

        $released = $homebrew->withRelease($this->release(2), $draft);
        self::assertSame('Grittier', $released->title);
        self::assertSame('Grimmer.', $released->summary);
        self::assertSame(['grimmer'], $released->tags);
        self::assertCount(2, $released->releases);
        self::assertSame(['member-1'], $released->endorsers);
        self::assertSame(4, $released->version);
        self::assertSame([1, 2, 3], array_map(static fn (Release $release): int => $release->number(), $released->withRelease($this->release(3), $draft)->releases));

        $endorsed = $homebrew->withEndorsement('member-0', true);
        self::assertSame(['member-0', 'member-1'], $endorsed->endorsers);
        self::assertSame(['member-0', 'member-1'], $endorsed->withEndorsement('member-0', true)->endorsers);
        self::assertSame(['member-1'], $endorsed->withEndorsement('member-0', false)->endorsers);
        self::assertSame(['member-1'], $homebrew->withEndorsement('member-9', false)->endorsers);
        self::assertSame('Grim.', $endorsed->summary);
        self::assertSame(4, $endorsed->version);

        $retired = $homebrew->retired($this->at);
        self::assertTrue($retired->isRetired());
        self::assertSame($this->at, $retired->retiredAt);
        self::assertSame(['grim'], $retired->tags);
        self::assertSame(4, $retired->version);
        self::assertSame($this->at, $retired->withVersion(9)->retiredAt);
        self::assertSame(9, $retired->withVersion(9)->version);
        self::assertSame($this->at, $retired->withEndorsement('member-2', true)->retiredAt);
        self::assertSame($this->at, $retired->withRelease($this->release(2), $draft)->retiredAt);
    }

    public function testAHomebrewHoldsAtMostItsBounds(): void
    {
        $releases = array_map($this->release(...), range(1, 50));
        $lineage = array_fill(0, 10, new Origin('source', 1, 'author-2', 'S', Licence::PublicDomain));
        $homebrew = new Homebrew('gritty', 'author-1', 'G', $releases, lineage: $lineage);

        self::assertCount(50, $homebrew->releases);
        self::assertCount(10, $homebrew->lineage);
    }

    public function testAHomebrewHasAtMostTheMostEndorsements(): void
    {
        $endorsers = array_map(static fn (int $member): string => 'm'.$member, range(1, 10_000));
        self::assertSame(10_000, new Homebrew('gritty', 'author-1', 'G', [$this->release(1)], endorsers: $endorsers)->endorsements());

        $this->expectException(InvalidHomebrew::class);
        $this->expectExceptionMessageIsOrContains('A homebrew is endorsed by 10000 members at most.');

        new Homebrew('gritty', 'author-1', 'G', [$this->release(1)], endorsers: [...$endorsers, 'm0']);
    }

    public function testASubscriptionMovesToAnotherRelease(): void
    {
        $subscription = new Subscription('table-1', 'gritty', 1, $this->at, 'gm-1', 2);
        $later = $this->at->modify('+1 day');
        $moved = $subscription->adopting(3, $later, 'gm-2', ['gritty.rest']);

        self::assertSame(3, $moved->release);
        self::assertSame($later, $moved->adoptedAt);
        self::assertSame('gm-2', $moved->adoptedBy);
        self::assertSame(2, $moved->version);
        self::assertSame(7, $moved->withVersion(7)->version);
        self::assertSame(3, $moved->withVersion(7)->release);
        self::assertSame(['gritty.rest'], $moved->withVersion(7)->rules);
        self::assertSame(['table' => 'table-1', 'homebrew' => 'gritty', 'release' => 3, 'adoptedAt' => '2027-02-02T10:00:00+00:00', 'adoptedBy' => 'gm-2', 'rules' => ['gritty.rest']], $moved->toArray());
        self::assertSame([], $subscription->rules);
        self::assertCount(200, new Subscription('table-1', 'gritty', 1, $this->at, 'gm-1', rules: array_map(static fn (int $rule): string => 'gritty.r'.$rule, range(1, 200)))->rules);
        self::assertSame(50, new Subscription('table-1', 'gritty', 50, $this->at, 'gm-1')->release);
    }

    public function testASearchMatchesAndOrdersHomebrews(): void
    {
        $retired = new Homebrew('retired', 'author-1', 'R', [$this->release(1, 'srd-5')], tags: ['dice'], retiredAt: $this->at);
        $search = new HomebrewSearch(system: 'srd-5', tag: 'dice', author: 'author-1');

        self::assertSame(20, new HomebrewSearch()->limit);
        self::assertSame(0, new HomebrewSearch()->offset);
        self::assertSame(SearchOrder::MostEndorsed, new HomebrewSearch()->order);
        self::assertFalse(new HomebrewSearch()->includeRetired);
        self::assertFalse($search->matches($retired));
        self::assertTrue(new HomebrewSearch(system: 'srd-5', tag: 'dice', author: 'author-1', includeRetired: true)->matches($retired));
        self::assertTrue(new HomebrewSearch(includeRetired: true)->matches($retired));
        self::assertFalse(new HomebrewSearch(system: 'other', includeRetired: true)->matches($retired));
        self::assertFalse(new HomebrewSearch(tag: 'other', includeRetired: true)->matches($retired));
        self::assertFalse(new HomebrewSearch(author: 'other', includeRetired: true)->matches($retired));
        self::assertSame(100, new HomebrewSearch(limit: 100, offset: 10_000)->limit);

        $old = new Homebrew('old', 'author-1', 'O', [$this->release(1, at: $this->at)], endorsers: ['m1', 'm2']);
        $new = new Homebrew('new', 'author-1', 'N', [$this->release(1, at: $this->at->modify('+1 day'))], endorsers: ['m1']);
        $twin = new Homebrew('twin', 'author-1', 'T', [$this->release(1, at: $this->at->modify('+1 day'))], endorsers: ['m1']);
        $endorsed = new HomebrewSearch();
        $recent = new HomebrewSearch(order: SearchOrder::RecentlyReleased);

        self::assertLessThan(0, $endorsed->compare($old, $new));
        self::assertGreaterThan(0, $endorsed->compare($new, $old));
        self::assertGreaterThan(0, $recent->compare($old, $new));
        self::assertLessThan(0, $recent->compare($new, $old));
        self::assertLessThan(0, $endorsed->compare($new, $twin));
        self::assertGreaterThan(0, $endorsed->compare($twin, $new));
        self::assertSame(0, $endorsed->compare($new, $new));
    }

    public function testACardShowsAHomebrewForAList(): void
    {
        $origin = new Origin('source', 1, 'author-2', 'Source', Licence::Attribution);
        $homebrew = new Homebrew('gritty', 'author-1', 'Gritty', [$this->release(1), $this->release(2, 'srd-5', Licence::AttributionNonCommercial)], 'Grim.', ['grim'], [$origin], ['member-1'], $this->at);
        $card = HomebrewCard::of($homebrew);

        self::assertSame([
            'id' => 'gritty',
            'author' => 'author-1',
            'title' => 'Gritty',
            'summary' => 'Grim.',
            'tags' => ['grim'],
            'latest' => 2,
            'licence' => 'cc-by-nc',
            'system' => 'srd-5',
            'endorsements' => 1,
            'retired' => true,
            'lineage' => [['homebrew' => 'source', 'release' => 1, 'author' => 'author-2', 'title' => 'Source', 'licence' => 'cc-by']],
        ], $card->toArray());
        self::assertFalse(HomebrewCard::of(new Homebrew('alone', 'author-1', 'A', [$this->release(1)]))->retired);
    }

    public function testASubscriptionViewIsPlainData(): void
    {
        $subscription = new Subscription('table-1', 'gritty', 1, $this->at, 'gm-1');
        $diff = new RulebookDiff(1, 2, variantsAdded: ['flanking']);

        self::assertSame([
            'homebrew' => 'gritty',
            'title' => 'Gritty',
            'adopted' => 1,
            'latest' => 2,
            'state' => 'update-available',
            'adoptedAt' => '2027-02-01T10:00:00+00:00',
            'adoptedBy' => 'gm-1',
            'changes' => $diff->toArray(),
        ], new SubscriptionView($subscription, SubscriptionState::UpdateAvailable, 2, 'Gritty', $diff)->toArray());
        self::assertNull(new SubscriptionView($subscription, SubscriptionState::Retired)->toArray()['changes']);
    }

    private function release(int $number, ?string $system = null, Licence $licence = Licence::PublicDomain, ?DateTimeImmutable $at = null): Release
    {
        return new Release(new RulebookVersion($number, [new Rule('dice', 'Dice', 'Roll '.$number.'.')], $at ?? $this->at, 'author-1', [], $system), $licence);
    }
}
