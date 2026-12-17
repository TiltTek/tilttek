<?php

declare(strict_types=1);

namespace Tilttek\Progression\Build;

use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Names;

/**
 * What the experience of a track buys in a game: its purchases, each requiring only purchases declared before it, so
 * that no requirement loops. A game that refunds lets a draft drop what the applied build holds; one that does not
 * keeps every rank once applied.
 */
final readonly class Catalog
{
    public const int MAX_PURCHASES = 500;

    /**
     * @param array<string, Purchase> $purchases
     */
    private function __construct(
        public string $track,
        private array $purchases,
        public bool $refunds,
    ) {
    }

    /**
     * @throws InvalidProgression when the track name is malformed, there are no purchases or more than
     *                            `MAX_PURCHASES`, a name comes twice, or a purchase requires one not declared before it
     */
    public static function of(string $track, bool $refunds, Purchase ...$purchases): self
    {
        Names::check($track, 'track');

        if ([] === $purchases || \count($purchases) > self::MAX_PURCHASES) {
            throw InvalidProgression::because(\sprintf('A catalog holds 1 to %d purchases.', self::MAX_PURCHASES));
        }

        $declared = [];

        foreach ($purchases as $purchase) {
            if (isset($declared[$purchase->name])) {
                throw InvalidProgression::because(\sprintf('The catalog of "%s" declares purchase "%s" twice.', $track, $purchase->name));
            }

            foreach ($purchase->requires as $required) {
                if (!isset($declared[$required])) {
                    throw InvalidProgression::because(\sprintf('Purchase "%s" requires "%s", which the catalog of "%s" does not declare before it.', $purchase->name, $required, $track));
                }
            }

            $declared[$purchase->name] = $purchase;
        }

        return new self($track, $declared, $refunds);
    }

    public function has(string $name): bool
    {
        return isset($this->purchases[$name]);
    }

    /**
     * @throws InvalidProgression when the catalog declares no such purchase
     */
    public function purchase(string $name): Purchase
    {
        return $this->purchases[$name] ?? throw InvalidProgression::because(\sprintf('The catalog of "%s" declares no purchase "%s".', $this->track, $name));
    }

    /**
     * @return list<Purchase>
     */
    public function purchases(): array
    {
        return array_values($this->purchases);
    }
}
