<?php

declare(strict_types=1);

namespace Tilttek\Badges\Tests\Unit\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tilttek\Badges\Award;
use Tilttek\Badges\Claim;
use Tilttek\Badges\ClaimKind;
use Tilttek\Badges\Contract\ClaimStore;

/**
 * The contract of a claim store, for each store to run.
 */
abstract class ClaimStoreTestCase extends TestCase
{
    public function testAClaimIsKeptAndDecidedOnce(): void
    {
        $store = $this->store();
        $claim = $this->request('a1', '1', 'gm');
        $store->add($claim);

        self::assertEquals($claim, $store->get('a1'));
        self::assertNull($store->get('zz'));

        $approved = $claim->approve($this->member('9'), new DateTimeImmutable('2026-11-08 10:00:00 UTC'));
        self::assertTrue($store->decide($approved));
        self::assertEquals($approved, $store->get('a1'));
        self::assertFalse($store->decide($claim->refuse($this->member('9'), new DateTimeImmutable('2026-11-08 10:00:00 UTC'), 'No.')));
        self::assertFalse($store->decide($this->request('zz', '1', 'gm')->approve($this->member('9'), new DateTimeImmutable('2026-11-08 10:00:00 UTC'))));
        self::assertEquals($approved, $store->get('a1'));
    }

    public function testADecisionIsKeptWithItsAwardOrNotAtAll(): void
    {
        $store = $this->store();
        $claim = $this->request('a1', '1', 'gm');
        $store->add($claim);
        $at = new DateTimeImmutable('2026-11-08 10:00:00 UTC');
        $approved = $claim->approve($this->member('9'), $at);
        $failure = new RuntimeException('The last place went.');

        try {
            $store->decideWith($approved, static fn (): Award => throw $failure);
            self::fail('The award did not fail.');
        } catch (RuntimeException $runtimeException) {
            self::assertSame($failure, $runtimeException);
        }

        self::assertEquals($claim, $store->get('a1'));
        self::assertSame(['a1'], $this->ids($store->pending(null, 10)));

        $award = new Award('gm', $this->member('1'), 1, $at, 'claim:a1', true);
        self::assertSame($award, $store->decideWith($approved, static fn (): Award => $award));
        self::assertEquals($approved, $store->get('a1'));

        $never = static fn (): Award => throw new RuntimeException('Called for a claim already decided.');
        self::assertNull($store->decideWith($approved, $never));
        self::assertNull($store->decideWith($this->request('zz', '1', 'gm')->approve($this->member('9'), $at), $never));
        self::assertNull($store->get('zz'));
    }

    public function testThePendingClaimsComeOldestFirstByPage(): void
    {
        $store = $this->store();

        foreach ([['a1', '1', 'gm'], ['a2', '2', 'costume'], ['a3', '3', 'gm'], ['a4', '4', 'gm']] as [$id, $member, $badge]) {
            $store->add($this->request($id, $member, $badge));
        }

        $store->decide($this->request('a3', '3', 'gm')->approve($this->member('9'), new DateTimeImmutable('2026-11-08 10:00:00 UTC')));

        self::assertSame(['a1', 'a2', 'a4'], $this->ids($store->pending(null, 10)));
        self::assertSame(['a1', 'a2'], $this->ids($store->pending(null, 2)));
        self::assertSame(['a4'], $this->ids($store->pending(null, 2, 'a2')));
        self::assertSame(['a1', 'a4'], $this->ids($store->pending('gm', 10)));
        self::assertSame(['a4'], $this->ids($store->pending('gm', 10, 'a1')));
    }

    public function testTheClaimsAboutAMemberAndTheOpenNominations(): void
    {
        $store = $this->store();
        $store->add($this->request('a1', '1', 'gm'));
        $store->add($this->nomination('n1', '2', '1', 'gm'));
        $store->add($this->nomination('n2', '2', '3', 'gm'));
        $store->add($this->nomination('n3', '2', '3', 'host'));
        $store->decide($this->nomination('n3', '2', '3', 'host')->refuse($this->member('9'), new DateTimeImmutable('2026-11-08 10:00:00 UTC'), 'No.'));

        self::assertSame(['a1', 'n1'], $this->ids($store->about($this->member('1'), 'gm')));
        self::assertSame([], $this->ids($store->about($this->member('1'), 'host')));
        self::assertSame(2, $store->openBy($this->member('2')));
        self::assertSame(0, $store->openBy($this->member('1')));
        self::assertSame(2, $store->openFor('gm'));
        self::assertSame(0, $store->openFor('host'));
    }

