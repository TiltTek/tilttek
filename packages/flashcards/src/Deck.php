<?php

declare(strict_types=1);

namespace Tilttek\Flashcards;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Tilttek\Flashcards\Exception\InvalidFlashcard;
use Tilttek\Flashcards\Exception\UnknownFlashcard;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Translations;
use Traversable;

/**
 * The cards learned together — a system's conditions, the armour table and its costs —, each identifier once, in the
 * order they are given: new cards come to a learner in that order. Immutable.
 *
 * @implements IteratorAggregate<int, Flashcard>
 */
final readonly class Deck implements Countable, IteratorAggregate
{
    /** The most cards a deck holds. */
    public const int MAX_CARDS = 10_000;

    private const string KEY = '/^[a-z0-9](?:[a-z0-9_-]|\.(?=[a-z0-9])){0,95}$/D';

    /** @var list<Flashcard> */
    public array $cards;

    /** @var array<string, int> the cards' positions by identifier */
    private array $index;

    /**
     * @param string              $key   1 to 96 lowercase letters, digits, `_`, `-` or single dots between them
     * @param Translations        $names the deck's name by locale, never empty
     * @param iterable<Flashcard> $cards up to `MAX_CARDS` cards, each identifier once
     *
     * @throws InvalidFlashcard
     */
    public function __construct(
        public string $key,
        public Translations $names,
        iterable $cards = [],
    ) {
        if (1 !== preg_match(self::KEY, $key)) {
            throw InvalidFlashcard::because(\sprintf('The key "%s" of a deck must be 1 to 96 lowercase letters, digits, "_", "-" or single dots between them.', $key));
        }

        if ($names->isEmpty()) {
            throw InvalidFlashcard::because(\sprintf('The deck "%s" has no name.', $key));
        }

        $list = [];
        $index = [];

        foreach ($cards as $card) {
            if (isset($index[$card->id])) {
                throw InvalidFlashcard::because(\sprintf('The deck "%s" holds the card "%s" twice.', $key, $card->id));
            }

            if (self::MAX_CARDS === \count($list)) {
                throw InvalidFlashcard::because(\sprintf('The deck "%s" holds more than %d cards.', $key, self::MAX_CARDS));
            }

            $index[$card->id] = \count($list);
            $list[] = $card;
        }

        $this->cards = $list;
        $this->index = $index;
    }

    /**
     * The name in a locale, with the fallbacks of `Translations::in()`.
     */
    public function name(string $locale = 'en'): string
    {
        return (string) $this->names->in($locale);
    }

    public function has(string $id): bool
    {
        return isset($this->index[$id]);
    }

    /**
     * @throws UnknownFlashcard
     */
    public function get(string $id): Flashcard
    {
        return isset($this->index[$id]) ? $this->cards[$this->index[$id]] : throw UnknownFlashcard::inDeck($this->key, $id);
    }

    /**
     * The cards of a category, or all of them, in the deck's order.
     *
     * @return list<Flashcard>
     */
    public function cards(?string $category = null): array
    {
        if (null === $category) {
            return $this->cards;
        }

        return array_values(array_filter($this->cards, static fn (Flashcard $card): bool => $card->category === $category));
    }

    /**
     * The categories of the cards, each once, sorted.
     *
     * @return list<string>
     */
    public function categories(): array
    {
        $categories = [];

        foreach ($this->cards as $card) {
            if (null !== $card->category) {
                $categories[$card->category] = $card->category;
            }
        }

        sort($categories, \SORT_STRING);

        return $categories;
    }

    /**
     * The sources of the cards, each once, in the order they first appear: what a study page credits.
     *
     * @return list<Provenance>
     */
    public function provenances(): array
    {
        $provenances = [];

        foreach ($this->cards as $card) {
            $provenances[$card->provenance->identity()] ??= $card->provenance;
        }

        return array_values($provenances);
    }

    /**
     * This deck with more cards, after its own.
     *
     * @throws InvalidFlashcard when a card is already held, or beyond `MAX_CARDS`
     */
    public function with(Flashcard ...$cards): self
    {
        return new self($this->key, $this->names, [...$this->cards, ...$cards]);
    }

    /**
     * This deck without the cards of these identifiers; an identifier it does not hold is ignored.
     */
    public function without(string ...$ids): self
    {
        $removed = array_fill_keys($ids, true);

        return new self($this->key, $this->names, array_filter($this->cards, static fn (Flashcard $card): bool => !isset($removed[$card->id])));
    }

    /**
     * The fingerprint of each card, by identifier: what an application keeps to see later which cards changed.
     *
     * @return array<string, string>
     */
    public function fingerprints(): array
    {
        $fingerprints = [];

        foreach ($this->cards as $card) {
            $fingerprints[$card->id] = $card->fingerprint();
        }

        return $fingerprints;
    }

    public function count(): int
    {
        return \count($this->cards);
    }

    /**
     * @return Traversable<int, Flashcard>
     */
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->cards);
    }
}
