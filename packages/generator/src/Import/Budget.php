<?php

declare(strict_types=1);

namespace Tilttek\Generator\Import;

use Tilttek\Generator\Exception\InvalidDefinition;

/**
 * What an import may still read, keep or write, spent before the memory is taken.
 *
 * @internal
 */
final class Budget
{
    /**
     * @param string $problem what the refusal says once the budget is passed
     */
    public function __construct(private int $left, private readonly string $problem)
    {
    }

    /**
     * @throws InvalidDefinition
     */
    public function spend(int $count, string $at): void
    {
        if ($count > $this->left) {
            throw InvalidDefinition::at($at, $this->problem);
        }

        $this->left -= $count;
    }

    /**
     * The text, its bytes spent.
     *
     * @throws InvalidDefinition
     */
    public function write(string $text, string $at): string
    {
        $this->spend(\strlen($text), $at);

        return $text;
    }
}
