<?php

declare(strict_types=1);

namespace Tilttek\Collections;

use DateTimeImmutable;
use DateTimeInterface;
use Phil\Resource\ResourceReference;

/**
 * One copy of an item, owned by a member: a member with two copies of an item has a double. Its identifier is drawn at
 * random, and the copy never tells the key it was given under: a copy traded away says nothing of who had it first. It
 * remembers how it came, when, whether it may change hands, whether it has changed hands already, and
 * whether it is the foil variant of its item, a rare draw that counts as the item and also towards the foil set.
 */
final readonly class Copy
{
    /**
     * The kind of the resource reference a copy is known by outside the library — to a trade, for instance.
     */
    public const string KIND = 'collection-copy';

    public function __construct(
        public string $id,
        public string $item,
        public ResourceReference $owner,
        public Source $source,
        public DateTimeImmutable $acquiredAt,
        public bool $tradable = true,
        public bool $moved = false,
        public bool $foil = false,
    ) {
    }

    /**
     * An identifier for a copy about to be given: 32 hexadecimal digits, drawn at random.
     */
    public static function newId(): string
    {
        return sodium_bin2hex(random_bytes(16));
    }

    public function reference(): ResourceReference
    {
        return ResourceReference::of(self::KIND, $this->id);
    }

    /**
     * The same copy in another member's hands.
     */
    public function movedTo(ResourceReference $owner): self
    {
        return new self($this->id, $this->item, $owner, $this->source, $this->acquiredAt, $this->tradable, true, $this->foil);
    }

    /**
     * @return array{id: string, item: string, owner: string, source: string, acquired_at: string, tradable: bool, moved: bool, foil: bool}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'item' => $this->item,
            'owner' => $this->owner->toString(),
            'source' => $this->source->value,
            'acquired_at' => $this->acquiredAt->format(DateTimeInterface::ATOM),
            'tradable' => $this->tradable,
            'moved' => $this->moved,
            'foil' => $this->foil,
        ];
    }
}
