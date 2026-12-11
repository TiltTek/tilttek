<?php

declare(strict_types=1);

namespace Tilttek\MinisTracker;

use Tilttek\MinisTracker\Exception\InvalidMiniature;
use Tilttek\MinisTracker\Exception\MinisConflict;

/**
 * How many models stand at each stage: of one miniature, or of a whole collection. The pile is read as the way
 * already made, never as a debt: the share of the work done counts every stage reached, not only the painted models.
 */
final readonly class Progress
{
    /** @var array<value-of<Stage>, int> every stage, in the order of the way */
    public array $counts;

    public int $total;

    /**
     * @param array<string, int> $counts the models at each stage, by the value of the stage; a stage left out has none
     *
     * @throws InvalidMiniature when a key is not a stage, or a count is negative
     */
    public function __construct(array $counts = [])
    {
        $byStage = [];

        foreach (Stage::cases() as $stage) {
            $byStage[$stage->value] = 0;
        }

        foreach ($counts as $stage => $count) {
            if (!Stage::tryFrom($stage) instanceof Stage) {
                throw InvalidMiniature::because(\sprintf('"%s" is not a stage: %s.', $stage, implode(', ', array_keys($byStage))));
            }

            if ($count < 0) {
                throw InvalidMiniature::because(\sprintf('The models at the stage "%s" are 0 or more.', $stage));
            }

            $byStage[$stage] = $count;
        }

        $this->counts = $byStage;
        $this->total = array_sum($byStage);
    }

    public function count(Stage $stage): int
    {
        return $this->counts[$stage->value];
    }

    /** The models whose paint is on, based or not. */
    public function painted(): int
    {
        return $this->count(Stage::Painted) + $this->count(Stage::Based);
    }

    /** The share of the models painted, in whole percents rounded down: 100 only when every one is. */
    public function percentPainted(): int
    {
        return 0 === $this->total ? 0 : intdiv(100 * $this->painted(), $this->total);
    }

    /**
     * The share of the work done, in whole percents rounded down: each model counts the stages it went through, out of
     * the stages from its sprue to its base. Assembling a box moves it on as much as painting it does.
     */
    public function percentDone(): int
    {
        if (0 === $this->total) {
            return 0;
        }

        $steps = 0;

        foreach (Stage::cases() as $stage) {
            $steps += $stage->step() * $this->count($stage);
        }

        return intdiv(100 * $steps, $this->total * Stage::last()->step());
    }

    public function plus(self $other): self
    {
        $sum = [];

        foreach ($this->counts as $stage => $count) {
            $sum[$stage] = $count + $other->counts[$stage];
        }

        return new self($sum);
    }

    /**
     * @throws MinisConflict when fewer than $models stand at the stage they leave
     */
    public function moved(Stage $from, Stage $to, int $models): self
    {
        if ($models > $this->count($from)) {
            throw MinisConflict::because(\sprintf('Only %d models stand at the stage "%s".', $this->count($from), $from->value));
        }

        $counts = $this->counts;
        $counts[$from->value] -= $models;
        $counts[$to->value] += $models;

        return new self($counts);
    }
}
