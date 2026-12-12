<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Badges\Badge;
use Tilttek\Badges\BadgeSet;
use Tilttek\Badges\Catalog;
use Tilttek\Badges\Criterion\AtLeast;
use Tilttek\Badges\Criterion\Count;
use Tilttek\Badges\Criterion\Manual;
use Tilttek\Badges\Criterion\Measure;
use Tilttek\Badges\Criterion\Scope;
use Tilttek\Badges\Criterion\Streak;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\UnknownBadge;
use Tilttek\Badges\Exception\UnknownBadgeSet;
use Tilttek\Badges\PointsPrice;
use Tilttek\Badges\Tier;
use Tilttek\Badges\Unlock;
use Tilttek\Sets\Exception\InvalidSet;
use Tilttek\Sets\Reward;
use Tilttek\Sets\Tier as SetTier;

#[CoversClass(Catalog::class)]
#[CoversClass(PointsPrice::class)]
#[CoversClass(Badge::class)]
final class CatalogTest extends TestCase
{
    public function testTheCatalogHoldsItsBadges(): void
    {
        $gold = new Badge('gold', 'Gold', new Count(new Scope(['news.commented']), 50), tier: new Tier('commenter', 3));
        $bronze = new Badge('bronze', 'Bronze', new Count(new Scope(['news.commented', 'news.liked']), 5), tier: new Tier('commenter', 1));
        $silver = new Badge('silver', 'Silver', new Count(new Scope(['news.commented']), 20), tier: new Tier('commenter', 2));
        $visitor = new Badge('visitor', 'Visitor', new AtLeast([new Count(new Scope(['site.visited'])), new Manual()]), tier: new Tier('visits', 1));
        $hand = new Badge('hand', 'Hand', new Manual());
        $catalog = new Catalog([$gold, $bronze, $visitor, $silver, $hand]);

        self::assertSame([$gold, $bronze, $visitor, $silver, $hand], $catalog->all());
        self::assertSame($silver, $catalog->get('silver'));
        self::assertTrue($catalog->has('hand'));
        self::assertFalse($catalog->has('platinum'));
        self::assertSame([$bronze, $silver, $gold], $catalog->series('commenter'));
        self::assertSame([$visitor], $catalog->series('visits'));
        self::assertSame([], $catalog->series('none'));
        self::assertSame(['news.commented', 'news.liked', 'site.visited'], $catalog->patterns());
        self::assertSame(['r.0'], array_keys($catalog->leaves($visitor)));
        self::assertSame([], $catalog->leaves($hand));
        self::assertSame([], $catalog->leaves(new Badge('stranger', 'Stranger', new Count(new Scope(['a'])))));
        self::assertFalse($catalog->measures());
        self::assertTrue(new Catalog([$hand, new Badge('rich', 'Rich', new AtLeast([new Manual(), new Measure(new Scope(['a']), 'points', 10)]))])->measures());
        self::assertSame([], new Catalog()->all());
    }

    public function testAnUnknownBadge(): void
    {
        $this->expectExceptionObject(UnknownBadge::named('platinum'));
        new Catalog()->get('platinum');
    }

    public function testACodeIsHeldOnce(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The badge "gold" is in the catalog twice.'));
        new Catalog([new Badge('gold', 'Gold', new Manual()), new Badge('gold', 'Gold again', new Manual())]);
    }

    public function testARankIsHeldOnce(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The badges "gold" and "or" hold the same rank 3 of the series "commenter".'));
        new Catalog([new Badge('gold', 'Gold', new Manual(), tier: new Tier('commenter', 3)), new Badge('silver', 'Silver', new Manual(), tier: new Tier('commenter', 2)), new Badge('or', 'Or', new Manual(), tier: new Tier('commenter', 3))]);
    }

