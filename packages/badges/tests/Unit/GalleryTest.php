<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tilttek\Badges\Award;
use Tilttek\Badges\Badge;
use Tilttek\Badges\Badges;
use Tilttek\Badges\Catalog;
use Tilttek\Badges\Comparison;
use Tilttek\Badges\Comparisons;
use Tilttek\Badges\Evaluator;
use Tilttek\Badges\Exception\AccessDenied;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\UnknownBadge;
use Tilttek\Badges\Gallery;
use Tilttek\Badges\Store\InMemoryAwardStore;
use Tilttek\Badges\Store\InMemoryGrantStore;
use Tilttek\Badges\Store\InMemoryProfileStore;
use Tilttek\Badges\Store\InMemoryProgressStore;
use Tilttek\Badges\Tests\Unit\Fixture\Circle;
use Tilttek\Badges\Tests\Unit\Fixture\Clock;
use Tilttek\Badges\Tests\Unit\Fixture\Crew;

#[CoversClass(Gallery::class)]
#[CoversClass(Comparisons::class)]
#[CoversClass(Comparison::class)]
#[CoversClass(InMemoryProfileStore::class)]
#[CoversClass(AccessDenied::class)]
final class GalleryTest extends TestCase
{
    private InMemoryAwardStore $awards;

    private InMemoryProfileStore $profiles;

    private Badges $badges;

    #[Override]
    protected function setUp(): void
    {
        $this->awards = new InMemoryAwardStore();
        $this->profiles = new InMemoryProfileStore();
        $progress = new InMemoryProgressStore();
        $catalog = Catalog::fromArray([
            'gm' => ['criterion' => ['manual' => true]],
            'host' => ['criterion' => ['manual' => true]],
            'secret' => ['hidden' => true, 'criterion' => ['manual' => true]],
            'old' => ['archived' => true, 'criterion' => ['manual' => true]],
            'trial' => ['draft' => true, 'criterion' => ['manual' => true]],
            'helper' => ['criterion' => ['manual' => true]],
        ]);
        $this->badges = new Badges(new Evaluator($catalog, $progress), $progress, $this->awards, $this->profiles, new InMemoryGrantStore(), new Clock(), team: new Crew(['member:1']));
    }

    public function testThePublicCatalogNamesThePublishedBadgesThatAreNotHidden(): void
    {
        $gallery = new Gallery($this->badges, $this->profiles);

        self::assertTrue($gallery->isPublic());
        self::assertSame(['gm', 'host', 'helper'], $this->codes($gallery->catalog()));
    }

    public function testASiteClosesThePublicCatalog(): void
    {
        $gallery = new Gallery($this->badges, $this->profiles, false);
        self::assertFalse($gallery->isPublic());

        $this->expectException(AccessDenied::class);
        $this->expectExceptionMessageIsOrContains('The catalog of badges is not public on this site.');
        $gallery->catalog();
    }

    public function testTheyHaveItTooNamesOnlyTheMembersWhoShowIt(): void
    {
        foreach (['1', '2', '3', '4', '5'] as $member) {
            $this->badges->award($this->member($member), 'gm');
        }

        foreach (['1', '3', '4', '5'] as $member) {
            $this->badges->show($this->member($member), 'gm');
        }

        $this->badges->revoke($this->member('4'), 'gm');
        $gallery = new Gallery($this->badges, $this->profiles);

        self::assertSame(['member:1', 'member:3', 'member:5'], $this->references($gallery->alsoHeldBy('gm')));
        self::assertSame(['member:1', 'member:3'], $this->references($gallery->alsoHeldBy('gm', 2)));
        self::assertSame(['member:5'], $this->references($gallery->alsoHeldBy('gm', 2, $this->member('3'))));
        self::assertSame(['member:3'], $this->references($gallery->alsoHeldBy('gm', 1, $this->member('1'))));
        self::assertSame([], $gallery->alsoHeldBy('host'));
    }

    public function testAPageSkipsTheMembersWhoNoLongerHoldIt(): void
    {
        foreach (['1', '2', '3'] as $member) {
            $this->badges->award($this->member($member), 'gm');
            $this->badges->show($this->member($member), 'gm');
        }

        $this->badges->revoke($this->member('1'), 'gm');

        self::assertSame(['member:2'], $this->references(new Gallery($this->badges, $this->profiles)->alsoHeldBy('gm', 1)));
    }

    public function testADraftHasNoOneWhoShowsIt(): void
    {
        $this->badges->award($this->member('1'), 'trial');
        $this->badges->show($this->member('1'), 'trial');

        $this->expectException(UnknownBadge::class);
        new Gallery($this->badges, $this->profiles)->alsoHeldBy('trial');
    }

    public function testAHiddenBadgeIsAsUnknownAsADraft(): void
    {
        $this->badges->award($this->member('1'), 'secret');
        $this->badges->show($this->member('1'), 'secret');

        $this->expectExceptionObject(UnknownBadge::named('secret'));
        new Gallery($this->badges, $this->profiles)->alsoHeldBy('secret');
    }

