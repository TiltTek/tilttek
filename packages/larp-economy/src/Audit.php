<?php

declare(strict_types=1);

namespace Tilttek\LarpEconomy;

/**
 * The purses listed, summed and set against the circulation: balanced when they hold every coin in circulation, no
 * more, no less.
 */
final readonly class Audit
{
    public int $unaccounted;

    /**
     * @param array<string, int> $purses the balance of each purse listed, by holder
     */
    public function __construct(
        public Circulation $circulation,
        public array $purses,
        public int $held,
    ) {
        $this->unaccounted = $circulation->inCirculation - $held;
    }

    public function isBalanced(): bool
    {
        return 0 === $this->unaccounted;
    }
}
