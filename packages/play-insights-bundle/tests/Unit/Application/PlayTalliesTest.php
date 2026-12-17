<?php

declare(strict_types=1);

namespace Tilttek\PlayInsightsBundle\Tests\Unit\Application;

use DateTimeImmutable;
use DateTimeZone;
use Override;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\Badges\Award;
use Tilttek\Badges\Badge;
use Tilttek\Badges\Criterion\Manual;
use Tilttek\PlayInsightsBundle\Application\PlayRecorder;
use Tilttek\PlayInsightsBundle\Application\PlayTallies;
use Tilttek\PlayInsightsBundle\Domain\Tally;
use Tilttek\PlayInsightsBundle\Domain\TallyKind;
use Tilttek\PlayInsightsBundle\Infrastructure\Memory\InMemoryTallyStore;
use Tilttek\Progression\LevelChange;
use Tilttek\Progression\ReachedMilestone;
use Tilttek\Quests\Completion;
use Tilttek\Quests\Duel\Duel;
use Tilttek\Quests\Quest;
use Tilttek\Quests\QuestCompleted;
use Tilttek\Quests\Scope;
use Tilttek\Quests\Step;

#[CoversClass(PlayTallies::class)]
final class PlayTalliesTest extends TestCase
{
    private const string MEMBER = 'member:0190f5c2-7b1e-7c3a-9d4e-1f2a3b4c5d6e';

    private InMemoryTallyStore $store;

    private PlayTallies $tallies;

    #[Override]
    protected function setUp(): void
    {
        $this->store = new InMemoryTallyStore();
        $this->tallies = new PlayTallies(new PlayRecorder($this->store, new MockClock('2026-01-01', 'UTC'), new DateTimeZone('UTC')));
    }

    public function testACompletedQuestCountsEachOfItsStepsSucceededOnTheDayItWasCompleted(): void
    {
        $this->tallies->completed($this->completed());

        self::assertSame(['2026-12-10 hunt lair succeeded 1', '2026-12-10 hunt track succeeded 1'], $this->written(TallyKind::QuestStep));
    }

    public function testALevelUpCountsEachLevelCrossed(): void
    {
        $this->tallies->leveledUp($this->change(2, 5));

        self::assertSame(['2026-12-11 warrior 3 1', '2026-12-11 warrior 4 1', '2026-12-11 warrior 5 1'], $this->written(TallyKind::Level));
    }

    public function testABadgeAwardedIsCountedOnItsDay(): void
    {
        $badge = new Badge('first-blood', 'First blood', new Manual());

        $this->tallies->awarded(new Award('first-blood', ResourceReference::fromString(self::MEMBER), 1, new DateTimeImmutable('2026-12-12 08:00', new DateTimeZone('UTC'))), $badge);

        self::assertSame(['2026-12-12 first-blood 1'], $this->written(TallyKind::Badge));
    }

    public function testWhatUndoesOrDoesNotProgressCountsNothing(): void
    {
        $member = ResourceReference::fromString(self::MEMBER);
        $badge = new Badge('first-blood', 'First blood', new Manual());
        $award = new Award('first-blood', $member, 1, new DateTimeImmutable('2026-12-12'));
        $duel = new Duel('duel-1', 'hunt', $member, ResourceReference::of('member', 'b'), new DateTimeImmutable('2026-12-12'));

        $this->tallies->leveledDown($this->change(5, 2));
        $this->tallies->revoked($award, $badge);
        $this->tallies->milestoneReached(new ReachedMilestone('warrior', 'veteran', $member, $member, 'all', new DateTimeImmutable('2026-12-12'), 'activity:1'));
        $this->tallies->duelWon($duel);
        $this->tallies->duelExpired($duel);

        foreach (TallyKind::cases() as $kind) {
            self::assertSame([], $this->written($kind));
        }
    }

    public function testNoCountKeepsWhoPlayed(): void
    {
        $this->tallies->completed($this->completed());
        $this->tallies->leveledUp($this->change(1, 2));
        $this->tallies->awarded(new Award('first-blood', ResourceReference::fromString(self::MEMBER), 1, new DateTimeImmutable('2026-12-12')), new Badge('first-blood', 'First blood', new Manual()));

        $written = serialize(array_map(fn (TallyKind $kind): array => $this->store->between($kind, '0000-01-01', '9999-12-31'), TallyKind::cases()));

        self::assertStringNotContainsString('0190f5c2', $written);
        self::assertStringNotContainsString('member', $written);
        self::assertStringNotContainsString('activity', $written);
    }

    private function completed(): QuestCompleted
    {
        $member = ResourceReference::fromString(self::MEMBER);
        $scope = new Scope(['quest.progressed']);

        return new QuestCompleted(
            new Quest('hunt', [new Step('track', $scope), new Step('lair', $scope)]),
            new Completion('hunt', 'always', $member, new DateTimeImmutable('2026-12-10 23:00', new DateTimeZone('UTC')), 'activity:42'),
            [$member],
        );
    }

    private function change(int $from, int $to): LevelChange
    {
        return new LevelChange('warrior', ResourceReference::fromString(self::MEMBER), 'all', $from, $to, new DateTimeImmutable('2026-12-11 10:00', new DateTimeZone('UTC')), 'activity:7');
    }

    /**
     * @return list<string>
     */
    private function written(TallyKind $kind): array
    {
        return array_map(static fn (Tally $tally): string => implode(' ', array_filter([$tally->day, $tally->key->name, $tally->key->part, $tally->key->outcomeColumn(), (string) $tally->count], static fn (string $column): bool => '' !== $column)), $this->store->between($kind, '0000-01-01', '9999-12-31'));
    }
}
