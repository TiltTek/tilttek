<?php

declare(strict_types=1);

namespace Tilttek\Collections;

use Tilttek\Collections\Exception\InvalidCollection;

/**
 * The items a set held when it was sold, kept with the order: given again after the set grew, the order gives what was
 * bought and nothing more.
 */
final readonly class SetComposition
{
    /**
     * @param list<string> $items the codes of the items, in the catalog's order
     */
    public function __construct(
        public string $set,
        public array $items,
    ) {
        Names::check($set, 'set');

        foreach ($items as $item) {
            Names::check($item, 'item');
        }

        if ([] === $items || \count(array_unique($items)) !== \count($items)) {
            throw InvalidCollection::because(\sprintf('The composition of "%s" names at least one item, each once.', $set));
        }
    }

    /**
     * @return array{set: string, items: list<string>}
     */
    public function toArray(): array
    {
        return ['set' => $this->set, 'items' => $this->items];
    }

    /**
     * @param array{set: string, items: list<string>} $values what `toArray()` gave
     */
    public static function fromArray(array $values): self
    {
        return new self($values['set'], $values['items']);
    }
}
