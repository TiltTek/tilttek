<?php

declare(strict_types=1);

namespace Tilttek\Badges\Criterion;

use Override;
use Tilttek\Activity\Activity;
use Tilttek\Badges\Exception\InvalidBadge;
use Tilttek\Badges\Progress;

/**
 * A number of different values among the activities accepted: *have visited 5 places*, however many times each. Since
 * each activity keeps its own moment, a period counts the same whatever the order the activities are recorded in.
 */
final readonly class Distinct implements Leaf
{
    public function __construct(
        public Scope $scope,
        public Marker $by,
        public int $times = 1,
    ) {
        if ($times < 1 || $times > Count::MAX) {
            throw InvalidBadge::because(\sprintf('A criterion counts 1 to %d different values; this one counts %d.', Count::MAX, $times));
        }
    }

    #[Override]
    public function accepts(Activity $activity): bool
    {
        return $this->scope->accepts($activity) && null !== $this->by->mark($activity);
    }

    #[Override]
    public function patterns(): array
    {
        return $this->scope->patterns;
    }

    #[Override]
    public function leaves(string $path): array
    {
        return [$path => $this];
    }

    #[Override]
    public function progress(string $path, Reading $reading): Progress
    {
        return new Progress($reading->distinct($path), $this->times);
    }
}
