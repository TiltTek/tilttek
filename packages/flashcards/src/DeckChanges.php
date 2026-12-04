<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

/**
 * What changed in a deck since its fingerprints were kept: the cards added, the cards whose front or back changed
 * under the same identifier, and the identifiers no longer held, each list in a stable order.
 */
final readonly class DeckChanges
{
    /**
     * @param list<string> $added   in the deck's order
     * @param list<string> $changed in the deck's order
     * @param list<string> $removed in the order they were kept
     */
    private function __construct(
        public array $added,
        public array $changed,
        public array $removed,
    ) {
    }

    /**
     * @param array<string, string> $known the fingerprints kept, by identifier, as `Deck::fingerprints()` gave them
     */
    public static function between(array $known, Deck $deck): self
    {
        $added = [];
        $changed = [];

        foreach ($deck->cards as $card) {
            if (!isset($known[$card->id])) {
                $added[] = $card->id;
            } elseif ($known[$card->id] !== $card->fingerprint()) {
                $changed[] = $card->id;
            }
        }

        $removed = [];

        foreach (array_keys($known) as $id) {
            if (!$deck->has($id)) {
                $removed[] = $id;
            }
        }

        return new self($added, $changed, $removed);
    }

    public function isEmpty(): bool
    {
        return [] === $this->added && [] === $this->changed && [] === $this->removed;
    }
}