    public function testAPathHasALimit(): void
    {
        $criterion = new Count(new Scope(['a']));

        for ($depth = 0; $depth < 31; ++$depth) {
            $criterion = new AtLeast([$criterion]);
        }

        $widest = new AtLeast([...array_fill(0, 10, new Manual()), new Count(new Scope(['a']))]);

        for ($depth = 0; $depth < 30; ++$depth) {
            $widest = new AtLeast([$widest]);
        }

        $catalog = new Catalog([new Badge('wide', 'Wide', $widest)]);
        self::assertSame(['r'.str_repeat('.0', 30).'.10'], array_keys($catalog->leaves($catalog->get('wide'))));

        $this->expectExceptionObject(InvalidBadge::because(\sprintf('The criterion of the badge "deep" nests too deep: the path "r%s" is longer than 64 bytes.', str_repeat('.0', 32))));
        new Catalog([new Badge('deep', 'Deep', new AtLeast([$criterion]))]);
    }

    public function testTheCatalogIsReadFromPlainValues(): void
    {
        $catalog = Catalog::fromArray([
            'commenter.bronze' => [
                'name' => 'badges.commenter.bronze.name',
                'description' => 'badges.commenter.bronze.description',
                'image' => '/images/bronze.svg',
                'repeatable' => true,
                'hidden' => true,
                'revocable' => true,
                'tier' => ['series' => 'commenter', 'rank' => 1],
                'criterion' => ['count' => ['verbs' => ['news.commented'], 'times' => 5]],
            ],
            'streak' => ['criterion' => ['streak' => ['verbs' => ['site.visited'], 'days' => 7]]],
        ], 'America/Toronto');

        $bronze = $catalog->get('commenter.bronze');
        self::assertSame('badges.commenter.bronze.name', $bronze->name);
        self::assertSame('badges.commenter.bronze.description', $bronze->description);
        self::assertSame('/images/bronze.svg', $bronze->image);
        self::assertTrue($bronze->repeatable);
        self::assertTrue($bronze->hidden);
        self::assertTrue($bronze->revocable);
        self::assertSame(['commenter', 1], [$bronze->tier?->series, $bronze->tier?->rank]);
        self::assertInstanceOf(Count::class, $bronze->criterion);

        $streak = $catalog->get('streak');
        self::assertSame('streak', $streak->name);
        self::assertSame('', $streak->description);
        self::assertNull($streak->image);
        self::assertFalse($streak->repeatable);
        self::assertFalse($streak->hidden);
        self::assertFalse($streak->revocable);
        self::assertNull($streak->tier);
        self::assertInstanceOf(Streak::class, $streak->criterion);
        self::assertSame('America/Toronto', $streak->criterion->timezone->getName());
        self::assertFalse(Catalog::fromArray(['a' => ['repeatable' => 'yes', 'criterion' => ['manual' => true]]])->get('a')->repeatable);
    }

    public function testTheLimitPriceAndClaimsAreReadFromPlainValues(): void
    {
        $catalog = Catalog::fromArray([
            'founder' => ['limit' => 1, 'requestable' => true, 'nominable' => true, 'criterion' => ['manual' => true]],
            'patron' => ['price' => ['amount' => 500], 'criterion' => ['manual' => true]],
            'veteran' => ['price' => ['amount' => 1, 'unlock' => 'automatic', 'currency' => 'c'.str_repeat('x', 31)], 'criterion' => ['manual' => true]],
            'plain' => ['criterion' => ['manual' => true]],
            'games' => ['repeatable' => true, 'criterion' => ['manual' => true]],
        ]);

        $founder = $catalog->get('founder');
        self::assertSame([1, null, true, true], [$founder->limit, $founder->price, $founder->requestable, $founder->nominable]);
        self::assertEquals(new PointsPrice(500), $catalog->get('patron')->price);
        self::assertSame([Unlock::Gesture, null], [$catalog->get('patron')->price?->unlock, $catalog->get('patron')->price?->currency]);
        self::assertEquals(new PointsPrice(1, Unlock::Automatic, 'c'.str_repeat('x', 31)), $catalog->get('veteran')->price);
        $plain = $catalog->get('plain');
        self::assertSame([null, null, false, false], [$plain->limit, $plain->price, $plain->requestable, $plain->nominable]);
        self::assertTrue($catalog->get('games')->repeatable);

        $default = new Badge('a', 'A', new Manual());
        self::assertSame([null, null, false, false], [$default->limit, $default->price, $default->requestable, $default->nominable]);
    }

