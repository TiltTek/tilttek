<?php

declare(strict_types=1);

namespace Tilttek\Collections\Store;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\Collections\CollectionKey;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Source;

/**
 * Where the copies are kept, one per key, written once even when two processes write under the same key at the same
 * moment. The key a copy was given under, and the member it was given to, are kept apart from the copy: they are that
 * member's, never those of the member who holds it after a trade.
 */
interface CopyStore
{
    /**
     * Adds a copy and records that the key gave it to its owner; returns false, writing nothing, when the key gave a
     * copy already.
     */
    public function add(Copy $copy, CollectionKey $key): bool;

    /**
     * The copy a key gave, whoever holds it now.
     */
    public function given(CollectionKey $key): ?Copy;

    /**
     * The keys that gave the member a copy, by key, each with the identifier of its copy, which the member may no
     * longer hold.
     *
     * @return list<array{key: string, copy: string}>
     */
    public function claimsOf(ResourceReference $member): array;

    public function find(string $id): ?Copy;

    /**
     * A member's copies, by the moment they came and then by identifier.
     *
     * @return list<Copy>
     */
    public function ofMember(ResourceReference $member): array;

    /**
     * Gives the copy to another member, marked as having changed hands, if it still belongs to `$from`; returns
     * whether it did.
     */
    public function reassign(string $id, ResourceReference $from, ResourceReference $to): bool;

    /**
     * Removes the copy a key gave, and the key, if it still belongs to the member and never changed hands; returns
     * whether it did.
     */
    public function takeBack(CollectionKey $key, ResourceReference $member): bool;

    /**
     * Removes a copy, and its key, if it still belongs to the member, whether it changed hands or not — the member gave it up to
     * redo a set —; returns whether it did.
     */
    public function consume(string $id, ResourceReference $member): bool;

    /**
     * Removes the copies of a source, and their keys, that came from `$since` on — all of them when null — and never changed hands;
     * returns how many.
     */
    public function forget(Source $source, ?DateTimeImmutable $since): int;

    /**
     * Removes a member's copies with their keys, and the keys that gave the member a copy now held by another; returns
     * how many copies.
     */
    public function eraseOwner(ResourceReference $member): int;
}
