<?php

declare(strict_types=1);

namespace Tilttek\CosplayContest\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use Phil\ProposalReview\Aggregation;
use Phil\ProposalReview\Criterion;
use Phil\ProposalReview\Exception\InvalidInput;
use Phil\ProposalReview\Memory\InMemoryCampaignStore;
use Phil\ProposalReview\Memory\InMemoryProposalStore;
use Phil\ProposalReview\Memory\InMemoryReviewStore;
use Phil\ProposalReview\Phase;
use Phil\ProposalReview\PhaseWindow;
use Phil\ProposalReview\Proposal;
use Phil\ProposalReview\ReviewBoard;
use Phil\ProposalReview\ReviewPolicy;
use Phil\ProposalReview\Schedule;
use Phil\ProposalReview\Score;
use Phil\ProposalReview\Visibility;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Tilttek\CosplayContest\Exception\InvalidCosplayContest;
use Tilttek\CosplayContest\Exception\UnknownEntry;
use Tilttek\CosplayContest\Jury;
use Tilttek\CosplayContest\Tests\Unit\Fixture\Masquerade;

#[CoversClass(Jury::class)]
final class JuryTest extends TestCase
{
    public function testTheUsualGridWeighsCraftsmanshipFirst(): void
    {
        $criteria = Jury::criteria();

        self::assertSame(['craftsmanship', 'accuracy', 'presentation'], array_map(static fn (Criterion $criterion): string => $criterion->id, $criteria));
        self::assertSame([3, 2, 1], array_map(static fn (Criterion $criterion): int => $criterion->weight, $criteria));
        self::assertSame([0, 0, 0], array_map(static fn (Criterion $criterion): int => $criterion->min, $criteria));
        self::assertSame([10, 10, 10], array_map(static fn (Criterion $criterion): int => $criterion->max, $criteria));
    }

    public function testTheUsualPolicyIsOpenIndependentAndFree(): void
    {
        $policy = Jury::policy();

        self::assertFalse($policy->blind);
        self::assertSame(3, $policy->minReviews);
        self::assertNull($policy->maxReviews);
        self::assertSame(Aggregation::Mean, $policy->aggregation);
        self::assertSame(Visibility::Never, $policy->visibility);
        self::assertFalse($policy->assignedOnly);
    }

    public function testEachDivisionHasItsCampaign(): void
    {
        $campaign = Jury::campaign(Masquerade::contest(), 'master', $this->schedule());

        self::assertSame('spring.master', $campaign->id);
        self::assertSame('spring.master', Jury::campaignId(Masquerade::contest(), 'master'));
        self::assertEquals(Jury::criteria(), $campaign->criteria);
        self::assertEquals(Jury::policy(), $campaign->policy);

        $own = Jury::campaign(Masquerade::contest(), 'master', $this->schedule(), [new Criterion('wow')], new ReviewPolicy(minReviews: 1));

        self::assertSame(['wow'], array_map(static fn (Criterion $criterion): string => $criterion->id, $own->criteria));
        self::assertSame(1, $own->policy->minReviews);
    }

    public function testACampaignOfAnUnknownDivisionIsRefused(): void
    {
        $this->expectException(UnknownEntry::class);

        Jury::campaign(Masquerade::contest(), 'elders', $this->schedule());
    }

    public function testCriteriaTheReviewRefusesAreRefusedUnderTheLibrarysException(): void
    {
        try {
            Jury::campaign(Masquerade::contest(), 'master', $this->schedule(), []);
            self::fail('A campaign without criteria was built.');
        } catch (InvalidCosplayContest $invalidCosplayContest) {
            self::assertSame('A campaign has 1 to 50 criteria.', $invalidCosplayContest->getMessage());
            self::assertInstanceOf(InvalidInput::class, $invalidCosplayContest->getPrevious());
        }
    }

    public function testTheProposalsAreTheRegisteredEntriesWithTheirContestantsAsAuthors(): void
    {
        $registrations = Masquerade::registrations()->register(Masquerade::entry('b3', 'beginner', 'u20'), Masquerade::open());
        $proposals = Jury::proposals($registrations, 'group');

        self::assertCount(1, $proposals);
        self::assertSame('spring.group', $proposals[0]->campaign);
        self::assertSame('g1', $proposals[0]->id);
        self::assertSame(['u5', 'u6', 'u7'], $proposals[0]->authors);
        self::assertSame(['b1', 'b2'], array_map(static fn (Proposal $proposal): string => $proposal->id, Jury::proposals($registrations, 'beginner')));
    }

    public function testAJudgeNeverScoresAnEntryTheyArePartOf(): void
    {
        $clock = new MockClock(new DateTimeImmutable('2027-05-21 13:00', new DateTimeZone('UTC')));
        $campaigns = new InMemoryCampaignStore();
        $proposals = new InMemoryProposalStore();
        $board = new ReviewBoard($campaigns, $proposals, new InMemoryReviewStore(), $clock);
        $registrations = Masquerade::registrations();
        $campaigns->save(Jury::campaign($registrations->contest, 'beginner', $this->schedule()));

        foreach (Jury::proposals($registrations, 'beginner') as $proposal) {
            $proposals->save($proposal);
        }

        self::assertFalse($board->mayReview('u1', 'spring.beginner', 'b1'));
        self::assertTrue($board->mayReview('u1', 'spring.beginner', 'b2'));

        $board->review('spring.beginner', 'b2', 'u1', [new Score('craftsmanship', 8), new Score('accuracy', 7), new Score('presentation', 9)]);

        self::assertSame('b2', $board->standings('spring.beginner')[0]->proposal);
    }

    private function schedule(): Schedule
    {
        $utc = new DateTimeZone('UTC');

        return new Schedule([
            new PhaseWindow(Phase::Review, new DateTimeImmutable('2027-05-21 12:00', $utc), new DateTimeImmutable('2027-05-21 18:00', $utc)),
            new PhaseWindow(Phase::Deliberation, new DateTimeImmutable('2027-05-21 18:00', $utc), new DateTimeImmutable('2027-05-21 19:00', $utc)),
        ]);
    }
}