    public function testTheDefaultTimezoneIsUtc(): void
    {
        $criterion = Catalog::fromArray(['s' => ['criterion' => ['streak' => ['verbs' => ['a'], 'days' => 2]]]])->get('s')->criterion;
        self::assertInstanceOf(Streak::class, $criterion);
        self::assertSame('UTC', $criterion->timezone->getName());
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function invalid(): iterable
    {
        yield 'by position' => [[['criterion' => ['manual' => true]]], 'The badges of a catalog are values by code.'];
        yield 'not values' => [['a' => 'manual'], 'The badges of a catalog are values by code.'];
        yield 'no criterion' => [['a' => ['name' => 'A']], 'The badge "a" has a criterion.'];
        yield 'name not a string' => [['a' => ['name' => 3, 'criterion' => ['manual' => true]]], 'The "name" of the badge "a" is a string.'];
        yield 'tier without series' => [['a' => ['tier' => ['rank' => 1], 'criterion' => ['manual' => true]]], '"" is not a series name: 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter.'];
        yield 'tier without rank' => [['a' => ['tier' => ['series' => 's'], 'criterion' => ['manual' => true]]], 'The rank of a tier starts at 1; 0 is not one.'];
        yield 'a limit as a string' => [['a' => ['limit' => '100', 'criterion' => ['manual' => true]]], 'The limit of the badge "a" is an integer.'];
        yield 'a limit of none' => [['a' => ['limit' => 0, 'criterion' => ['manual' => true]]], 'The badge "a" goes to at least one member; 0 is not a limit.'];
        yield 'a price as a number' => [['a' => ['price' => 100, 'criterion' => ['manual' => true]]], 'The price of the badge "a" is an amount, and "gesture" or "automatic".'];
        yield 'a price without its amount' => [['a' => ['price' => ['unlock' => 'gesture'], 'criterion' => ['manual' => true]]], 'The price of the badge "a" is an amount, and "gesture" or "automatic".'];
        yield 'a price with an amount as a string' => [['a' => ['price' => ['amount' => '100'], 'criterion' => ['manual' => true]]], 'The price of the badge "a" is an amount'];
        yield 'a price opened otherwise' => [['a' => ['price' => ['amount' => 100, 'unlock' => 'vote'], 'criterion' => ['manual' => true]]], 'The price of the badge "a" is an amount'];
        yield 'a price opened by a number' => [['a' => ['price' => ['amount' => 100, 'unlock' => 1], 'criterion' => ['manual' => true]]], 'The price of the badge "a" is an amount'];
        yield 'a price in a currency not a string' => [['a' => ['price' => ['amount' => 100, 'currency' => 3], 'criterion' => ['manual' => true]]], 'The "currency" of the badge "a" is a string.'];
        yield 'a price of nothing' => [['a' => ['price' => ['amount' => 0], 'criterion' => ['manual' => true]]], 'A badge opens against at least one point; 0 is not a price.'];
        yield 'a price in an odd currency' => [['a' => ['price' => ['amount' => 1, 'currency' => 'Crowns'], 'criterion' => ['manual' => true]]], '"Crowns" is not a currency code: 1 to 32 lower-case letters, digits and "_", starting with a letter.'];
        yield 'a currency ending in a new line' => [['a' => ['price' => ['amount' => 1, 'currency' => "crowns\n"], 'criterion' => ['manual' => true]]], 'is not a currency code'];
        yield 'a price in a currency too long' => [['a' => ['price' => ['amount' => 1, 'currency' => 'c'.str_repeat('x', 32)], 'criterion' => ['manual' => true]]], 'is not a currency code'];
        yield 'a repeatable badge with a price' => [['a' => ['repeatable' => true, 'price' => ['amount' => 1], 'criterion' => ['manual' => true]]], 'The badge "a" opens against points once: it is not repeatable.'];
        yield 'tier rank a string' => [['a' => ['tier' => ['series' => 's', 'rank' => '2'], 'criterion' => ['manual' => true]]], 'The rank of a tier starts at 1; 0 is not one.'];
    }

    /**
     * @param array<array-key, mixed> $badges
     */
    #[DataProvider('invalid')]
    public function testAnInvalidCatalogIsRefused(array $badges, string $message): void
    {
        $this->expectExceptionObject(InvalidBadge::because($message));
        Catalog::fromArray($badges);
    }

    public function testATimezoneIsChecked(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('"Mars/Olympus" is not a timezone.'));
        Catalog::fromArray([], 'Mars/Olympus');
    }

