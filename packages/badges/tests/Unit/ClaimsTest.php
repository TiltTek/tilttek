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
use Tilttek\Badges\Badges;
use Tilttek\Badges\Catalog;
use Tilttek\Badges\Claim;
use Tilttek\Badges\ClaimKind;
use Tilttek\Badges\Claims;
use Tilttek\Badges\ClaimStatus;
use Tilttek\Badges\Evaluator;
use Tilttek\Badges\Exception\ClaimRefused;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\LimitReached;
use Tilttek\Badges\Exception\UnknownBadge;
use Tilttek\Badges\Exception\UnknownClaim;
use Tilttek\Badges\Store\InMemoryAwardStore;
use Tilttek\Badges\Store\InMemoryClaimStore;
use Tilttek\Badges\Store\InMemoryGrantStore;
use Tilttek\Badges\Store\InMemoryHolders;
use Tilttek\Badges\Store\InMemoryProfileStore;
use Tilttek\Badges\Store\InMemoryProgressStore;
use Tilttek\Badges\Tests\Unit\Fixture\Clock;
use Tilttek\Badges\Tests\Unit\Fixture\Counted;
use Tilttek\Badges\Tests\Unit\Fixture\RacingClaimStore;

#[CoversClass(Claims::class)]
#[CoversClass(Claim::class)]
#[CoversClass(ClaimRefused::class)]
#[CoversClass(UnknownClaim::class)]
final class ClaimsTest extends TestCase
{
    private InMemoryClaimStore $store;

    private Clock $clock;

    private Badges $badges;

    private Claims $claims;

    #[Override]
    protected function setUp(): void
    {
        $awards = new InMemoryAwardStore();
        $this->store = new InMemoryClaimStore();
        $this->clock = new Clock();
        $progress = new InMemoryProgressStore();
        $catalog = Catalog::fromArray([
            'gm' => ['requestable' => true, 'criterion' => ['manual' => true]],
            'host' => ['nominable' => true, 'criterion' => ['manual' => true]],
            'helper' => ['nominable' => true, 'repeatable' => true, 'criterion' => ['manual' => true]],
            'plain' => ['criterion' => ['manual' => true]],
            'old' => ['archived' => true, 'requestable' => true, 'criterion' => ['manual' => true]],
            'trial' => ['draft' => true, 'requestable' => true, 'criterion' => ['manual' => true]],
            'founder' => ['limit' => 1, 'requestable' => true, 'criterion' => ['manual' => true]],
        ]);
        $this->badges = new Badges(new Evaluator($catalog, $progress), $progress, $awards, new InMemoryProfileStore(), new InMemoryGrantStore(), $this->clock, holders: new InMemoryHolders($awards));
        $this->claims = new Claims($this->badges, $this->store, $this->clock, 2, 3);
    }

    public function testARequestIsApprovedIntoAnAward(): void
    {
        $claim = $this->claims->request($this->member('1'), 'gm', 'I ran my first game.', 'media:42');

        self::assertMatchesRegularExpression('/^[0-9a-f]{16}$/D', $claim->id);
        self::assertSame([ClaimKind::Request, 'gm', 'member:1', 'I ran my first game.', 'media:42', null, ClaimStatus::Pending, '2026-11-07 12:00'], [
            $claim->kind, $claim->badge, $claim->candidate->toString(), $claim->text, $claim->evidence, $claim->nominator, $claim->status, $claim->submittedAt->format('Y-m-d H:i'),
        ]);
        self::assertEquals([$claim], $this->claims->pending());

        $this->clock->set('2026-11-08 09:00:00 UTC');
        $award = $this->claims->approve($claim->id, $this->member('9'), 'Welcome, game master.');

        self::assertSame(['gm', 'member:1', 'claim:'.$claim->id, true], [$award->badge, $award->member->toString(), $award->cause, $award->manual]);
        $decided = $this->store->get($claim->id);
        self::assertNotNull($decided);
        self::assertSame([ClaimStatus::Approved, 'member:9', '2026-11-08 09:00', 'Welcome, game master.'], [$decided->status, $decided->reviewer?->toString(), $decided->decidedAt?->format('Y-m-d H:i'), $decided->answer]);
        self::assertSame([], $this->claims->pending());
        self::assertTrue($this->badges->has($this->member('1'), 'gm'));
    }

