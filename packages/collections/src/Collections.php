<?php

declare(strict_types=1);

namespace Tilttek\Collections;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Tilttek\Collections\Exception\CollectionRefused;
use Tilttek\Collections\Exception\InvalidCollection;
use Tilttek\Collections\Exception\NotFound;
use Tilttek\Collections\Store\CompletionStore;
use Tilttek\Collections\Store\CopyStore;

/**
 * The members' collections: copies given under a key — one item, a set whole, the base sets on arrival —, the album
 * of a member with their doubles and the progress of each set, the owner of a copy and whether it may change hands,
 * the moves of a trade, a copy taken back, and the copies a member gives up to redo a set. A set completed for the
 * first time is told with its rewards, and its foil set — a foil copy of every item — with its foil rewards.
 */
final readonly class Collections
{
    public function __construct(
        public CatalogProvider $catalog,
        public CopyStore $copies,
        public CompletionStore $completions,
        private ClockInterface $clock,
        private ?CollectionObserver $observer = null,
    ) {
    }

    /**
     * Gives a member a copy of an item under a key; the same key given again returns the copy it gave. A copy given
     * with `$tradable` false stays bound to its member — an item earned by a quest, for instance —; an item the
     * catalog marks as not tradable is bound whatever is asked. A foil copy counts as the item, and towards the foil set.
     * `$id` is one `Copy::newId()` drew, for a caller that wrote it down before giving the copy.
     *
     * @throws NotFound          when the catalog has no such item
     * @throws CollectionRefused when the key gave a copy of another item, or to another member
     */
    public function grant(ResourceReference $member, string $item, Source $source, string|CollectionKey $key, ?DateTimeImmutable $at = null, bool $tradable = true, bool $foil = false, ?string $id = null): Copy
    {
        $definition = $this->catalog->catalog()->item($item);
        $key = \is_string($key) ? CollectionKey::fromString($key) : $key;
        $copy = new Copy($id ?? Copy::newId(), $item, $member, $source, $at ?? $this->clock->now(), $definition->tradable && $tradable, foil: $foil);

        if (!$this->copies->add($copy, $key)) {
            $given = $this->copies->given($key);

            if ($given?->item !== $item || (!$given->moved && !$given->owner->equals($member))) {
                throw CollectionRefused::because(\sprintf('The key "%s" already gave another copy.', $key->value));
            }

            return $given;
        }

        $this->observer?->granted($copy);
        $this->complete($member, [$item], $copy->acquiredAt);

        return $copy;
    }

    /**
     * Gives a member every item of a set — an earned set once the exchange is confirmed, a paid set once the purchase
     * or the gift is —, each under the key followed by `#` and the item's code.
     *
     * The set is read as it is now: given again under the same key after it grew, it gives the new items too. A sale
     * keeps `composition()` with its order and gives it by `grantComposition()`.
     *
     * @return list<Copy>
     */
    public function grantSet(ResourceReference $member, string $set, Source $source, string|CollectionKey $key, ?DateTimeImmutable $at = null): array
    {
        $key = \is_string($key) ? CollectionKey::fromString($key) : $key;
        $at ??= $this->clock->now();

        return array_map(
            fn (Item $item): Copy => $this->grant($member, $item->code, $source, $key->derive($item->code), $at),
            $this->catalog->catalog()->itemsOf($set),
        );
    }

    /**
     * What a set holds now, for a sale to keep.
     *
     * @throws NotFound          when the catalog has no such set
     * @throws InvalidCollection when the set holds no item
     */
    public function composition(string $set): SetComposition
    {
        return new SetComposition($set, array_map(static fn (Item $item): string => $item->code, $this->catalog->catalog()->itemsOf($set)));
    }

    /**
     * Gives a member the items a set held when it was sold, whatever it holds since, under the same keys as
     * `grantSet()`. Every item is looked up before any is given.
     *
     * @return list<Copy>
     *
     * @throws NotFound          when the catalog no longer has one of the items; none is given
     * @throws CollectionRefused when a key gave a copy of another item, or to another member
     */
    public function grantComposition(ResourceReference $member, SetComposition $sold, Source $source, string|CollectionKey $key, ?DateTimeImmutable $at = null): array
    {
        $key = \is_string($key) ? CollectionKey::fromString($key) : $key;
        $at ??= $this->clock->now();
        $items = array_map($this->catalog->catalog()->item(...), $sold->items);

        return array_map(fn (Item $item): Copy => $this->grant($member, $item->code, $source, $key->derive($item->code), $at), $items);
    }

    /**
     * Gives a member arriving on the site every base set, each under the key followed by `#` and the set's code.
     *
     * @return list<Copy>
     */
    public function welcome(ResourceReference $member, string $key, ?DateTimeImmutable $at = null): array
    {
        $key = CollectionKey::fromString($key);
        $copies = [];

        foreach ($this->catalog->catalog()->sets() as $set) {
            if (SetKind::Base === $set->kind) {
                $copies = [...$copies, ...$this->grantSet($member, $set->code, Source::Welcome, $key->derive($set->code), $at)];
            }
        }

        return $copies;
    }

    /**
     * A copy by its identifier.
     *
     * @throws NotFound when no copy has it
     */
    public function copy(string $id): Copy
    {
        return $this->copies->find($id) ?? throw NotFound::of('copy', $id);
    }

    /**
     * @return list<Copy>
     */
    public function copiesOf(ResourceReference $member): array
    {
        return $this->copies->ofMember($member);
    }

    public function ownerOf(string $copy): ?ResourceReference
    {
        return $this->copies->find($copy)?->owner;
    }

    public function isTradable(string $copy): bool
    {
        return true === $this->copies->find($copy)?->tradable;
    }

    /**
     * Moves the copies, each from the member who gives it to another, all of them or none: every copy is checked
     * before any moves. Run it in a transaction of the store when two processes may move the same copies.
     *
     * @param list<CopyMove> $moves
     *
     * @throws CollectionRefused when a copy does not belong to the member who gives it
     */
    public function move(array $moves): void
    {
        foreach ($moves as $move) {
            if (true !== $this->ownerOf($move->copy)?->equals($move->from)) {
                throw CollectionRefused::because(\sprintf('The copy "%s" does not belong to "%s".', $move->copy, $move->from->toString()));
            }
        }

        $at = $this->clock->now();

        foreach ($moves as $move) {
            if (!$this->copies->reassign($move->copy, $move->from, $move->to)) {
                throw CollectionRefused::because(\sprintf('The copy "%s" changed hands meanwhile.', $move->copy));
            }

            $this->complete($move->to, [$this->copy($move->copy)->item], $at);
        }
    }

    /**
     * Takes back the copy a key gave — a purchase refunded, an activity cancelled — if it is still with its member
     * and never changed hands; returns whether it did.
     */
    public function takeBack(ResourceReference $member, string|CollectionKey $key): bool
    {
        return $this->copies->takeBack(\is_string($key) ? CollectionKey::fromString($key) : $key, $member);
    }

    /**
     * Removes the copies a member gives up — to redo a set at its next level —, all of them or none: every copy is
     * checked before any is removed. Run it in a transaction of the store when two processes may move the same copies.
     *
     * @param list<string> $copies
     *
     * @throws CollectionRefused when a copy does not belong to the member
     */
    public function consume(ResourceReference $member, array $copies): void
    {
        foreach ($copies as $copy) {
            if (true !== $this->ownerOf($copy)?->equals($member)) {
                throw CollectionRefused::because(\sprintf('The copy "%s" does not belong to "%s".', $copy, $member->toString()));
            }
        }

        foreach ($copies as $copy) {
            if (!$this->copies->consume($copy, $member)) {
                throw CollectionRefused::because(\sprintf('The copy "%s" changed hands meanwhile.', $copy));
            }
        }
    }

    /**
     * A member's album: every item with the copies they own, foil ones among them, and every set with its progress.
     */
    public function album(ResourceReference $member): Album
    {
        $catalog = $this->catalog->catalog();
        $copies = $this->copies->ofMember($member);
        $counts = array_count_values(array_map(static fn (Copy $copy): string => $copy->item, $copies));
        $foils = array_count_values(array_map(static fn (Copy $copy): string => $copy->item, array_filter($copies, static fn (Copy $copy): bool => $copy->foil)));
        $completed = array_map(static fn (SetCompletion $completion): string => $completion->set.($completion->foil ? "\0foil" : ''), $this->completions->ofMember($member));
        $sets = [];

        foreach ($catalog->sets() as $set) {
            $items = $catalog->itemsOf($set->code);
            $owned = array_values(array_filter($items, static fn (Item $item): bool => isset($counts[$item->code])));
            $missing = array_values(array_filter($items, static fn (Item $item): bool => !isset($counts[$item->code])));
            $sets[] = new SetProgress($set, $owned, $missing, \in_array($set->code, $completed, true), \in_array($set->code."\0foil", $completed, true));
        }

        return new Album(
            array_map(static fn (Item $item): Holding => new Holding($item, $counts[$item->code] ?? 0, $foils[$item->code] ?? 0), $catalog->items()),
            $sets,
        );
    }

    /**
     * Writes and tells the sets, and the foil sets, the member completes for the first time with these items.
     *
     * @param list<string> $items
     */
    private function complete(ResourceReference $member, array $items, DateTimeImmutable $at): void
    {
        $catalog = $this->catalog->catalog();
        $copies = $this->copies->ofMember($member);
        $owned = array_map(static fn (Copy $copy): string => $copy->item, $copies);
        $foil = array_map(static fn (Copy $copy): string => $copy->item, array_filter($copies, static fn (Copy $copy): bool => $copy->foil));

        foreach ($catalog->sets() as $set) {
            $needed = array_map(static fn (Item $item): string => $item->code, $catalog->itemsOf($set->code));

            if ([] === array_intersect($items, $needed) || [] !== array_diff($needed, $owned)) {
                continue;
            }

            $this->tell($set, new SetCompletion($set->code, $member, $at));

            if ([] === array_diff($needed, $foil)) {
                $this->tell($set, new SetCompletion($set->code, $member, $at, foil: true));
            }
        }
    }

    private function tell(ItemSet $set, SetCompletion $completion): void
    {
        if ($this->completions->add($completion)) {
            $this->observer?->setCompleted(new SetCompleted($set, $completion));
        }
    }
}