    public function testTheSetsOfTheCatalog(): void
    {
        $season = new BadgeSet('season', 2, tiers: [new SetTier('half', required: 1)], rewards: [new Reward('points', 'xp', 10)]);
        $convention = new BadgeSet('convention', additional: true);
        $empty = new BadgeSet('empty');
        $first = new Badge('first', 'First', new Manual(), set: 'season');
        $old = new Badge('old', 'Old', new Manual(), set: 'season', archived: true);
        $trial = new Badge('trial', 'Trial', new Manual(), set: 'season', draft: true);
        $second = new Badge('second', 'Second', new Manual(), set: 'season');
        $booth = new Badge('booth', 'Booth', new Manual(), set: 'convention');
        $loose = new Badge('loose', 'Loose', new Manual());
        $gone = new Badge('gone', 'Gone', new Manual(), set: 'empty', archived: true);
        $catalog = new Catalog([$first, $old, $trial, $booth, $second, $loose, $gone], [$empty, $season, $convention]);

        self::assertSame([$empty, $season, $convention], $catalog->sets());
        self::assertSame($convention, $catalog->set('convention'));
        self::assertSame([$first, $old, $trial, $second], $catalog->inSet('season'));
        self::assertSame([$gone], $catalog->inSet('empty'));
        self::assertSame([$first, $booth, $second, $loose], $catalog->published());

        $definition = $catalog->definition('season');
        self::assertNotNull($definition);
        self::assertSame(['code' => 'season', 'version' => 2, 'members' => ['first', 'second'], 'tiers' => [['code' => 'half', 'level' => 1, 'required' => 1, 'rewards' => []]], 'rewards' => [['kind' => 'points', 'reference' => 'xp', 'quantity' => 10]]], $definition->toArray());
        self::assertSame(['booth'], $catalog->definition('convention')?->members);
        self::assertSame(1, $catalog->definition('convention')->version);
        self::assertNull($catalog->definition('empty'));
        self::assertSame([], new Catalog([], [$season])->inSet('season'));
        self::assertNull(new Catalog([], [$season])->definition('season'));
    }

    public function testAnUnknownSet(): void
    {
        $this->expectExceptionObject(UnknownBadgeSet::named('season'));
        new Catalog()->set('season');
    }

    public function testTheBadgesOfAnUnknownSet(): void
    {
        $this->expectExceptionObject(UnknownBadgeSet::named('season'));
        new Catalog()->inSet('season');
    }

    public function testTheDefinitionOfAnUnknownSet(): void
    {
        $this->expectExceptionObject(UnknownBadgeSet::named('season'));
        new Catalog()->definition('season');
    }

    public function testASetIsDeclaredOnce(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The set "season" is in the catalog twice.'));
        new Catalog([], [new BadgeSet('season'), new BadgeSet('season', 2)]);
    }

    public function testABadgeNamesADeclaredSet(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The badge "gold" is in the set "season", which the catalog does not declare.'));
        new Catalog([new Badge('gold', 'Gold', new Manual(), set: 'season')]);
    }

    public function testASetHoldsTogether(): void
    {
        try {
            new Catalog([new Badge('gold', 'Gold', new Manual(), set: 'season')], [new BadgeSet('season', tiers: [new SetTier('all-of-them', required: 2)])]);
            self::fail('A tier requiring more badges than the set holds is refused.');
        } catch (InvalidBadge $invalidBadge) {
            self::assertSame('The set "season" does not hold together: The tier "all-of-them" requires 2 members; the set "season" has 1.', $invalidBadge->getMessage());
            self::assertInstanceOf(InvalidSet::class, $invalidBadge->getPrevious());
        }
    }

