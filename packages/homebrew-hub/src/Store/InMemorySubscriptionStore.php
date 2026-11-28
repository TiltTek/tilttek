<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Store;

use Override;
use Tilttek\HomebrewHub\Contract\SubscriptionStore;
use Tilttek\HomebrewHub\Exception\HomebrewConflict;
use Tilttek\HomebrewHub\Subscription;

/**
 * The subscriptions in memory, for tests: they last as long as the object.
 */
final class InMemorySubscriptionStore implements SubscriptionStore
{
    /** @var array<string, array<string, Subscription>> by table, then by homebrew */
    private array $subscriptions = [];

    #[Override]
    public function subscription(string $table, string $homebrew): ?Subscription
    {
        return $this->subscriptions[$table][$homebrew] ?? null;
    }

    #[Override]
    public function subscriptions(string $table): array
    {
        $subscriptions = $this->subscriptions[$table] ?? [];
        ksort($subscriptions, \SORT_STRING);

        return array_values($subscriptions);
    }

    #[Override]
    public function save(Subscription $subscription): Subscription
    {
        if ($subscription->version !== ($this->subscriptions[$subscription->table][$subscription->homebrew]->version ?? 0)) {
            throw HomebrewConflict::subscription($subscription->table, $subscription->homebrew);
        }

        return $this->subscriptions[$subscription->table][$subscription->homebrew] = $subscription->withVersion($subscription->version + 1);
    }

    #[Override]
    public function remove(Subscription $subscription): void
    {
        $kept = $this->subscriptions[$subscription->table][$subscription->homebrew] ?? null;
        if (!$kept instanceof Subscription || $kept->version !== $subscription->version) {
            throw HomebrewConflict::subscription($subscription->table, $subscription->homebrew);
        }

        unset($this->subscriptions[$subscription->table][$subscription->homebrew]);
    }
}
