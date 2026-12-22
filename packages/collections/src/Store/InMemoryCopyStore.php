<?php

declare(strict_types=1);

namespace Tilttek\Collections\Store;

use DateTimeImmutable;
use Override;
use Phil\Resource\ResourceReference;
use Tilttek\Collections\CollectionKey;
use Tilttek\Collections\Copy;
use Tilttek\Collections\Source;

/**
 * The copies in memory, for tests and for trying the collections out.
 */
final class InMemoryCopyStore implements CopyStore
{
    /**
     * @var array<string, Copy>
     */
    private array $copies = [];

    /**
     * @var array<string, array{key: string, copy: string, member: ResourceReference}>
     */
    private array $claims = [];

    #[Override]
    public function add(Copy $copy, CollectionKey $key): bool
    {
        // The prefix keeps a key made of digits a string.
        if (isset($this->claims['k'.$key->value])) {
            return false;
        }

        $this->claims['k'.$key->value] = ['key' => $key->value, 'copy' => $copy->id, 'member' => $copy->owner];
        $this->copies[$copy->id] = $copy;

        return true;
    }

    #[Override]
    public function given(CollectionKey $key): ?Copy
    {
        $claim = $this->claims['k'.$key->value] ?? null;

        return null === $claim ? null : $this->find($claim['copy']);
    }

    #[Override]
    public function claimsOf(ResourceReference $member): array
    {
        $claims = array_filter($this->claims, static fn (array $claim): bool => $claim['member']->equals($member));
        ksort($claims, \SORT_STRING);

        return array_values(array_map(static fn (array $claim): array => ['key' => $claim['key'], 'copy' => $claim['copy']], $claims));
    }

    #[Override]
    public function find(string $id): ?Copy
    {
        return $this->copies[$id] ?? null;
    }

    #[Override]
    public function ofMember(ResourceReference $member): array
    {
        $copies = array_filter($this->copies, static fn (Copy $copy): bool => $copy->owner->equals($member));
        usort($copies, static fn (Copy $a, Copy $b): int => [$a->acquiredAt->getTimestamp(), $a->id] <=> [$b->acquiredAt->getTimestamp(), $b->id]);

        return $copies;
    }

    #[Override]
    public function reassign(string $id, ResourceReference $from, ResourceReference $to): bool
    {
        $copy = $this->find($id);

        if (!$copy instanceof Copy || !$copy->owner->equals($from)) {
            return false;
        }

        $this->copies[$id] = $copy->movedTo($to);

        return true;
    }

    #[Override]
    public function takeBack(CollectionKey $key, ResourceReference $member): bool
    {
        $copy = $this->given($key);

        if (!$copy instanceof Copy || $copy->moved || !$copy->owner->equals($member)) {
            return false;
        }

        $this->remove([$copy->id => $copy]);

        return true;
    }

    #[Override]
    public function consume(string $id, ResourceReference $member): bool
    {
        $copy = $this->find($id);

        if (!$copy instanceof Copy || !$copy->owner->equals($member)) {
            return false;
        }

        $this->remove([$id => $copy]);

        return true;
    }

    #[Override]
    public function forget(Source $source, ?DateTimeImmutable $since): int
    {
        $forgotten = array_filter(
            $this->copies,
            static fn (Copy $copy): bool => $source === $copy->source && !$copy->moved && (!$since instanceof DateTimeImmutable || $copy->acquiredAt->getTimestamp() >= $since->getTimestamp()),
        );
        $this->remove($forgotten);

        return \count($forgotten);
    }

    #[Override]
    public function eraseOwner(ResourceReference $member): int
    {
        $erased = array_filter($this->copies, static fn (Copy $copy): bool => $copy->owner->equals($member));
        $this->remove($erased);
        $this->claims = array_filter($this->claims, static fn (array $claim): bool => !$claim['member']->equals($member));

        return \count($erased);
    }

    /**
     * Empties the store: a long-running process, such as a worker that serves one request after another, calls it
     * between two of them, so that each starts as a new process would.
     */
    public function reset(): void
    {
        $this->copies = [];
        $this->claims = [];
    }

    /**
     * @param array<string, Copy> $copies
     */
    private function remove(array $copies): void
    {
        $this->copies = array_diff_key($this->copies, $copies);
        $this->claims = array_filter($this->claims, static fn (array $claim): bool => !isset($copies[$claim['copy']]));
    }
}
