<?php

declare(strict_types=1);

namespace Tilttek\Badges\Contract;

use Phil\Resource\ResourceReference;
use Tilttek\Badges\Award;
use Tilttek\Badges\Claim;

/**
 * Where the requests and the nominations wait for a person to decide: one queue for both.
 */
interface ClaimStore
{
    public function add(Claim $claim): void;

    public function get(string $id): ?Claim;

    /**
     * Keeps the decision on a claim still pending; false when another decision came first.
     */
    public function decide(Claim $claim): bool;

    /**
     * Keeps the decision on a claim still pending together with the award it brings: both, or neither. When the
     * callable throws, the claim stays pending and the exception goes on. Null, without calling it, when another
     * decision came first.
     *
     * @param callable(): Award $award
     */
    public function decideWith(Claim $claim, callable $award): ?Award;

    /**
     * The pending claims, oldest first, of one badge or of all, after the claim of this id; from the oldest again
     * when that claim no longer exists.
     *
     * @return list<Claim>
     */
    public function pending(?string $badge, int $limit, ?string $after = null): array;

    /**
     * Every claim for the member to receive the badge, pending or decided.
     *
     * @return list<Claim>
     */
    public function about(ResourceReference $candidate, string $badge): array;

    /**
     * How many nominations the member made that are still pending.
     */
    public function openBy(ResourceReference $nominator): int;

    /**
     * How many nominations for the badge are still pending.
     */
    public function openFor(string $badge): int;

    /**
     * Every claim where the member is the candidate, the nominator or the reviewer, in the order they came.
     *
     * @return list<Claim>
     */
    public function ofMember(ResourceReference $member): array;

    /**
     * Forgets the claims the member made or received, and returns how many; the claims they reviewed stay, with
     * `Erasure::ERASED` as the reviewer.
     */
    public function eraseMember(ResourceReference $member): int;
}
