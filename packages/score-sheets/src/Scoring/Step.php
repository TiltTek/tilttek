<?php

declare(strict_types=1);

namespace Tilttek\ScoreSheets\Scoring;

/**
 * How one category of one participant got its value: the operation, what it read — categories by their key, the
 * constants of the declaration and the figures in between by a name starting with `#` —, the categories it read but
 * set aside, and the value.
 */
final readonly class Step
{
    /**
     * @param string             $operation `entered`, `sum`, `product`, `majority`, `bonus` or `trimmed_mean`
     * @param array<string, int> $operands
     * @param list<string>       $dropped   the operands that do not enter the value, such as the marks a trimmed mean
     *                                      sets aside
     */
    public function __construct(
        public string $category,
        public string $operation,
        public array $operands,
        public int $value,
        public array $dropped = [],
    ) {
    }

    /**
     * @return array{category: string, operation: string, operands: array<string, int>, value: int, dropped?: list<string>}
     */
    public function toArray(): array
    {
        $step = ['category' => $this->category, 'operation' => $this->operation, 'operands' => $this->operands, 'value' => $this->value];

        // Only the operations that set operands aside write the key, so that the other steps keep their shape.
        return [] === $this->dropped ? $step : [...$step, 'dropped' => $this->dropped];
    }
}
