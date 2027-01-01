<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Badges\Award;
use Tilttek\Badges\Badges;
use Tilttek\Badges\Catalog;
use Tilttek\Badges\Evaluator;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\LimitReached;
use Tilttek\Badges\Exception\NotEarned;
use Tilttek\Badges\Store\AwardStore;
use Tilttek\Badges\Store\InMemoryAwardStore;
use Tilttek\Badges\Store\InMemoryGrantStore;
use Tilttek\Badges\Store\InMemoryHolders;
use Tilttek\Badges\Store\InMemoryProfileStore;
use Tilttek\Badges\Store\InMemoryProgressStore;
use Tilttek\Badges\Tests\Unit\Fixture\Clock;
use Tilttek\Badges\Tests\Unit\Fixture\Counted;
use Tilttek\Badges\Tests\Unit\Fixture\Purse;
use Tilttek\Badges\Tests\Unit\Fixture\RacingAwardStore;
use Tilttek\Badges\Unlocks;

#[CoversClass(Unlocks::class)]
#[CoversClass(NotEarned::class)]
final class UnlocksTest extends TestCase
{
    private Purse $purse;

    private Badges $badges;

    private Unlocks $unlocks;

    #[Override]
    protected function setUp(): void
    {
        $this->purse = new Purse();
        $awards = new InMemoryAwardStore();
        $progress = new InMemoryProgressStore();
        $catalog = Catalog::fromArray([
            'patron' => ['price' => ['amount' => 500], 'criterion' => ['manual' => true]],
            'crowned' => ['price' => ['amount' => 3, 'currency' => 'crowns'], 'criterion' => ['manual' => true]],
            'veteran' => ['price' => ['amount' => 1000, 'unlock' => 'automatic'], 'criterion' => ['manual' => true]],
            'elder' => ['price' => ['amount' => 2000, 'unlock' => 'automatic'], 'criterion' => ['manual' => true]],
            'first' => ['limit' => 1, 'price' => ['amount' => 100, 'unlock' => 'automatic'], 'criterion' => ['manual' => true]],
            'retired' => ['archived' => true, 'price' => ['amount' => 1, 'unlock' => 'automatic'], 'criterion' => ['manual' => true]],
            'plain' => ['criterion' => ['manual' => true]],
        ]);
        $this->badges = new Badges(new Evaluator($catalog, $progress), $progress, $awards, new InMemoryProfileStore(), new InMemoryGrantStore(), new Clock(), holders: new InMemoryHolders($awards));
        $this->unlocks = new Unlocks($this->badges, $this->purse);
    }

    public function testAMemberSpendsTheirPointsOnABadge(): void
    {
        $this->purse->balances['member:1'] = 600;
        $award = $this->unlocks->unlock($this->member('1'), 'patron');

        self::assertSame(['patron', 1, 'points:500', true], [$award->badge, $award->number, $award->cause, $award->manual]);
        self::assertSame(100, $this->purse->balance('member:1'));
        self::assertSame(['badge:patron:member:1' => ['member:1', 500, 'badge:patron', null]], $this->purse->spent);
        self::assertSame(1, $this->purse->asked);

        self::assertEquals($award, $this->unlocks->unlock($this->member('1'), 'patron'));
        self::assertSame(100, $this->purse->balance('member:1'));
    }

    public function testABadgeHeldByHandCostsNothing(): void
    {
        $held = $this->badges->award($this->member('1'), 'patron');

        self::assertEquals($held, $this->unlocks->unlock($this->member('1'), 'patron'));
        self::assertSame([], $this->purse->spent);
    }

    public function testTheCurrencyOfThePriceIsSpent(): void
    {
        $this->purse->balances['member:1'] = 3;
        $this->unlocks->unlock($this->member('1'), 'crowned');

        self::assertSame(['member:1', 3, 'badge:crowned', 'crowns'], $this->purse->spent['badge:crowned:member:1']);
    }

    public function testABadgeIsNotOpenedWithoutThePoints(): void
    {
        $this->purse->balances['member:1'] = 499;

        try {
            $this->unlocks->unlock($this->member('1'), 'patron');
            self::fail('A badge opened without its points.');
        } catch (NotEarned $notEarned) {
            self::assertSame('member:1 does not have the 500 points the badge "patron" opens against.', $notEarned->getMessage());
        }

        self::assertFalse($this->badges->has($this->member('1'), 'patron'));
    }

    public function testOnlyABadgeOpenedByAGestureIsBought(): void
    {
        $this->purse->balances['member:1'] = 5000;

        foreach (['veteran', 'plain'] as $code) {
            try {
                $this->unlocks->unlock($this->member('1'), $code);
                self::fail('A badge without a price opened by a gesture was bought.');
            } catch (InvalidBadge $invalidBadge) {
                self::assertSame(\sprintf('The badge "%s" is not opened by spending points.', $code), $invalidBadge->getMessage());
            }
        }

        self::assertSame([], $this->purse->spent);
    }