    public function testARefusalSaysWhyAndAllowsANewRequest(): void
    {
        $claim = $this->claims->request($this->member('1'), 'gm', 'I ran my first game.');
        $refused = $this->claims->refuse($claim->id, $this->member('9'), 'A one-shot is not a campaign.');

        self::assertSame([ClaimStatus::Refused, 'A one-shot is not a campaign.'], [$refused->status, $refused->answer]);
        self::assertEquals($refused, $this->store->get($claim->id));
        self::assertFalse($this->badges->has($this->member('1'), 'gm'));
        self::assertSame(ClaimStatus::Pending, $this->claims->request($this->member('1'), 'gm', 'Now a campaign.')->status);
    }

    public function testAClaimIsDecidedOnce(): void
    {
        $claim = $this->claims->request($this->member('1'), 'gm', 'Mine.');
        $this->claims->approve($claim->id, $this->member('9'));

        $this->expectException(InvalidBadge::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('The claim "%s" is already approved.', $claim->id));
        $this->claims->refuse($claim->id, $this->member('9'), 'No.');
    }

    public function testADecisionTakenFirstElsewhereWins(): void
    {
        $claim = $this->claims->request($this->member('1'), 'gm', 'Mine.');
        $racing = new Claims($this->badges, new RacingClaimStore($this->store), $this->clock);

        foreach ([fn (): Award => $racing->approve($claim->id, $this->member('9')), fn (): Claim => $racing->refuse($claim->id, $this->member('9'), 'No.')] as $decide) {
            try {
                $decide();
                self::fail('The second decision was kept.');
            } catch (InvalidBadge $invalidBadge) {
                self::assertSame(\sprintf('The claim "%s" was decided by someone else first.', $claim->id), $invalidBadge->getMessage());
            }
        }

        self::assertFalse($this->badges->has($this->member('1'), 'gm'));
    }

    /**
     * @return iterable<string, array{bool, string}>
     */
    public static function interestedReviewers(): iterable
    {
        yield 'the member who requests' => [false, '1'];
        yield 'the member nominated' => [true, '1'];
        yield 'the nominator' => [true, '2'];
    }

    #[DataProvider('interestedReviewers')]
    public function testNoOneDecidesOnTheirOwnClaim(bool $nomination, string $reviewer): void
    {
        $claim = $nomination
            ? $this->claims->nominate($this->member('2'), $this->member('1'), 'host', 'A great host.')
            : $this->claims->request($this->member('1'), 'gm', 'I ran my first game.');
        $refused = 0;

        foreach ([fn (): Award => $this->claims->approve($claim->id, $this->member($reviewer)), fn (): Claim => $this->claims->refuse($claim->id, $this->member($reviewer), 'No.')] as $decide) {
            try {
                $decide();
            } catch (ClaimRefused $claimRefused) {
                self::assertSame('A member does not decide on a claim they made or that is about them: another person does.', $claimRefused->getMessage());
                ++$refused;
            }
        }

        self::assertSame(2, $refused);
        self::assertTrue($this->store->get($claim->id)?->isPending());
        self::assertFalse($this->badges->has($this->member('1'), $claim->badge));
        self::assertSame($claim->badge, $this->claims->approve($claim->id, $this->member('9'))->badge);
    }

    public function testAnUnknownClaim(): void
    {
        $this->expectException(UnknownClaim::class);
        $this->expectExceptionMessageIsOrContains('There is no claim "nope".');
        $this->claims->approve('nope', $this->member('9'));
    }

    public function testAnApprovalBeyondTheLimitLeavesTheClaimPending(): void
    {
        $claim = $this->claims->request($this->member('1'), 'founder', 'I was there.');
        $this->badges->award($this->member('2'), 'founder');

        try {
            $this->claims->approve($claim->id, $this->member('9'));
            self::fail('A badge kept for one went to two.');
        } catch (LimitReached) {
            self::assertTrue($this->store->get($claim->id)?->isPending());
        }
    }

