<?php

declare(strict_types=1);

namespace Tilttek\LuckTokens;

/**
 * What a replacement does to one kind of tokens: how many move, and what the new holder has before and after.
 */
final readonly class ReplacedKind
{
    public int $after;

    public function __construct(
        public string $kind,
        public int $amount,
        public int $before,
        public int $cap,
    ) {
        $this->after = $before + $amount;
    }

    /**
     * Whether the new holder may take them all. Tokens held above a cap lowered since move as they are, so that a
     * replacement loses none; it never makes a balance above the cap by itself.
     */
    public function fits(): bool
    {
        return $this->after <= max($this->cap, $this->amount, $this->before);
    }
}
