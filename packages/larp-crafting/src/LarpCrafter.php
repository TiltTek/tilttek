<?php

declare(strict_types=1);

namespace Tilttek\LarpCrafting;

use DateInterval;
use Phil\Resource\ResourceReference;
use Psr\Clock\ClockInterface;
use Psr\EventDispatcher\EventDispatcherInterface;
use Tilttek\Crafting\Contract\Inventory;
use Tilttek\Crafting\Craft;
use Tilttek\Crafting\Crafter;
use Tilttek\Crafting\Exception\CraftRefused;
use Tilttek\Crafting\Exception\InvalidRecipe;
use Tilttek\Crafting\ItemQuantity;
use Tilttek\Crafting\Plan;
use Tilttek\Crafting\Requirement;
use Tilttek\Crafting\Selection;
use Tilttek\LarpCrafting\Contract\JobStoreInterface;
use Tilttek\LarpCrafting\Event\CraftFinished;
use Tilttek\LarpCrafting\Event\CraftInterrupted;
use Tilttek\LarpCrafting\Event\CraftStarted;
use Tilttek\LarpCrafting\Exception\InvalidLarpCrafting;
use Tilttek\LarpCrafting\Exception\JobConflict;
use Tilttek\LarpCrafting\Exception\LarpCraftRefused;

/**
 * Crafting on the field of a live-action game: what a recipe would take and whether the character may craft it here,
 * the recipes they may start now, and the crafts themselves under a key.
 *
 * A recipe that takes no time is crafted at once by `tilttek/crafting`, in a craft of the inventory under `<key>/craft`.
 * A timed recipe takes its ingredients at the start, in one craft of the inventory under `<key>/start`, and gives its
 * items once ready and collected, in a second one under `<key>/finish`; an interrupted craft loses its ingredients.
 * Every craft of the inventory ends with the suffix of its step, so that no key, whatever its text, names the step of
 * another craft; a step the inventory already recorded is taken only if it is the step asked. Each step is kept in
 * the job store over the version it came from, and a step asked again after a cut — the same key, holder, recipe and
 * repetitions — resumes it without moving any item twice.
 */
