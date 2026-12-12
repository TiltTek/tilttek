<?php

declare(strict_types=1);

namespace Tilttek\Quests\Reward;

use Phil\Resource\ResourceReference;

/**
 * A member's part of a reward: the units they receive and, for a shared reward, why — their exact share,
 * `numerator / denominator` of the units, and whether they got one more unit for one of the largest remainders.
 */
final readonly class Share
{
    public function __construct(
        public ResourceReference $member,
        public int $amount,
        public int $numerator,
        public int $denominator = 1,
        public bool $byRemainder = false,
    ) {
    }

    /**
     * The fraction of a unit left once the whole units of the exact share are given: what the largest remainders rank.
     */
    public function remainder(): int
    {
        return $this->numerator % $this->denominator;
    }

    /**
     * @return array{member: string, amount: int, numerator: int, denominator: int, by_remainder: bool}
     */
    public function toArray(): array
    {
        return ['member' => $this->member->toString(), 'amount' => $this->amount, 'numerator' => $this->numerator, 'denominator' => $this->denominator, 'by_remainder' => $this->byRemainder];
    }
}
