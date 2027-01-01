<?php

declare(strict_types=1);

namespace Tilttek\Badges;

use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Tilttek\Badges\Contract\ClaimStore;
use Tilttek\Badges\Exception\AwardConflict;
use Tilttek\Badges\Exception\ClaimRefused;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Exception\LimitReached;
use Tilttek\Badges\Exception\UnknownBadge;
use Tilttek\Badges\Exception\UnknownClaim;

/**
 * The review queue of the badges asked for: a member requests a requestable badge with a justification and, at need,
 * the reference of a file; a peer nominates another member for a nominable badge with a note. A person approves or
 * refuses each — never a count of votes, never the candidate nor the nominator —, and an approval awards the badge by
 * hand, withdrawn like any other.
 *
 * A member waits for one decision at a time on a badge. A nominator has at most so many nominations pending, a badge
 * at most so many; once a nomination of a member for a badge is refused, no one nominates them for it again.
 */
final readonly class Claims
{
    public const int DEFAULT_OPEN_PER_NOMINATOR = 3;

    public const int DEFAULT_OPEN_PER_BADGE = 20;

    public const int MAX_PAGE = 100;

    public function __construct(
        private Badges $badges,
        private ClaimStore $claims,
        private ClockInterface $clock,
        private int $openPerNominator = self::DEFAULT_OPEN_PER_NOMINATOR,
        private int $openPerBadge = self::DEFAULT_OPEN_PER_BADGE,
    ) {
        if ($openPerNominator < 1 || $openPerBadge < 1) {
            throw InvalidBadge::because(\sprintf('A nominator and a badge each allow at least one pending nomination; %d and %d are not caps.', $openPerNominator, $openPerBadge));
        }
    }

    /**
     * @throws UnknownBadge
     * @throws InvalidBadge when the badge is archived, or the justification or the evidence is not one
     * @throws LimitReached
     * @throws ClaimRefused
     */
    public function request(ResourceReference $member, string $code, string $justification, ?string $evidence = null): Claim
    {
        $badge = $this->claimable($member, $code);

        if (!$badge->requestable) {
            throw ClaimRefused::because(\sprintf('The badge "%s" is not requested: it is earned otherwise.', $code));
        }

        $claim = new Claim($this->id(), ClaimKind::Request, $code, $member, $justification, $this->clock->now(), null, $evidence);
        $this->claims->add($claim);

        return $claim;
    }

    /**
     * @throws UnknownBadge
     * @throws InvalidBadge when the badge is archived or the note is not one
     * @throws LimitReached
     * @throws ClaimRefused
     */
    public function nominate(ResourceReference $nominator, ResourceReference $candidate, string $code, string $note): Claim
    {
        $badge = $this->claimable($candidate, $code);

        if (!$badge->nominable) {
            throw ClaimRefused::because(\sprintf('The badge "%s" is not nominated: it is earned otherwise.', $code));
        }

        if ($nominator->equals($candidate)) {
            throw ClaimRefused::because('A member requests a badge for themselves; they do not nominate themselves.');
        }

        foreach ($this->claims->about($candidate, $code) as $claim) {
            if (ClaimKind::Nomination === $claim->kind && ClaimStatus::Refused === $claim->status) {
                throw ClaimRefused::because(\sprintf('A nomination of %s for "%s" was refused: they are not nominated for it again.', $candidate->toString(), $code));
            }
        }

        if ($this->claims->openBy($nominator) >= $this->openPerNominator) {
            throw ClaimRefused::because(\sprintf('%s has %d nominations pending, as many as allowed.', $nominator->toString(), $this->openPerNominator));
        }

        if ($this->claims->openFor($code) >= $this->openPerBadge) {
            throw ClaimRefused::because(\sprintf('The badge "%s" has %d nominations pending, as many as allowed.', $code, $this->openPerBadge));
        }

        $claim = new Claim($this->id(), ClaimKind::Nomination, $code, $candidate, $note, $this->clock->now(), $nominator);
        $this->claims->add($claim);

        return $claim;
    }

    /**
     * The claims waiting for a decision, oldest first, of one badge or of all, after the claim of this id;
     * from the oldest again when that claim was erased.
     *
     * @return list<Claim>
     */
    public function pending(?string $badge = null, int $limit = 50, ?string $after = null): array
    {
        if ($limit < 1 || $limit > self::MAX_PAGE) {
            throw InvalidBadge::because(\sprintf('A page holds 1 to %d claims; %d is not a size.', self::MAX_PAGE, $limit));
        }

        return $this->claims->pending($badge, $limit, $after);
    }

    /**
     * Approves the claim and awards its badge by hand to the candidate: both, or neither.
     *
     * @throws UnknownClaim
     * @throws ClaimRefused  when the reviewer is the candidate or the nominator
     * @throws InvalidBadge  when the claim is already decided, or its badge archived
     * @throws LimitReached  the claim then stays pending
     * @throws AwardConflict the claim then stays pending
     */
    public function approve(string $id, ResourceReference $reviewer, ?string $answer = null): Award
    {
        $claim = $this->decidable($id, $reviewer);
        $this->badges->awardable($claim->candidate, $claim->badge);

        return $this->claims->decideWith(
            $claim->approve($reviewer, $this->clock->now(), $answer),
            fn (): Award => $this->badges->award($claim->candidate, $claim->badge, 'claim:'.$claim->id),
        ) ?? throw $this->decidedFirst($id);
    }

    /**
     * @throws UnknownClaim
     * @throws ClaimRefused when the reviewer is the candidate or the nominator
     * @throws InvalidBadge when the claim is already decided or the answer is empty
     */
    public function refuse(string $id, ResourceReference $reviewer, string $answer): Claim
    {
        $refused = $this->decidable($id, $reviewer)->refuse($reviewer, $this->clock->now(), $answer);

        return $this->claims->decide($refused) ? $refused : throw $this->decidedFirst($id);
    }

    /**
     * Forgets the claims the member made or received, with the member's erasure; returns how many.
     */
    public function erase(ResourceReference $member): int
    {
        return $this->claims->eraseMember($member);
    }

    /**
     * @throws UnknownClaim
     * @throws ClaimRefused
     */
    private function decidable(string $id, ResourceReference $reviewer): Claim
    {
        $claim = $this->claims->get($id) ?? throw UnknownClaim::withId($id);

        if ($reviewer->equals($claim->candidate) || true === $claim->nominator?->equals($reviewer)) {
            throw ClaimRefused::because('A member does not decide on a claim they made or that is about them: another person does.');
        }

        return $claim;
    }

    private function decidedFirst(string $id): InvalidBadge
    {
        return InvalidBadge::because(\sprintf('The claim "%s" was decided by someone else first.', $id));
    }

    /**
     * A badge the candidate may receive — a draft only on the team —, does not hold unless it is repeatable, and waits no decision on.
     */
    private function claimable(ResourceReference $candidate, string $code): Badge
    {
        $badge = $this->badges->awardable($candidate, $code);

        if (!$badge->repeatable && $this->badges->has($candidate, $code)) {
            throw ClaimRefused::because(\sprintf('%s already holds the badge "%s".', $candidate->toString(), $code));
        }

        if (array_any($this->claims->about($candidate, $code), static fn (Claim $claim): bool => $claim->isPending())) {
            throw ClaimRefused::because(\sprintf('A claim for %s to receive "%s" waits for a decision.', $candidate->toString(), $code));
        }

        return $badge;
    }

    private function id(): string
    {
        return \sprintf('%016x', random_int(0, \PHP_INT_MAX));
    }
}