    public function testAnApprovalWhoseLastPlaceWentMeanwhileLeavesTheClaimPending(): void
    {
        $progress = new InMemoryProgressStore();
        $holders = new Counted([1, 1, 2]);
        $catalog = Catalog::fromArray(['duo' => ['limit' => 2, 'requestable' => true, 'criterion' => ['manual' => true]]]);
        $badges = new Badges(new Evaluator($catalog, $progress), $progress, new InMemoryAwardStore(), new InMemoryProfileStore(), new InMemoryGrantStore(), $this->clock, holders: $holders);
        $claims = new Claims($badges, $this->store, $this->clock);
        $claim = $claims->request($this->member('1'), 'duo', 'I was there.');

        try {
            $claims->approve($claim->id, $this->member('9'));
            self::fail('A badge kept for two went to three.');
        } catch (LimitReached) {
        }

        self::assertEquals($claim, $this->store->get($claim->id));
        self::assertFalse($badges->has($this->member('1'), 'duo'));

        $holders->counts = [1];
        self::assertSame('claim:'.$claim->id, $claims->approve($claim->id, $this->member('9'))->cause);
        self::assertSame(ClaimStatus::Approved, $this->store->get($claim->id)?->status);
    }

    public function testANominationByAPeer(): void
    {
        $claim = $this->claims->nominate($this->member('2'), $this->member('1'), 'host', 'A great host.');

        self::assertSame([ClaimKind::Nomination, 'member:2', 'member:1'], [$claim->kind, $claim->nominator?->toString(), $claim->candidate->toString()]);
        self::assertSame('host', $this->claims->approve($claim->id, $this->member('9'))->badge);
    }

    public function testNoNominationAgainAfterARefusal(): void
    {
        $claim = $this->claims->nominate($this->member('2'), $this->member('1'), 'host', 'A great host.');
        $this->claims->refuse($claim->id, $this->member('9'), 'Not yet.');

        $this->expectException(ClaimRefused::class);
        $this->expectExceptionMessageIsOrContains('A nomination of member:1 for "host" was refused: they are not nominated for it again.');
        $this->claims->nominate($this->member('3'), $this->member('1'), 'host', 'Still great.');
    }

    public function testARefusedRequestDoesNotStopANomination(): void
    {
        $claim = $this->claims->nominate($this->member('2'), $this->member('1'), 'helper', 'Helps.');
        $this->claims->approve($claim->id, $this->member('9'));

        self::assertSame('helper', $this->claims->nominate($this->member('3'), $this->member('1'), 'helper', 'Helps again.')->badge);
    }

    public function testANominatorHasAFewNominationsPending(): void
    {
        $this->claims->nominate($this->member('2'), $this->member('1'), 'host', 'One.');
        $this->claims->nominate($this->member('2'), $this->member('3'), 'host', 'Two.');

        $this->expectException(ClaimRefused::class);
        $this->expectExceptionMessageIsOrContains('member:2 has 2 nominations pending, as many as allowed.');
        $this->claims->nominate($this->member('2'), $this->member('4'), 'host', 'Three.');
    }

    public function testABadgeHasAFewNominationsPending(): void
    {
        $this->claims->nominate($this->member('2'), $this->member('1'), 'host', 'One.');
        $this->claims->nominate($this->member('3'), $this->member('4'), 'host', 'Two.');
        $this->claims->nominate($this->member('5'), $this->member('6'), 'host', 'Three.');

        $this->expectException(ClaimRefused::class);
        $this->expectExceptionMessageIsOrContains('The badge "host" has 3 nominations pending, as many as allowed.');
        $this->claims->nominate($this->member('7'), $this->member('8'), 'host', 'Four.');
    }

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function refusedClaims(): iterable
    {
        yield 'a request for a badge not requested' => ['request', '1', 'plain', 'The badge "plain" is not requested: it is earned otherwise.'];
        yield 'a nomination for a badge not nominated' => ['nominate', '1', 'gm', 'The badge "gm" is not nominated: it is earned otherwise.'];
        yield 'a nomination of oneself' => ['nominate', '2', 'host', 'A member requests a badge for themselves; they do not nominate themselves.'];
        yield 'a badge held' => ['request', 'held', 'gm', 'member:1 already holds the badge "gm".'];
        yield 'a claim pending' => ['request', 'pending', 'gm', 'A claim for member:1 to receive "gm" waits for a decision.'];
    }

    #[DataProvider('refusedClaims')]
    public function testAClaimTheQueueDoesNotTake(string $action, string $who, string $badge, string $message): void
    {
        if ('held' === $who) {
            $this->badges->award($this->member('1'), $badge);
        }

        if ('pending' === $who) {
            $this->claims->request($this->member('1'), $badge, 'First.');
        }

        $this->expectException(ClaimRefused::class);
        $this->expectExceptionMessageIsOrContains($message);

        if ('request' === $action) {
            $this->claims->request($this->member('1'), $badge, 'Mine.');
        }

        $this->claims->nominate($this->member('2'), $this->member('1' === $who ? '1' : '2'), $badge, 'Theirs.');
    }

