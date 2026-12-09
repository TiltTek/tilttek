<?php

declare(strict_types=1);

namespace Tilttek\CosplayProgress;

use Closure;
use DateTimeImmutable;
use Tilttek\CosplayProgress\Exception\InvalidCosplayProgress;
use Tilttek\CosplayProgress\Exception\ProgressRefused;
use Tilttek\CosplayProgress\Exception\UnknownItem;

/**
 * The log of one costume: whose it is, the character and the work it comes from, the reference the maker follows, who
 * sees it, its budget, the convention it is due for, its steps in the order the maker lists them, the money spent, the
 * material taken from the stash, and, once it is finished, the entry of a costume contest it went to. A project starts
 * private; a finished project only changes who sees it, its reference and its contest entry.
 */
final readonly class Project
{
    public const int MAX_CHARACTER = 200;

    public const int MAX_SOURCE = 200;

    public const int MAX_REFERENCE = 500;

    public const int MAX_STEPS = 200;

    public const int MAX_EXPENSES = 2_000;

    public const int MAX_USES = 2_000;

    /**
     * @param list<Step>        $steps
     * @param list<Expense>     $expenses
     * @param list<MaterialUse> $uses
     *
     * @throws InvalidCosplayProgress
     */
    private function __construct(
        public string $id,
        public string $owner,
        public string $character,
        public string $source,
        public ?string $reference,
        public Visibility $visibility,
        public ?Budget $budget,
        public ?Target $target,
        public array $steps,
        public array $expenses,
        public array $uses,
        public ?string $contestEntry,
        public ?DateTimeImmutable $finishedAt,
    ) {
        if (\count($steps) > self::MAX_STEPS) {
            throw InvalidCosplayProgress::because(\sprintf('Project "%s" holds %d steps at most.', $id, self::MAX_STEPS));
        }

        if (\count($expenses) > self::MAX_EXPENSES) {
            throw InvalidCosplayProgress::because(\sprintf('Project "%s" holds %d expenses at most.', $id, self::MAX_EXPENSES));
        }

        if (\count($uses) > self::MAX_USES) {
            throw InvalidCosplayProgress::because(\sprintf('Project "%s" holds %d uses of material at most.', $id, self::MAX_USES));
        }

        $stepIds = [];

        foreach ($steps as $step) {
            if (isset($stepIds[$step->id])) {
                throw InvalidCosplayProgress::because(\sprintf('Project "%s" holds the step "%s" twice.', $id, $step->id));
            }

            $stepIds[$step->id] = $step->id;
        }

        if ([] !== $expenses && !$budget instanceof Budget) {
            throw InvalidCosplayProgress::because(\sprintf('Project "%s" has a budget before it holds expenses.', $id));
        }

        $expenseIds = [];

        foreach ($expenses as $expense) {
            if (isset($expenseIds[$expense->id])) {
                throw InvalidCosplayProgress::because(\sprintf('Project "%s" holds the expense "%s" twice.', $id, $expense->id));
            }

            $expenseIds[$expense->id] = $expense->id;

            if (null !== $expense->step && !isset($stepIds[$expense->step])) {
                throw InvalidCosplayProgress::because(\sprintf('Expense "%s" goes to the step "%s", which project "%s" does not hold.', $expense->id, $expense->step, $id));
            }
        }

        foreach ($uses as $use) {
            if (!isset($stepIds[$use->step])) {
                throw InvalidCosplayProgress::because(\sprintf('Material "%s" goes to the step "%s", which project "%s" does not hold.', $use->material, $use->step, $id));
            }
        }

        if ($finishedAt instanceof DateTimeImmutable && !$this->progress()->isComplete()) {
            throw InvalidCosplayProgress::because(\sprintf('Project "%s" is finished once it has steps and every one is done.', $id));
        }
    }

    /**
     * A new project, private, without budget, convention or steps.
     *
     * @throws InvalidCosplayProgress when a value is out of its shape
     */
    public static function start(string $id, string $owner, string $character, string $source): self
    {
        return self::restore($id, $owner, $character, $source, null, Visibility::Private, null, null, [], [], [], null, null);
    }

    /**
     * A project as it was kept, every value checked again.
     *
     * @param list<Step>        $steps
     * @param list<Expense>     $expenses
     * @param list<MaterialUse> $uses
     *
     * @throws InvalidCosplayProgress when a value is out of its shape, an identifier is given twice, an expense or a use
     *                                names a step the project does not hold, expenses come without a budget, or a
     *                                finished project has a step not done
     */
    public static function restore(
        string $id,
        string $owner,
        string $character,
        string $source,
        ?string $reference,
        Visibility $visibility,
        ?Budget $budget,
        ?Target $target,
        array $steps,
        array $expenses,
        array $uses,
        ?string $contestEntry,
        ?DateTimeImmutable $finishedAt,
    ): self {
        return new self(
            Text::identifier($id, 'A project identifier'),
            Text::identifier($owner, 'A member identifier'),
            Text::line($character, 'The character of a project', self::MAX_CHARACTER),
            Text::line($source, 'The work of a project', self::MAX_SOURCE),
            null === $reference ? null : Text::line($reference, 'The reference of a project', self::MAX_REFERENCE),
            $visibility,
            $budget,
            $target,
            $steps,
            $expenses,
            $uses,
            null === $contestEntry ? null : Text::identifier($contestEntry, 'A contest entry identifier'),
            $finishedAt instanceof DateTimeImmutable ? Text::utc($finishedAt) : null,
        );
    }

    /**
     * The reference the maker follows — the address of an image, an upload —, or none. A finished project takes it.
     *
     * @throws InvalidCosplayProgress when the reference is blank, too long or on several lines
     */
    public function withReference(?string $reference): self
    {
        return self::restore($this->id, $this->owner, $this->character, $this->source, $reference, $this->visibility, $this->budget, $this->target, $this->steps, $this->expenses, $this->uses, $this->contestEntry, $this->finishedAt);
    }

    /**
     * Who sees the project besides its owner. A finished project takes it.
     */
    public function withVisibility(Visibility $visibility): self
    {
        return new self($this->id, $this->owner, $this->character, $this->source, $this->reference, $visibility, $this->budget, $this->target, $this->steps, $this->expenses, $this->uses, $this->contestEntry, $this->finishedAt);
    }

    /**
     * The entry of tilttek/cosplay-contest the costume is registered as, or none. A finished project takes it.
     *
     * @throws InvalidCosplayProgress when the identifier is out of its shape
     */
    public function withContestEntry(?string $entry): self
    {
        return self::restore($this->id, $this->owner, $this->character, $this->source, $this->reference, $this->visibility, $this->budget, $this->target, $this->steps, $this->expenses, $this->uses, $entry, $this->finishedAt);
    }

    /**
     * @throws ProgressRefused when the project is finished, or holds expenses in another currency
     */
    public function withBudget(Budget $budget): self
    {
        $this->open();

        if ($this->budget instanceof Budget && [] !== $this->expenses && $budget->currency !== $this->budget->currency) {
            throw ProgressRefused::because(\sprintf('Project "%s" holds expenses in %s; its budget stays in that currency.', $this->id, $this->budget->currency));
        }

        return $this->with(budget: $budget);
    }

    /**
     * The convention the costume is due for, or none.
     *
     * @throws ProgressRefused when the project is finished
     */
    public function aimingAt(?Target $target): self
    {
        $this->open();

        return new self($this->id, $this->owner, $this->character, $this->source, $this->reference, $this->visibility, $this->budget, $target, $this->steps, $this->expenses, $this->uses, $this->contestEntry, $this->finishedAt);
    }

    /**
     * A step added after the others.
     *
     * @throws ProgressRefused        when the project is finished, or already holds a step of this identifier
     * @throws InvalidCosplayProgress when the project already holds as many steps as it may
     */
    public function addStep(Step $step): self
    {
        $this->open();

        if ($this->find($step->id) instanceof Step) {
            throw ProgressRefused::because(\sprintf('Project "%s" already holds the step "%s".', $this->id, $step->id));
        }

        return $this->with(steps: [...$this->steps, $step]);
    }

    /**
     * @throws UnknownItem when the project holds no such step
     */
    public function step(string $id): Step
    {
        return $this->find($id) ?? throw UnknownItem::step($this->id, $id);
    }

    /**
     * @throws UnknownItem     when the project holds no such step
     * @throws ProgressRefused when the project is finished, or the step is not planned
     */
    public function startStep(string $id, DateTimeImmutable $now): self
    {
        return $this->changed($id, static fn (Step $step): Step => $step->start($now));
    }

    /**
     * @throws UnknownItem     when the project holds no such step
     * @throws ProgressRefused when the project is finished, the step is already done, or was started after this instant
     */
    public function completeStep(string $id, DateTimeImmutable $now): self
    {
        return $this->changed($id, static fn (Step $step): Step => $step->complete($now));
    }

    /**
     * @throws UnknownItem     when the project holds no such step
     * @throws ProgressRefused when the project is finished, or the step is not done
     */
    public function reopenStep(string $id): self
    {
        return $this->changed($id, static fn (Step $step): Step => $step->reopen());
    }

    /**
     * @throws UnknownItem            when the project holds no such step
     * @throws ProgressRefused        when the project is finished
     * @throws InvalidCosplayProgress when the notes are blank or too long
     */
    public function withStepNotes(string $id, ?string $notes): self
    {
        return $this->changed($id, static fn (Step $step): Step => $step->withNotes($notes));
    }

    /**
     * @throws UnknownItem            when the project holds no such step
     * @throws ProgressRefused        when the project is finished
     * @throws InvalidCosplayProgress when the step already holds as many photos as it may
     */
    public function addPhoto(string $id, Photo $photo): self
    {
        return $this->changed($id, static fn (Step $step): Step => $step->withPhoto($photo));
    }

    /**
     * Money spent, in the currency of the budget.
     *
     * @throws ProgressRefused        when the project is finished, has no budget, or already holds an expense of this
     *                                identifier
     * @throws UnknownItem            when the expense goes to a step the project does not hold
     * @throws InvalidCosplayProgress when the project already holds as many expenses as it may
     */
    public function spend(Expense $expense): self
    {
        $this->open();

        if (!$this->budget instanceof Budget) {
            throw ProgressRefused::because(\sprintf('Project "%s" needs a budget, for its currency, before it spends.', $this->id));
        }

        if (array_find($this->expenses, static fn (Expense $held): bool => $held->id === $expense->id) instanceof Expense) {
            throw ProgressRefused::because(\sprintf('Project "%s" already holds the expense "%s".', $this->id, $expense->id));
        }

        if (null !== $expense->step) {
            $this->step($expense->step);
        }

        return $this->with(expenses: [...$this->expenses, $expense]);
    }

    /**
     * Material taken from the owner's stash for a step: the project records it, the stash holds that much less.
     *
     * @return array{self, Stash}
     *
     * @throws ProgressRefused        when the project is finished, the stash is another member's, or holds fewer units
     *                                than taken
     * @throws UnknownItem            when the project holds no such step, or the stash no such material
     * @throws InvalidCosplayProgress when the project already holds as many uses as it may
     */
    public function useFrom(Stash $stash, MaterialUse $use): array
    {
        $this->open();

        if ($stash->owner !== $this->owner) {
            throw ProgressRefused::because(\sprintf('Project "%s" takes material from the stash of its owner, "%s", not of "%s".', $this->id, $this->owner, $stash->owner));
        }

        $this->step($use->step);
        $project = $this->with(uses: [...$this->uses, $use]);

        return [$project, $stash->take($use->material, $use->quantity)];
    }

    /**
     * @throws ProgressRefused when the project is already finished, has no step, or has a step not done
     */
    public function finish(DateTimeImmutable $now): self
    {
        $this->open();

        if (!$this->progress()->isComplete()) {
            throw ProgressRefused::because(\sprintf('Project "%s" is finished once it has steps and every one is done.', $this->id));
        }

        return new self($this->id, $this->owner, $this->character, $this->source, $this->reference, $this->visibility, $this->budget, $this->target, $this->steps, $this->expenses, $this->uses, $this->contestEntry, Text::utc($now));
    }

    public function isFinished(): bool
    {
        return $this->finishedAt instanceof DateTimeImmutable;
    }

    public function progress(): Progress
    {
        $done = \count(array_filter($this->steps, static fn (Step $step): bool => StepStatus::Done === $step->status));
        $inProgress = \count(array_filter($this->steps, static fn (Step $step): bool => StepStatus::InProgress === $step->status));

        return new Progress($done, $inProgress, \count($this->steps));
    }

    /**
     * The money spent, in the minor unit of the budget's currency.
     */
    public function spent(): int
    {
        return array_sum(array_map(static fn (Expense $expense): int => $expense->amount, $this->expenses));
    }

    /**
     * The money planned and not spent yet, negative once the project is over its budget; null without an amount
     * planned.
     */
    public function remaining(): ?int
    {
        return null === $this->budget?->planned ? null : $this->budget->planned - $this->spent();
    }

    public function isOverBudget(): bool
    {
        $remaining = $this->remaining();

        return null !== $remaining && $remaining < 0;
    }

    /**
     * The whole days left before the convention, negative once it has passed; null without a convention.
     */
    public function daysLeft(DateTimeImmutable $now): ?int
    {
        return $this->target?->daysLeft($now);
    }

    /**
     * Whether the convention is due at this instant, or has passed, and the project is not finished.
     */
    public function isLate(DateTimeImmutable $now): bool
    {
        return $this->target instanceof Target && !$this->finishedAt instanceof DateTimeImmutable && $now >= $this->target->deadline;
    }

    /**
     * Whether a member sees the project: its owner always; anyone a public project; a friend of the owner a project
     * shown to friends. Who is a friend is the application's to say. A visitor not signed in has no identifier.
     */
    public function isVisibleTo(?string $viewer, bool $friend = false): bool
    {
        return $viewer === $this->owner || match ($this->visibility) {
            Visibility::Public => true,
            Visibility::Friends => null !== $viewer && $friend,
            Visibility::Private => false,
        };
    }

    /**
     * The photos of every step, in the order they were taken; photos taken at the same instant stay in the order of
     * their steps.
     *
     * @return list<array{step: string, photo: Photo}>
     */
    public function timeline(): array
    {
        $timeline = [];

        foreach ($this->steps as $step) {
            foreach ($step->photos as $photo) {
                $timeline[] = ['step' => $step->id, 'photo' => $photo];
            }
        }

        usort($timeline, static fn (array $a, array $b): int => $a['photo']->takenAt <=> $b['photo']->takenAt);

        return $timeline;
    }

    /**
     * The photos of the steps done, in the order they were taken: what a costume contest asks to judge the
     * craftsmanship of an entry.
     *
     * @return list<Photo>
     */
    public function buildPhotos(): array
    {
        $done = [];

        foreach ($this->steps as $step) {
            $done[$step->id] = $step->isDone();
        }

        return array_values(array_map(
            static fn (array $item): Photo => $item['photo'],
            array_filter($this->timeline(), static fn (array $item): bool => $done[$item['step']]),
        ));
    }

    /**
     * @throws ProgressRefused when the project is finished
     */
    private function open(): void
    {
        if ($this->finishedAt instanceof DateTimeImmutable) {
            throw ProgressRefused::because(\sprintf('Project "%s" is finished; only who sees it, its reference and its contest entry change.', $this->id));
        }
    }

    private function find(string $id): ?Step
    {
        return array_find($this->steps, static fn (Step $step): bool => $step->id === $id);
    }

    /**
     * @param Closure(Step): Step $change
     *
     * @throws UnknownItem
     * @throws ProgressRefused
     * @throws InvalidCosplayProgress
     */
    private function changed(string $id, Closure $change): self
    {
        $this->open();
        $changed = $change($this->step($id));

        return $this->with(steps: array_map(static fn (Step $step): Step => $step->id === $id ? $changed : $step, $this->steps));
    }

    /**
     * @param list<Step>|null        $steps
     * @param list<Expense>|null     $expenses
     * @param list<MaterialUse>|null $uses
     *
     * @throws InvalidCosplayProgress
     */
    private function with(?Budget $budget = null, ?array $steps = null, ?array $expenses = null, ?array $uses = null): self
    {
        return new self($this->id, $this->owner, $this->character, $this->source, $this->reference, $this->visibility, $budget ?? $this->budget, $this->target, $steps ?? $this->steps, $expenses ?? $this->expenses, $uses ?? $this->uses, $this->contestEntry, $this->finishedAt);
    }
}