    public function testTheSetsAreReadFromPlainValues(): void
    {
        $catalog = Catalog::fromArray([
            'first' => ['set' => 'season', 'criterion' => ['manual' => true]],
            'old' => ['set' => 'season', 'archived' => true, 'criterion' => ['manual' => true]],
            'trial' => ['draft' => true, 'criterion' => ['manual' => true]],
            'booth' => ['set' => 'convention', 'archived' => 'yes', 'draft' => 1, 'criterion' => ['manual' => true]],
        ], 'UTC', [
            'season' => ['version' => 4, 'tiers' => [['code' => 'one', 'required' => 1]], 'rewards' => [['kind' => 'points', 'reference' => 'xp', 'quantity' => 5]]],
            'convention' => ['additional' => true],
            'plain' => [],
            'odd' => ['additional' => 'yes'],
        ]);

        self::assertSame(['season', 'season', null, 'convention'], array_map(static fn (Badge $badge): ?string => $badge->set, $catalog->all()));
        self::assertSame([false, true, false, false], array_map(static fn (Badge $badge): bool => $badge->archived, $catalog->all()));
        self::assertSame([false, false, true, false], array_map(static fn (Badge $badge): bool => $badge->draft, $catalog->all()));
        self::assertSame([['season', 4, false, 1, 1], ['convention', 1, true, 0, 0], ['plain', 1, false, 0, 0], ['odd', 1, false, 0, 0]], array_map(
            static fn (BadgeSet $set): array => [$set->code, $set->version, $set->additional, \count($set->tiers), \count($set->rewards)],
            $catalog->sets(),
        ));
        self::assertSame(['one'], array_map(static fn (SetTier $tier): string => $tier->code, $catalog->set('season')->tiers));
        self::assertSame(['xp'], array_map(static fn (Reward $reward): string => $reward->reference, $catalog->set('season')->rewards));
        self::assertSame(['first'], $catalog->definition('season')?->members);

        $keyed = Catalog::fromArray([], 'UTC', ['season' => ['tiers' => ['half' => ['code' => 'half']], 'rewards' => ['xp' => ['kind' => 'points', 'reference' => 'xp']]]])->set('season');
        self::assertSame([0], array_keys($keyed->tiers));
        self::assertSame([0], array_keys($keyed->rewards));
    }

    /**
     * @return iterable<string, array{array<array-key, mixed>, string}>
     */
    public static function invalidSets(): iterable
    {
        yield 'by position' => [[['version' => 1]], 'The sets of a catalog are values by code.'];
        yield 'not values' => [['season' => 1], 'The sets of a catalog are values by code.'];
        yield 'a string version' => [['season' => ['version' => '2']], 'The set "season" has an integer version, and lists of tiers and rewards.'];
        yield 'tiers not a list' => [['season' => ['tiers' => 'half']], 'The set "season" has an integer version, and lists of tiers and rewards.'];
        yield 'rewards not a list' => [['season' => ['rewards' => 'xp']], 'The set "season" has an integer version, and lists of tiers and rewards.'];
        yield 'a tier refused' => [['season' => ['tiers' => [['code' => 'Half']]]], 'The set "season" does not hold together: The code of a tier is 1 to 64 lower-case letters, digits, "_", "." or "-", starting with a letter or a digit; "Half" is not.'];
        yield 'a reward refused' => [['season' => ['rewards' => [['kind' => 'points']]]], 'The set "season" does not hold together: A reward needs its "reference".'];
    }

    /**
     * @param array<array-key, mixed> $sets
     */
    #[DataProvider('invalidSets')]
    public function testAnInvalidSetIsRefused(array $sets, string $message): void
    {
        $this->expectExceptionObject(InvalidBadge::because($message));
        Catalog::fromArray([], 'UTC', $sets);
    }

    public function testASetNameIsAString(): void
    {
        $this->expectExceptionObject(InvalidBadge::because('The "set" of the badge "a" is a string.'));
        Catalog::fromArray(['a' => ['set' => 3, 'criterion' => ['manual' => true]]]);
    }
}
