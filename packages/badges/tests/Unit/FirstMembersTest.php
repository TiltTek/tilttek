<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Tilttek\Activity\Activity;
use Tilttek\Activity\Journal;
use Tilttek\Activity\Log\InMemoryActivityLog;
use Tilttek\Activity\Projection\InMemoryCheckpoints;
use Tilttek\Activity\Projection\LiveProjections;
use Tilttek\Activity\Projection\Projections;
use Tilttek\Activity\Projection\Projector;
use Tilttek\Badges\BadgeProjection;
use Tilttek\Badges\Badges;
use Tilttek\Badges\Catalog;
use Tilttek\Badges\Evaluator;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\LimitReached;
use Tilttek\Badges\Store\InMemoryAwardStore;
use Tilttek\Badges\Store\InMemoryGrantStore;
use Tilttek\Badges\Store\InMemoryHolders;
use Tilttek\Badges\Store\InMemoryProfileStore;
use Tilttek\Badges\Store\InMemoryProgressStore;
use Tilttek\Badges\Tests\Unit\Fixture\Clock;

#[CoversClass(Badges::class)]
#[CoversClass(BadgeProjection::class)]
#[CoversClass(LimitReached::class)]
final class FirstMembersTest extends TestCase
{
    private InMemoryProgressStore $progress;

    private InMemoryAwardStore $awards;

    private Catalog $catalog;

    #[Override]
    protected function setUp(): void
    {
        $this->progress = new InMemoryProgressStore();
        $this->awards = new InMemoryAwardStore();
        $this->catalog = Catalog::fromArray([
            'founder' => ['limit' => 2, 'criterion' => ['manual' => true]],
            'pioneer' => ['limit' => 2, 'criterion' => ['first' => ['verbs' => ['news.commented']]]],
            'open' => ['criterion' => ['manual' => true]],
        ]);
    }

    public function testABadgeKeptForItsFirstMembersGoesToNoOneElse(): void
    {
        $badges = $this->badges(new InMemoryHolders($this->awards));

        $badges->award($this->member('1'), 'founder');
        $badges->award($this->member('2'), 'founder');
        self::assertSame(1, $badges->award($this->member('1'), 'founder')->number);
        self::assertSame('founder', $badges->awardable($this->member('2'), 'founder')->code);

        try {
            $badges->award($this->member('3'), 'founder');
            self::fail('The third member got a badge kept for two.');
        } catch (LimitReached $limitReached) {
            self::assertSame('The badge "founder" went to its first 2 members: no one else earns it.', $limitReached->getMessage());
        }

        self::assertSame(1, $badges->award($this->member('3'), 'open')->number);
    }

    public function testALimitedBadgeIsAwardedWhileAPlaceRemains(): void
    {
        $badges = $this->badges(new InMemoryHolders($this->awards));
        $badges->award($this->member('1'), 'founder');

        self::assertSame('founder', $badges->awardable($this->member('2'), 'founder')->code);
    }

    public function testALimitedBadgeNeedsTheHoldersToCount(): void
    {
        $badges = $this->badges();
        self::assertSame('open', $badges->awardable($this->member('1'), 'open')->code);

        $this->expectException(InvalidBadge::class);
        $this->expectExceptionMessageIsOrContains('The badge "founder" is kept for its first members: counting them takes the holders.');
        $badges->award($this->member('1'), 'founder');
    }

    public function testTheActivityAwardsALimitedBadgeToItsFirstMembersOnly(): void
    {
        $journal = $this->journal(new InMemoryHolders($this->awards));

        foreach (['1', '2', '3', '1'] as $index => $member) {
            $journal->record(Activity::of('c'.$index, 'member:'.$member, 'news.commented', new DateTimeImmutable('2026-11-01 10:00:00 UTC')));
        }

        self::assertSame(['member:1', 'member:2'], $this->holders('pioneer'));
    }

    public function testWithoutTheHoldersTheActivityAwardsALimitedBadgeToNoOne(): void
    {
        $this->journal(null)->record(Activity::of('c1', 'member:1', 'news.commented', new DateTimeImmutable('2026-11-01 10:00:00 UTC')));

        self::assertSame([], $this->holders('pioneer'));
    }

    private function badges(?InMemoryHolders $holders = null): Badges
    {
        return new Badges(new Evaluator($this->catalog, $this->progress), $this->progress, $this->awards, new InMemoryProfileStore(), new InMemoryGrantStore(), new Clock(), holders: $holders);
    }

    private function journal(?InMemoryHolders $holders): Journal
    {
        $log = new InMemoryActivityLog();
        $projection = new BadgeProjection(new Evaluator($this->catalog, $this->progress), $this->progress, $this->awards, holders: $holders);

        return new Journal($log, new Clock(), observers: [new LiveProjections(new Projector($log, new InMemoryCheckpoints()), new Projections([$projection]))]);
    }

    /**
     * @return list<string>
     */
    private function holders(string $badge): array
    {
        $holders = [];

        foreach (['1', '2', '3'] as $member) {
            foreach ($this->awards->of($this->member($member), $badge) as $award) {
                $holders[] = $award->member->toString();
            }
        }

        return $holders;
    }

    private function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }
}