    public function testAClosedCatalogNamesNoOne(): void
    {
        $this->badges->award($this->member('1'), 'gm');
        $this->badges->show($this->member('1'), 'gm');

        $this->expectExceptionObject(AccessDenied::closedCatalog());
        new Gallery($this->badges, $this->profiles, false)->alsoHeldBy('gm');
    }

    public function testAnArchivedBadgeStillNamesThoseWhoShowIt(): void
    {
        $this->awards->add(new Award('old', $this->member('1'), 1, new DateTimeImmutable('2026-11-01 10:00:00 UTC')));
        $this->badges->show($this->member('1'), 'old');

        self::assertSame(['member:1'], $this->references(new Gallery($this->badges, $this->profiles)->alsoHeldBy('old')));
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function pageSizes(): iterable
    {
        yield 'none' => [0];
        yield 'too many' => [101];
    }

    #[DataProvider('pageSizes')]
    public function testAPageHoldsAFewMembers(int $limit): void
    {
        $this->expectException(InvalidBadge::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A page holds 1 to 100 members; %d is not a size.', $limit));
        new Gallery($this->badges, $this->profiles)->alsoHeldBy('gm', $limit);
    }

    public function testTheDefaultPageHoldsTwentyMembers(): void
    {
        for ($member = 10; $member <= 30; ++$member) {
            $this->badges->award($this->member((string) $member), 'gm');
            $this->badges->show($this->member((string) $member), 'gm');
        }

        self::assertCount(20, new Gallery($this->badges, $this->profiles)->alsoHeldBy('gm'));
    }

    public function testTheProfilesNameTheMembersWhoShowABadgeInOrder(): void
    {
        foreach (['3', '1', '2'] as $member) {
            $this->badges->award($this->member($member), 'gm');
            $this->badges->show($this->member($member), 'gm');
        }

        self::assertSame(['member:1', 'member:2'], $this->references($this->profiles->showing('gm', 2)));
        self::assertSame([0, 1], array_keys($this->profiles->showing('gm', 2)));
        self::assertSame(['member:3'], $this->references($this->profiles->showing('gm', 5, $this->member('2'))));
    }

    public function testTheLargestPage(): void
    {
        $this->badges->award($this->member('1'), 'gm');
        $this->badges->show($this->member('1'), 'gm');

        self::assertCount(1, new Gallery($this->badges, $this->profiles)->alsoHeldBy('gm', 100));
    }

    public function testFriendsCompareTheBadgesEachShows(): void
    {
        foreach (['gm', 'host', 'secret'] as $code) {
            $this->badges->award($this->member('1'), $code);
        }

        $this->awards->add(new Award('old', $this->member('1'), 1, new DateTimeImmutable('2026-11-01 10:00:00 UTC')));

        foreach (['gm', 'helper', 'secret'] as $code) {
            $this->badges->award($this->member('2'), $code);
        }

        foreach (['gm', 'old', 'secret'] as $code) {
            $this->badges->show($this->member('1'), $code);
        }

        $this->badges->show($this->member('2'), 'gm');
        $this->badges->show($this->member('2'), 'helper');

        $comparison = new Comparisons($this->badges, new Circle([['member:1', 'member:2']]))->compare($this->member('1'), $this->member('2'));

        self::assertSame([['gm'], ['secret', 'old'], ['helper']], [$this->codes($comparison->both), $this->codes($comparison->mine), $this->codes($comparison->theirs)]);
    }

    public function testOnlyFriendsCompare(): void
    {
        $comparisons = new Comparisons($this->badges, new Circle([['member:1', 'member:2']]));
        self::assertEquals(new Comparison(), $comparisons->compare($this->member('2'), $this->member('1')));

        foreach ([['1', '3'], ['1', '1']] as [$member, $other]) {
            try {
                $comparisons->compare($this->member($member), $this->member($other));
                self::fail('Members who are not friends compared their badges.');
            } catch (AccessDenied $accessDenied) {
                self::assertSame(\sprintf('member:%s and member:%s are not friends: they do not compare their badges.', $member, $other), $accessDenied->getMessage());
            }
        }
    }

    public function testFriendsOfThemselvesDoNotCompare(): void
    {
        $this->expectException(AccessDenied::class);
        new Comparisons($this->badges, new Circle([['member:1', 'member:1']]))->compare($this->member('1'), $this->member('1'));
    }

    /**
     * @param list<Badge> $badges
     *
     * @return list<string>
     */
    private function codes(array $badges): array
    {
        return array_map(static fn (Badge $badge): string => $badge->code, $badges);
    }

    /**
     * @param list<ResourceReference> $members
     *
     * @return list<string>
     */
    private function references(array $members): array
    {
        return array_map(static fn (ResourceReference $member): string => $member->toString(), $members);
    }

    private function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }
}
