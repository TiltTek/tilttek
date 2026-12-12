<?php

declare(strict_types=1);

namespace Tilttek\Quests\Progress;

use DateTimeImmutable;
use Tilttek\Quests\Quest;
use Tilttek\Quests\Step;

/**
 * How far a subject is with a quest: each step's progress, when the last step needed was done and by which activity,
 * and the members whose activity counted, with what it brought and when it first counted.
 */
final readonly class QuestProgress
{
    /**
     * @param list<StepProgress>                                         $steps
     * @param list<string>                                               $members      the members whose activity
     *                                                                                 counted, as `kind:identifier`
     * @param array<string, array{value: int, since: DateTimeImmutable}> $contributors by member, the values their
     *                                                                                 activity brought to the
     *                                                                                 steps and the moment it
     *                                                                                 first counted
     */
    public function __construct(
        public Quest $quest,
        public array $steps,
        public ?Finish $finish = null,
        public array $members = [],
        public array $contributors = [],
    ) {
    }

    /**
     * A quest nobody advanced yet.
     */
    public static function none(Quest $quest): self
    {
        return new self($quest, array_map(static fn (Step $step): StepProgress => new StepProgress($step), $quest->steps));
    }

    public function isComplete(): bool
    {
        return $this->finish instanceof Finish;
    }

    /**
     * How many steps are done.
     */
    public function done(): int
    {
        return \count(array_filter($this->steps, static fn (StepProgress $step): bool => $step->isDone()));
    }
}
