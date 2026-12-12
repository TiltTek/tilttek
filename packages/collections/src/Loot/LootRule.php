<?php

declare(strict_types=1);

namespace Tilttek\Collections\Loot;

use Tilttek\Activity\Verb;
use Tilttek\Activity\VerbPattern;
use Tilttek\Collections\Exception\InvalidCollection;
use Tilttek\Collections\Names;
use Tilttek\Collections\Rarity;

/**
 * The chance, published in ten-thousandths, that an activity of some verbs drops an item, drawn by rarity among the
 * items of some sets — every item when none is named — with the weights given, or the catalog's.
 */
final readonly class LootRule
{
    /**
     * The chances of a drop are counted in ten-thousandths: 250 is one in forty.
     */
    public const int CHANCE_SCALE = 10_000;

    public VerbPattern $verb;

    /**
     * @param list<string>       $sets
     * @param array<string, int> $weights
     *
     * @throws InvalidCollection when the chance is not 1 to 10 000, or a set or a weight is refused
     */
    public function __construct(
        string $verb,
        public int $chance,
        public array $sets = [],
        public array $weights = [],
    ) {
        $this->verb = VerbPattern::fromString($verb);

        if ($chance < 1 || $chance > self::CHANCE_SCALE) {
            throw InvalidCollection::because(\sprintf('The chance of a drop on "%s" is 1 to %d ten-thousandths; %d is not.', $verb, self::CHANCE_SCALE, $chance));
        }

        foreach ($sets as $set) {
            Names::check($set, 'set');
        }

        foreach ($weights as $rarity => $weight) {
            new Rarity($rarity, $weight);
        }
    }

    public function matches(Verb $verb): bool
    {
        return $this->verb->matches($verb);
    }

    /**
     * The chance, from 0 to 1, that an activity of the rule's verbs drops an item.
     */
    public function probability(): float
    {
        return $this->chance / self::CHANCE_SCALE;
    }
}