    public function testAMembersClaimsAreErased(): void
    {
        $store = $this->store();
        $store->add($this->request('a1', '1', 'gm'));
        $store->add($this->nomination('n1', '1', '2', 'gm'));
        $store->add($this->request('a2', '3', 'gm'));

        self::assertSame(2, $store->eraseMember($this->member('1')));
        self::assertNull($store->get('a1'));
        self::assertNull($store->get('n1'));
        self::assertNotNull($store->get('a2'));
        self::assertSame(0, $store->eraseMember($this->member('1')));
    }

    public function testAnErasedReviewerLeavesTheDecisionWithoutTheirName(): void
    {
        $store = $this->store();
        $decidedAt = new DateTimeImmutable('2026-11-08 10:00:00 UTC');
        $store->add($this->request('a1', '9', 'host'));
        $store->decide($this->request('a1', '9', 'host')->approve($this->member('8'), $decidedAt));
        $store->add($this->request('a2', '3', 'gm'));
        $store->decide($this->request('a2', '3', 'gm')->refuse($this->member('9'), $decidedAt, 'Not yet.'));
        $store->add($this->request('a3', '4', 'gm'));
        $store->decide($this->request('a3', '4', 'gm')->approve($this->member('8'), $decidedAt));
        $store->add($this->request('a4', '5', 'gm'));

        self::assertSame(1, $store->eraseMember($this->member('9')));
        self::assertNull($store->get('a1'));
        $expected = $this->request('a2', '3', 'gm')->refuse(ResourceReference::fromString('erased:member'), $decidedAt, 'Not yet.');
        self::assertEquals($expected, $store->get('a2'));
        self::assertEquals($this->member('8'), $store->get('a3')?->reviewer);
        self::assertTrue($store->get('a4')?->isPending());

        self::assertSame(0, $store->eraseMember($this->member('9')));
        self::assertEquals($expected, $store->get('a2'));
    }

    public function testTheQueueStartsAgainWhenTheClaimToFollowIsGone(): void
    {
        $store = $this->store();

        foreach (['1', '2', '3'] as $member) {
            $store->add($this->request('a'.$member, $member, 'gm'));
        }

        $store->eraseMember($this->member('2'));

        self::assertSame(['a1'], $this->ids($store->pending(null, 1, 'a2')));
        self::assertSame(['a1', 'a3'], $this->ids($store->pending('gm', 10, 'never')));

        $store->decide($this->request('a1', '1', 'gm')->approve($this->member('9'), new DateTimeImmutable('2026-11-08 10:00:00 UTC')));
        self::assertSame(['a3'], $this->ids($store->pending(null, 10, 'a1')));
    }

    public function testTheClaimsOfAMemberAreTheirsInEveryRole(): void
    {
        $store = $this->store();
        $store->add($this->request('a1', '1', 'gm'));
        $store->add($this->nomination('n1', '1', '2', 'gm'));
        $store->add($this->request('a2', '3', 'gm'));
        $store->add($this->nomination('n2', '2', '1', 'host'));
        $store->decide($this->request('a2', '3', 'gm')->approve($this->member('1'), new DateTimeImmutable('2026-11-08 10:00:00 UTC')));
        $store->add($this->request('a3', '4', 'gm'));

        self::assertSame(['a1', 'n1', 'a2', 'n2'], $this->ids($store->ofMember($this->member('1'))));
        self::assertSame(['a3'], $this->ids($store->ofMember($this->member('4'))));
        self::assertSame([0], array_keys($store->ofMember($this->member('4'))));
        self::assertSame([], $store->ofMember($this->member('5')));
    }

    abstract protected function store(): ClaimStore;

    private function request(string $id, string $member, string $badge): Claim
    {
        return new Claim($id, ClaimKind::Request, $badge, $this->member($member), 'I ran my first game.', new DateTimeImmutable('2026-11-07 10:00:00 UTC'));
    }

    private function nomination(string $id, string $nominator, string $candidate, string $badge): Claim
    {
        return new Claim($id, ClaimKind::Nomination, $badge, $this->member($candidate), 'A great host.', new DateTimeImmutable('2026-11-07 10:00:00 UTC'), $this->member($nominator));
    }

    private function member(string $id): ResourceReference
    {
        return ResourceReference::of('member', $id);
    }

    /**
     * @param list<Claim> $claims
     *
     * @return list<string>
     */
    private function ids(array $claims): array
    {
        return array_map(static fn (Claim $claim): string => $claim->id, $claims);
    }
}
