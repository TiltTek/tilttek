<?php

declare(strict_types=1);

namespace Tilttek\GmTips;

use Countable;
use Tilttek\GmTips\Exception\UnknownTip;

/**
 * The tips an advisor picks from, by identifier: the built-in ones, the application's own, or both.
 */
final readonly class TipBook implements Countable
{
    /**
     * @param array<string, Tip> $tips by identifier, in the order first added
     */
    private function __construct(private array $tips = [])
    {
    }

    public static function empty(): self
    {
        return new self();
    }

    public static function of(Tip ...$tips): self
    {
        return self::empty()->with(...$tips);
    }

    /**
     * A tip with the identifier of one already held replaces it, at its place: that is how an application rewrites a
     * built-in tip.
     */
    public function with(Tip ...$tips): self
    {
        $book = $this->tips;

        foreach ($tips as $tip) {
            $book[$tip->id] = $tip;
        }

        return new self($book);
    }

    /**
     * The tips of both; those of the other replace the ones with the same identifier.
     */
    public function merge(self $other): self
    {
        return new self(array_replace($this->tips, $other->tips));
    }

    public function without(string ...$ids): self
    {
        return new self(array_diff_key($this->tips, array_flip($ids)));
    }

    public function has(string $id): bool
    {
        return isset($this->tips[$id]);
    }

    /**
     * @throws UnknownTip
     */
    public function get(string $id): Tip
    {
        return $this->tips[$id] ?? throw UnknownTip::withId($id);
    }

    /**
     * @return list<Tip> in the order first added
     */
    public function all(): array
    {
        return array_values($this->tips);
    }

    /**
     * @return list<string> every tag of the book, each once, sorted: what a form may offer the game master
     */
    public function tags(): array
    {
        $tags = [];

        foreach ($this->tips as $tip) {
            $tags += array_fill_keys($tip->tags, true);
        }

        $tags = array_map(strval(...), array_keys($tags));
        sort($tags);

        return $tags;
    }

    public function count(): int
    {
        return \count($this->tips);
    }
}