    public function testAHeldRepeatableBadgeIsClaimedAgain(): void
    {
        $this->badges->award($this->member('1'), 'helper');

        self::assertSame('helper', $this->claims->nominate($this->member('2'), $this->member('1'), 'helper', 'Again.')->badge);
    }

    public function testADraftIsNotClaimed(): void
    {
        $this->expectException(UnknownBadge::class);
        $this->claims->request($this->member('1'), 'trial', 'Mine.');
    }

    public function testAnArchivedBadgeIsNotClaimed(): void
    {
        $this->expectException(InvalidBadge::class);
        $this->expectExceptionMessageIsOrContains('The badge "old" is archived: it is no longer awarded.');
        $this->claims->request($this->member('1'), 'old', 'Mine.');
    }

    public function testThePendingClaimsComeByPage(): void
    {
        $first = $this->claims->request($this->member('1'), 'gm', 'One.');
        $second = $this->claims->nominate($this->member('2'), $this->member('1'), 'host', 'Two.');
        $third = $this->claims->request($this->member('3'), 'gm', 'Three.');

        self::assertEquals([$first, $third], $this->claims->pending('gm'));
        self::assertEquals([$first], $this->claims->pending(null, 1));
        self::assertEquals([$third], $this->claims->pending(null, 100, $second->id));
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
    public function testAPageHoldsAFewClaims(int $limit): void
    {
        $this->expectException(InvalidBadge::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A page holds 1 to 100 claims; %d is not a size.', $limit));
        $this->claims->pending(null, $limit);
    }

    /**
     * @return iterable<string, array{int, int}>
     */
    public static function caps(): iterable
    {
        yield 'a nominator' => [0, 1];
        yield 'a badge' => [1, 0];
    }

    #[DataProvider('caps')]
    public function testTheCapsAllowOneNominationAtLeast(int $perNominator, int $perBadge): void
    {
        $this->expectException(InvalidBadge::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('A nominator and a badge each allow at least one pending nomination; %d and %d are not caps.', $perNominator, $perBadge));
        new Claims($this->badges, $this->store, $this->clock, $perNominator, $perBadge);
    }

    public function testTheSmallestCaps(): void
    {
        $claims = new Claims($this->badges, $this->store, $this->clock, 1, 1);
        $claims->nominate($this->member('2'), $this->member('1'), 'host', 'One.');

        $this->expectException(ClaimRefused::class);
        $this->expectExceptionMessageIsOrContains('member:2 has 1 nominations pending');
        $claims->nominate($this->member('2'), $this->member('3'), 'helper', 'Two.');
    }

    public function testTheDefaultPageHoldsFiftyClaims(): void
    {
        for ($member = 1; $member <= 51; ++$member) {
            $this->claims->request($this->member((string) $member), 'gm', 'Mine.');
        }

        self::assertCount(50, $this->claims->pending());
    }

    public function testTheDefaultCaps(): void
    {
        $claims = new Claims($this->badges, $this->store, $this->clock);

        for ($candidate = 1; $candidate <= Claims::DEFAULT_OPEN_PER_NOMINATOR; ++$candidate) {
            $claims->nominate($this->member('n'), $this->member((string) $candidate), 'host', 'Yes.');
        }

        $this->expectException(ClaimRefused::class);
        $claims->nominate($this->member('n'), $this->member('x'), 'host', 'One more.');
    }

    public function testTheDefaultCapOfABadge(): void
    {
        $claims = new Claims($this->badges, $this->store, $this->clock);

        for ($candidate = 1; $candidate <= Claims::DEFAULT_OPEN_PER_BADGE; ++$candidate) {
            $claims->nominate($this->member('n'.$candidate), $this->member((string) $candidate), 'helper', 'Yes.');
        }

        $this->expectException(ClaimRefused::class);
        $this->expectExceptionMessageIsOrContains('The badge "helper" has 20 nominations pending');
        $claims->nominate($this->member('n'), $this->member('x'), 'helper', 'One more.');
    }

    public function testAMembersClaimsAreErased(): void
    {
        $this->claims->request($this->member('1'), 'gm', 'Mine.');
        $this->claims->nominate($this->member('1'), $this->member('2'), 'host', 'Theirs.');

        self::assertSame(2, $this->claims->erase($this->member('1')));
        self::assertSame([], $this->claims->pending());
    }

    /**
     * @return iterable<string, array{callable(): Claim, string}>
     */
    public static function invalidClaims(): iterable
    {
        $at = new DateTimeImmutable('2026-11-07 10:00:00 UTC');
        $member = ResourceReference::of('member', '1');
        $peer = ResourceReference::of('member', '2');

        yield 'an id in capitals' => [static fn (): Claim => new Claim('A1', ClaimKind::Request, 'gm', $member, 'Mine.', $at), '"A1" is not a claim id: 1 to 64 lower-case letters, digits, "_" or "-".'];
        yield 'an id ending in a new line' => [static fn (): Claim => new Claim("a1\n", ClaimKind::Request, 'gm', $member, 'Mine.', $at), 'is not a claim id'];
        yield 'an id too long' => [static fn (): Claim => new Claim(str_repeat('a', 65), ClaimKind::Request, 'gm', $member, 'Mine.', $at), 'is not a claim id'];
        yield 'an empty text' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, ' ', $at), 'The text of a claim is 1 to 2000 characters.'];
        yield 'a text too long' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, str_repeat('é', 2001), $at), 'The text of a claim is 1 to 2000 characters.'];
        yield 'a nomination without its nominator' => [static fn (): Claim => new Claim('a1', ClaimKind::Nomination, 'gm', $member, 'Theirs.', $at), 'A nomination names its nominator, and a request none.'];
        yield 'a request with a nominator' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, $peer), 'A nomination names its nominator, and a request none.'];
        yield 'an empty evidence' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, null, ''), 'The evidence of a request is a reference of 1 to 255 bytes; a nomination has none.'];
        yield 'an evidence too long' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, null, str_repeat('a', 256)), 'The evidence of a request'];
        yield 'a nomination with evidence' => [static fn (): Claim => new Claim('a1', ClaimKind::Nomination, 'gm', $member, 'Theirs.', $at, $peer, 'media:1'), 'The evidence of a request'];
        yield 'a pending claim with a reviewer' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, reviewer: $peer), 'A pending claim has no decision, and a decided one names its reviewer and moment.'];
        yield 'a pending claim with a moment' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, decidedAt: $at), 'A pending claim has no decision'];
        yield 'a pending claim with an answer' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, answer: 'Yes.'), 'A pending claim has no decision'];
        yield 'an approval without its moment' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, status: ClaimStatus::Approved, reviewer: $peer), 'A pending claim has no decision'];
        yield 'an approval without its reviewer' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, status: ClaimStatus::Approved, decidedAt: $at), 'A pending claim has no decision'];
        yield 'a refusal without a reason' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, status: ClaimStatus::Refused, reviewer: $peer, decidedAt: $at, answer: ' '), 'A refusal says why, in 1 to 2000 characters.'];
        yield 'a refusal without an answer' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, status: ClaimStatus::Refused, reviewer: $peer, decidedAt: $at), 'A refusal says why'];
        yield 'a refusal too long' => [static fn (): Claim => new Claim('a1', ClaimKind::Request, 'gm', $member, 'Mine.', $at, status: ClaimStatus::Refused, reviewer: $peer, decidedAt: $at, answer: str_repeat('é', 2001)), 'A refusal says why'];
    }

    /**
     * @param callable(): Claim $claim
     */
    #[DataProvider('invalidClaims')]
    public function testAClaimThatDoesNotHoldTogether(callable $claim, string $message): void
    {
        $this->expectException(InvalidBadge::class);
        $this->expectExceptionMessageIsOrContains($message);
        $claim();
    }

    public function testTheLimitsOfAClaim(): void
    {
        $at = new DateTimeImmutable('2026-11-07 10:00:00 UTC');
        $claim = new Claim(str_repeat('a', 64), ClaimKind::Request, 'gm', $this->member('1'), str_repeat('é', 2000), $at, null, str_repeat('a', 255));
        $refused = $claim->refuse($this->member('9'), $at, str_repeat('é', 2000));

        self::assertSame([64, 255, 2000], [\strlen($claim->id), \strlen((string) $claim->evidence), mb_strlen((string) $refused->answer)]);
        self::assertSame('x', new Claim('a_-9', ClaimKind::Request, 'gm', $this->member('1'), 'x', $at)->text);
        self::assertNull($claim->approve($this->member('9'), $at)->answer);
    }

    private function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }
}
