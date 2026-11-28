<?php

declare(strict_types=1);

namespace Tilttek\HomebrewHub\Contract;

use Tilttek\HomebrewHub\Exception\HomebrewConflict;
use Tilttek\HomebrewHub\Subscription;

/**
 * Keeps which homebrews each table follows, each subscription at a version.
 */
interface SubscriptionStore
{
    /**
     * The subscription of the table to the homebrew, or null when the table does not follow it.
     */
    public function subscription(string $table, string $homebrew): ?Subscription;

    /**
     * The subscriptions of the table, by identifier of the homebrew.
     *
     * @return list<Subscription>
     */
    public function subscriptions(string $table): array;

    /**
     * Keeps the subscription at the next version, and returns it. A subscription at version 0 is new; any other is
     * kept only when the store holds it at that version.
     *
     * @throws HomebrewConflict when the subscription is new and the store has one of the table to the homebrew, or the
     *                          store holds it at another version; nothing is kept
     */
    public function save(Subscription $subscription): Subscription;

    /**
     * Forgets the subscription, when the store holds it at its version.
     *
     * @throws HomebrewConflict when the store holds it at another version, or not at all; nothing is forgotten
     */
    public function remove(Subscription $subscription): void;
}
