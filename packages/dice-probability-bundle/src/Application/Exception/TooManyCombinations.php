<?php

declare(strict_types=1);

namespace Tilttek\DiceProbabilityBundle\Application\Exception;

use Override;
use RuntimeException;

/**
 * A total stands on more combinations of faces than the bundle lists: their list would be too long to send.
 */
final class TooManyCombinations extends RuntimeException implements Refusal
{
    public function __construct(
        string $expression,
        int $total,
        private readonly int $combinations,
        private readonly int $limit,
    ) {
        parent::__construct(\sprintf('The total %d of "%s" stands on %d combinations; at most %d are listed.', $total, $expression, $combinations, $limit));
    }

    #[Override]
    public function key(): string
    {
        return 'refusal.combinations';
    }

    #[Override]
    public function parameters(): array
    {
        return ['%combinations%' => $this->combinations, '%limit%' => $this->limit];
    }
}
