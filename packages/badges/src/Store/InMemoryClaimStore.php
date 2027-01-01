<?php

declare(strict_types=1);

namespace Tilttek\Badges\Store;

use Override;
use Phil\Resource\ResourceReference;
use Throwable;
use Tilttek\Badges\Award;
use Tilttek\Badges\Claim;
use Tilttek\Badges\ClaimKind;
use Tilttek\Badges\Contract\ClaimStore;

/**
 * The claims in memory, in the order they came, forgotten with the process: for tests, scripts and examples.
 */
final class InMemoryClaimStore implements ClaimStore
{
    /**
     * @var array<string, Claim>
     */
    private array $claims = [];

    #[Override]
    public function add(Claim $claim): void
    {
        $this->claims[$claim->id] = $claim;
    }

    #[Override]
    public function get(string $id): ?Claim
    {
        return $this->claims[$id] ?? null;
    }

    #[Override]
    public function decide(Claim $claim): bool
    {
        if (true !== ($this->claims[$claim->id] ?? null)?->isPending()) {
            return false;
        }

        $this->claims[$claim->id] = $claim;

        return true;
    }

    #[Override]
    public function decideWith(Claim $claim, callable $award): ?Award
    {
        $pending = $this->claims[$claim->id] ?? null;

        if (!$pending instanceof Claim || !$this->decide($claim)) {
            return null;
        }

        try {
            return $award();
        } catch (Throwable $throwable) {
            $this->claims[$claim->id] = $pending;

            throw $throwable;
        }
    }

    #[Override]
    public function pending(?string $badge, int $limit, ?string $after = null): array
    {
        $pending = [];
        $started = null === $after || !isset($this->claims[$after]);

        foreach ($this->claims as $id => $claim) {
            if (!$started) {
                $started = $id === $after;

                continue;
            }

            if ($claim->isPending() && (null === $badge || $badge === $claim->badge)) {
                $pending[] = $claim;
            }
        }

        return \array_slice($pending, 0, $limit);
    }

    #[Override]
    public function about(ResourceReference $candidate, string $badge): array
    {
        return array_values(array_filter($this->claims, static fn (Claim $claim): bool => $badge === $claim->badge && $candidate->equals($claim->candidate)));
    }

    #[Override]
    public function openBy(ResourceReference $nominator): int
    {
        return \count(array_filter($this->claims, static fn (Claim $claim): bool => $claim->isPending() && true === $claim->nominator?->equals($nominator)));
    }

    #[Override]
    public function openFor(string $badge): int
    {
        return \count(array_filter($this->claims, static fn (Claim $claim): bool => $claim->isPending() && ClaimKind::Nomination === $claim->kind && $badge === $claim->badge));
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        return array_values(array_filter(
            $this->claims,
            static fn (Claim $claim): bool => $member->equals($claim->candidate) || true === $claim->nominator?->equals($member) || true === $claim->reviewer?->equals($member),
        ));
    }

    #[Override]
    public function eraseMember(ResourceReference $member): int
    {
        $kept = array_filter($this->claims, static fn (Claim $claim): bool => !$member->equals($claim->candidate) && true !== $claim->nominator?->equals($member));
        $erased = \count($this->claims) - \count($kept);
        $this->claims = array_map(static fn (Claim $claim): Claim => true === $claim->reviewer?->equals($member) ? $claim->withReviewerErased() : $claim, $kept);

        return $erased;
    }

    /**
     * Empties the store between two requests of a long-running process.
     */
    public function reset(): void
    {
        $this->claims = [];
    }
}
