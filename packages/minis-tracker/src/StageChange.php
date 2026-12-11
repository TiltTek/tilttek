<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker;

use DateTimeImmutable;
use Tilttek\MinisTracker\Exception\InvalidMiniature;
use Tilttek\MinisTracker\Internal\Guard;

/**
 * Models of a miniature moved from one stage to another on a day: the history the progress of a month is read from.
 * A move back is kept too, a model stripped of its paint for instance.
 */
final readonly class StageChange
{
    /**
     * @throws InvalidMiniature when a value is out of its shape, or the models stay at their stage
     */
    public function __construct(
        public string $miniature,
        public string $owner,
        public Stage $from,
        public Stage $to,
        public int $models,
        public DateTimeImmutable $on,
    ) {
        Guard::identifier($miniature, 'a miniature');
        Guard::identifier($owner, 'an owner');
        Guard::range($models, 1, Miniature::MAX_QUANTITY, 'The models moved');

        if ($from === $to) {
            throw InvalidMiniature::because(\sprintf('Models moved leave their stage: "%s" to "%s".', $from->value, $to->value));
        }
    }

    /**
     * The models this change brings to the stage or past it, less the ones it takes back below it.
     */
    public function reaching(Stage $stage): int
    {
        $before = $this->from->step() >= $stage->step();
        $after = $this->to->step() >= $stage->step();

        return match (true) {
            !$before && $after => $this->models,
            $before && !$after => -$this->models,
            default => 0,
        };
    }
}