    public function testTheLastPlaceGoneMeanwhileCostsNothing(): void
    {
        $this->purse->balances['member:1'] = 600;
        [$badges, $unlocks] = $this->limited(new Counted([1, 2]));

        try {
            $unlocks->unlock($this->member('1'), 'duo');
            self::fail('A badge kept for two went to three.');
        } catch (LimitReached) {
        }

        self::assertSame([], $this->purse->spent);
        self::assertSame(600, $this->purse->balance('member:1'));
        self::assertFalse($badges->has($this->member('1'), 'duo'));
    }

    public function testThePlaceIsGivenBackWithoutThePoints(): void
    {
        $this->purse->balances['member:1'] = 499;
        [$badges, $unlocks] = $this->limited(new Counted([1]));

        try {
            $unlocks->unlock($this->member('1'), 'duo');
            self::fail('A badge opened without its points.');
        } catch (NotEarned $notEarned) {
            self::assertSame('member:1 does not have the 500 points the badge "duo" opens against.', $notEarned->getMessage());
        }

        self::assertFalse($badges->has($this->member('1'), 'duo'));
    }

    public function testThePlaceIsGivenBackWhenTheWalletFails(): void
    {
        $this->purse->balances['member:1'] = 600;
        $this->purse->failures = 1;
        [$badges, $unlocks] = $this->limited(new Counted([1]));

        try {
            $unlocks->unlock($this->member('1'), 'duo');
            self::fail('The wallet did not fail.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame('The wallet is unreachable.', $runtimeException->getMessage());
        }

        self::assertFalse($badges->has($this->member('1'), 'duo'));

        $award = $unlocks->unlock($this->member('1'), 'duo');
        self::assertSame(['duo', 'points:500', true], [$award->badge, $award->cause, $award->manual]);
        self::assertSame(['badge:duo:member:1' => ['member:1', 500, 'badge:duo', null]], $this->purse->spent);
        self::assertSame(100, $this->purse->balance('member:1'));
    }

    public function testABadgeGivenByHandMeanwhileIsKeptAndCostsNothing(): void
    {
        $gift = new Award('duo', $this->member('1'), 1, new DateTimeImmutable('2026-11-07 12:00:00 UTC'), 'A gift', true);
        $store = new RacingAwardStore();
        $store->rivals = [$gift];
        [$badges, $unlocks] = $this->limited(new Counted([1]), $store);

        self::assertSame($gift, $unlocks->unlock($this->member('1'), 'duo'));
        self::assertSame([], $this->purse->spent);
        self::assertTrue($badges->has($this->member('1'), 'duo'));
    }

    public function testABadgeWithoutALimitIsPaidBeforeItIsAwarded(): void
    {
        $this->purse->balances['member:1'] = 600;
        $store = new RacingAwardStore();
        $store->failures = 1;

        $progress = new InMemoryProgressStore();
        $catalog = Catalog::fromArray(['patron' => ['price' => ['amount' => 500], 'criterion' => ['manual' => true]]]);
        $unlocks = new Unlocks(new Badges(new Evaluator($catalog, $progress), $progress, $store, new InMemoryProfileStore(), new InMemoryGrantStore(), new Clock()), $this->purse);

        try {
            $unlocks->unlock($this->member('1'), 'patron');
            self::fail('The store did not fail.');
        } catch (RuntimeException) {
        }

        self::assertSame(100, $this->purse->balance('member:1'));
        self::assertSame('patron', $unlocks->unlock($this->member('1'), 'patron')->badge);
        self::assertSame(100, $this->purse->balance('member:1'));
    }

    public function testTheMilestonesTheEarnedPointsReachAreAwarded(): void
    {
        $this->purse->earned['member:1/points'] = 1000;
        $awards = $this->unlocks->sweep($this->member('1'));

        self::assertSame([['veteran', 'points:earned'], ['first', 'points:earned']], array_map(static fn (Award $award): array => [$award->badge, $award->cause], $awards));
        self::assertSame([], $this->purse->spent);
        self::assertSame([], $this->unlocks->sweep($this->member('1')));
    }

    public function testAMilestoneKeptForItsFirstMembersIsSkippedOnceTaken(): void
    {
        $this->purse->earned['member:1/points'] = 100;
        $this->purse->earned['member:2/points'] = 2000;
        $this->unlocks->sweep($this->member('1'));

        self::assertSame(['veteran', 'elder'], array_map(static fn (Award $award): string => $award->badge, $this->unlocks->sweep($this->member('2'))));
        $this->expectException(LimitReached::class);
        $this->badges->award($this->member('2'), 'first');
    }

    /**
     * @return array{Badges, Unlocks}
     */
    private function limited(Counted $holders, AwardStore $awards = new InMemoryAwardStore()): array
    {
        $progress = new InMemoryProgressStore();
        $catalog = Catalog::fromArray(['duo' => ['limit' => 2, 'price' => ['amount' => 500], 'criterion' => ['manual' => true]]]);
        $badges = new Badges(new Evaluator($catalog, $progress), $progress, $awards, new InMemoryProfileStore(), new InMemoryGrantStore(), new Clock(), holders: $holders);

        return [$badges, new Unlocks($badges, $this->purse)];
    }

    private function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }
}
