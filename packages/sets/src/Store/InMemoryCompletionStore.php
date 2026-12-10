<?php

declare(strict_types=1);

namespace Tilttek\Sets\Store;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Sets\Completion;
use Tilttek\Sets\Contract\CompletionStore;
use Tilttek\Sets\Contract\DeliveryClaims;
use Tilttek\Sets\Contract\PendingDeliveries;

/**
 * The completions in memory, for tests and for an application that keeps them for one process, with the holders whose
 * completions wait to be delivered and the claims of their deliveries.
 */
final class InMemoryCompletionStore implements CompletionStore, PendingDeliveries, DeliveryClaims
{
    /** @var array<string, Completion> */
    private array $completions = [];

    /** @var array<string, Completion> the completions not yet delivered, in the order they were added */
    private array $undelivered = [];

    /** @var array<string, array{int, DateTimeImmutable}> by holder, the failures in a row and the next attempt */
    private array $failures = [];

    /** @var array<string, DateTimeImmutable> by completion, the end of its claim */
    private array $claims = [];

    #[Override]
    public function add(Completion $completion): bool
    {
        if (isset($this->completions[$completion->key()])) {
            return false;
        }

        $this->completions[$completion->key()] = $completion;
        $this->undelivered[$completion->key()] = $completion;

        return true;
    }

    #[Override]
    public function undelivered(ResourceReference $holder): array
    {
        return array_values(array_filter(
            $this->undelivered,
            static fn (Completion $completion): bool => $completion->holder->equals($holder),
        ));
    }

    #[Override]
    public function holdersWithUndelivered(int $limit, DateTimeImmutable $now): array
    {
        if ($limit < 1) {
            return [];
        }

        $holders = [];

        foreach ($this->undelivered as $completion) {
            $key = $completion->holder->toString();

            if (isset($this->failures[$key]) && $this->failures[$key][1] > $now) {
                continue;
            }

            $holders[$key] ??= $completion->holder;

            if (\count($holders) >= $limit) {
                break;
            }
        }

        return array_values($holders);
    }

    #[Override]
    public function failedDeliveries(ResourceReference $holder): int
    {
        return $this->failures[$holder->toString()][0] ?? 0;
    }

    #[Override]
    public function postpone(ResourceReference $holder, int $failures, DateTimeImmutable $until): void
    {
        $this->failures[$holder->toString()] = [$failures, $until];
    }

    #[Override]
    public function forgetFailures(ResourceReference $holder): void
    {
        unset($this->failures[$holder->toString()]);
    }

    #[Override]
    public function markDelivered(Completion $completion): void
    {
        unset($this->undelivered[$completion->key()], $this->claims[$completion->key()]);
    }

    #[Override]
    public function claimDelivery(Completion $completion, DateTimeImmutable $now, DateTimeImmutable $until): bool
    {
        $key = $completion->key();

        if (!isset($this->undelivered[$key]) || (isset($this->claims[$key]) && $this->claims[$key] > $now)) {
            return false;
        }

        $this->claims[$key] = $until;

        return true;
    }

    #[Override]
    public function releaseDelivery(Completion $completion): void
    {
        unset($this->claims[$completion->key()]);
    }

    #[Override]
    public function of(ResourceReference $holder, string $set): array
    {
        return array_values(array_filter(
            $this->completions,
            static fn (Completion $completion): bool => $completion->set === $set && $completion->holder->equals($holder),
        ));
    }

    #[Override]
    public function ofHolder(ResourceReference $holder): array
    {
        return array_values(array_filter(
            $this->completions,
            static fn (Completion $completion): bool => $completion->holder->equals($holder),
        ));
    }

    #[Override]
    public function eraseHolder(ResourceReference $holder): int
    {
        $before = \count($this->completions);
        $this->completions = array_filter(
            $this->completions,
            static fn (Completion $completion): bool => !$completion->holder->equals($holder),
        );
        $this->undelivered = array_intersect_key($this->undelivered, $this->completions);
        $this->claims = array_intersect_key($this->claims, $this->completions);
        unset($this->failures[$holder->toString()]);

        return $before - \count($this->completions);
    }
}