final readonly class LarpCrafter
{
    /** The most crafts under way per character. */
    public const int MAX_RUNNING = 20;

    private Crafter $crafter;

    public function __construct(
        public LarpRecipeBook $book,
        private Inventory $inventory,
        private JobStoreInterface $jobs,
        private EventDispatcherInterface $dispatcher,
        private ClockInterface $clock,
    ) {
        $this->crafter = new Crafter($book->book, $inventory, $clock);
    }

    /**
     * What crafting a recipe `$times` would take of what the holder has now, what is missing, whether the character
     * may craft it here and how long it would take.
     *
     * @throws LarpCraftRefused    when the book holds no such recipe
     * @throws InvalidLarpCrafting when the repetitions or the selection are out of bounds
     */
    public function preview(ResourceReference $holder, string $recipe, Skills $skills, CraftingContext $context, int $times = 1, ?Selection $selection = null): LarpPlan
    {
        $rules = $this->book->rules($recipe);

        return new LarpPlan($this->crafting(fn (): Plan => $this->crafter->preview($holder, $recipe, $times, $selection)), $rules, Eligibility::of($rules, $skills, $context));
    }

    /**
     * The recipes the character may start once now, here, with what the holder has, in the order of the book.
     *
     * @return list<LarpPlan>
     */
    public function startable(ResourceReference $holder, Skills $skills, CraftingContext $context): array
    {
        $plans = [];

        foreach ($this->crafting(fn (): array => $this->crafter->craftable($holder)) as $plan) {
            $rules = $this->book->rules($plan->recipe->code);
            $eligibility = Eligibility::of($rules, $skills, $context);

            if ($eligibility->isEligible()) {
                $plans[] = new LarpPlan($plan, $rules, $eligibility);
            }
        }

        return $plans;
    }

    /**
     * Starts a craft under a key: a recipe that takes no time is crafted and finished at once, a timed one takes its
     * ingredients and is ready after its minutes of game time. The same key asked again returns its craft.
     *
     * @throws LarpCraftRefused    when the recipe is unknown, the character may not craft it here, items are missing,
     *                             the character has too many crafts under way, or the key made another craft
     * @throws InvalidLarpCrafting when the key, the repetitions or the selection are out of bounds
     */
    public function start(ResourceReference $holder, string $recipe, string $key, Skills $skills, CraftingContext $context, int $times = 1, ?Selection $selection = null): Job
    {
        Text::key($key);
        $earlier = $this->jobs->find($key);

        if ($earlier instanceof Job) {
            return $this->same($earlier, $holder, $recipe, $times);
        }

        $rules = $this->book->rules($recipe);

        if (!$rules->isTimed()) {
            $this->check($holder, $rules, $skills, $context, false);
            $craft = $this->crafting(fn (): Craft => $this->crafter->craft($holder, $recipe, $key.'/craft', $times, $selection));

            return $this->begin(new Job($key, $holder, $recipe, $times, JobState::Finished, $craft->consumed, $craft->used, $craft->returned, $craft->produced, $craft->at, $craft->at, $craft->at, $craft->evolved), true);
        }

        $started = $this->inventory->find($key.'/start') ?? $this->take($holder, $recipe, $key, $rules, $skills, $context, $times, $selection);

        // A start gives nothing back: a craft giving items under the key was not made by a start.
        if (!$started->isFor($holder, $recipe, $times) || [] !== $started->returned || [] !== $started->produced) {
            throw LarpCraftRefused::because(\sprintf('The key "%s" already made another craft.', $key));
        }

        $definition = $this->book->recipe($recipe);
        $readyAt = $started->at->add(new DateInterval(\sprintf('PT%dM', $rules->minutes * $times)));

        return $this->begin(new Job($key, $holder, $recipe, $times, JobState::Running, $started->consumed, $started->used, $this->repeated($definition->returns, $times), $this->repeated($definition->outputs, $times), $started->at, $readyAt, null, $definition->evolves()), false);
    }

    /**
     * Finishes a timed craft whose game time has passed and gives its items, in a craft of the inventory under
     * `<key>/finish` dated when it was ready; `CraftFinished` is dispatched once they are given. A finished craft asked
     * again is returned, its items given once.
     *
     * @throws LarpCraftRefused when no craft has the key, it is not ready yet, it was interrupted, or the inventory
     *                          recorded another craft under `<key>/finish`
     */
    public function collect(string $key): Job
    {
        $job = $this->job($key);

        if ($job->isRunning()) {
            $finished = $job->finish($this->clock->now());

            try {
                $this->jobs->save($finished);
                $job = $finished;
            } catch (JobConflict $conflict) {
                $job = $this->job($key);

                if (JobState::Finished !== $job->state) {
                    throw LarpCraftRefused::because(\sprintf('The craft "%s" is %s already.', $key, $job->state->value), $conflict);
                }
            }
        }

        if (JobState::Interrupted === $job->state) {
            throw LarpCraftRefused::because(\sprintf('The craft "%s" was interrupted: it gives nothing.', $key));
        }

        if (!$job->isInstant()) {
            $this->give($job);
        }

        return $job;
    }

    /**
     * Interrupts a craft under way: its ingredients are lost and it gives nothing. An interrupted craft asked again is
     * returned.
     *
     * @throws LarpCraftRefused when no craft has the key, or it is finished
     */
    public function interrupt(string $key): Job
    {
        $job = $this->job($key);

        if (JobState::Interrupted === $job->state) {
            return $job;
        }

        $interrupted = $job->interrupt($this->clock->now());

        try {
            $this->jobs->save($interrupted);
        } catch (JobConflict $jobConflict) {
            $job = $this->job($key);

            if (JobState::Interrupted !== $job->state) {
                throw LarpCraftRefused::because(\sprintf('The craft "%s" is %s already.', $key, $job->state->value), $jobConflict);
            }

            return $job;
        }

        $this->dispatcher->dispatch(new CraftInterrupted($job->holder->toString(), $job->recipe, $key));

        return $interrupted;
    }

    /**
     * The craft under a key.
     *
     * @throws LarpCraftRefused when no craft has the key
     */
    public function job(string $key): Job
    {
        return $this->jobs->find($key) ?? throw LarpCraftRefused::because(\sprintf('No craft has the key "%s".', $key));
    }

    /**
     * The crafts of a holder under way, the earliest ready first.
     *
     * @return list<Job>
     */
    public function running(ResourceReference $holder): array
    {
        return $this->jobs->running($holder);
    }

    /**
     * Takes the ingredients of a timed craft, once.
     */
    private function take(ResourceReference $holder, string $recipe, string $key, LarpRecipe $rules, Skills $skills, CraftingContext $context, int $times, ?Selection $selection): Craft
    {
        $this->check($holder, $rules, $skills, $context, true);
        $plan = $this->crafting(fn (): Plan => $this->crafter->preview($holder, $recipe, $times, $selection));

        if (!$plan->isCraftable()) {
            throw LarpCraftRefused::because(\sprintf('The recipe "%s" cannot be crafted: %s missing.', $recipe, implode(', ', array_map(static fn (Requirement $requirement): string => \sprintf('%d × %s', $requirement->missing(), $requirement->ingredient->label()), $plan->missing()))));
        }

        $craft = new Craft($key.'/start', $holder, $recipe, $times, $plan->consumed(), $plan->used(), [], [], $this->clock->now());

        if (!$this->crafting(fn (): bool => $this->inventory->apply($craft))) {
            return $this->inventory->find($craft->key) ?? throw LarpCraftRefused::because(\sprintf('The key "%s" is recorded, yet its craft cannot be read.', $craft->key));
        }

        return $craft;
    }

    /**
     * Gives the items of a finished timed craft, once: `CraftFinished` goes with the request that gave them.
     *
     * @throws LarpCraftRefused when the inventory recorded another craft under `<key>/finish`
     */
    private function give(Job $job): void
    {
        $finish = new Craft($job->key.'/finish', $job->holder, $job->recipe, $job->times, [], [], $job->returned, $job->produced, $job->readyAt, $job->evolved);

        if ($this->inventory->apply($finish)) {
            $this->dispatcher->dispatch(new CraftFinished($job->holder->toString(), $job->recipe, $job->key));
        } else {
            $this->given($finish, $job->key);
        }
    }

    /**
     * @throws LarpCraftRefused when the inventory recorded another craft under the key of the finish
     */
    private function given(Craft $finish, string $key): void
    {
        $recorded = $this->inventory->find($finish->key) ?? throw LarpCraftRefused::because(\sprintf('The key "%s" is recorded, yet its craft cannot be read.', $finish->key));

        // The finish of a craft is the same whichever request recorded it, its date included: the time it was ready.
        if ($recorded->toArray() !== $finish->toArray()) {
            throw LarpCraftRefused::because(\sprintf('The key "%s" holds another craft: the items of "%s" are not given.', $finish->key, $key));
        }
    }

    /**
     * @throws LarpCraftRefused when the character may not craft the recipe here, or has too many crafts under way
     */
    private function check(ResourceReference $holder, LarpRecipe $rules, Skills $skills, CraftingContext $context, bool $timed): void
    {
        $eligibility = Eligibility::of($rules, $skills, $context);

        if (!$eligibility->isEligible()) {
            throw LarpCraftRefused::because(implode(' ', $eligibility->reasons));
        }

        if ($timed && \count($this->jobs->running($holder)) >= self::MAX_RUNNING) {
            throw LarpCraftRefused::because(\sprintf('A character has at most %d crafts under way.', self::MAX_RUNNING));
        }
    }

    /**
     * Keeps a new craft, or returns the one another request kept first under its key.
     */
    private function begin(Job $job, bool $finished): Job
    {
        try {
            $this->jobs->save($job);
        } catch (JobConflict $jobConflict) {
            return $this->same($this->jobs->find($job->key) ?? throw LarpCraftRefused::because(\sprintf('The craft "%s" is in conflict, yet cannot be read.', $job->key), $jobConflict), $job->holder, $job->recipe, $job->times);
        }

        $this->dispatcher->dispatch(new CraftStarted($job->holder->toString(), $job->recipe, $job->key));

        if ($finished) {
            $this->dispatcher->dispatch(new CraftFinished($job->holder->toString(), $job->recipe, $job->key));
        }

        return $job;
    }

    /**
     * @throws LarpCraftRefused when the earlier craft is not the one asked
     */
    private function same(Job $earlier, ResourceReference $holder, string $recipe, int $times): Job
    {
        if (!$earlier->isFor($holder, $recipe, $times)) {
            throw LarpCraftRefused::because(\sprintf('The key "%s" already made another craft.', $earlier->key));
        }

        return $earlier;
    }

    /**
     * Runs a call of `tilttek/crafting`, its refusals wrapped in the library's own.
     *
     * @template T
     *
     * @param callable(): T $call
     *
     * @return T
     *
     * @throws InvalidLarpCrafting
     * @throws LarpCraftRefused
     */
    private function crafting(callable $call): mixed
    {
        try {
            return $call();
        } catch (InvalidRecipe $invalid) {
            throw InvalidLarpCrafting::because($invalid->getMessage(), $invalid);
        } catch (CraftRefused $refused) {
            throw LarpCraftRefused::because($refused->getMessage(), $refused);
        }
    }

    /**
     * @param list<ItemQuantity> $items
     *
     * @return list<ItemQuantity>
     */
    private function repeated(array $items, int $times): array
    {
        $quantities = [];

        foreach ($items as $item) {
            $quantities[$item->item] = $item->quantity * $times;
        }

        return ItemQuantity::listOf($quantities);
    }
}
