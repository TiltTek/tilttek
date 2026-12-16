<?php

declare(strict_types=1);

namespace Tilttek\Progression\Build;

use DateTimeImmutable;
use Phil\Resource\ResourceReference;
use Tilttek\Progression\Exception\DraftRefused;
use Tilttek\Progression\Exception\InvalidProgression;
use Tilttek\Progression\Names;

/**
 * The build a character holds on a track and the drafts tried over the same experience, without touching it: several
 * alternatives, each saved at its next version, and trial characters with a budget of their own. Only the game master
 * applies a draft, once it holds together — purchases known, ranks within their bounds, requirements met, nothing
 * refunded in a game that does not refund, the cost within the experience. Experience is never spent: a build costs
 * part of it. It is immutable: each `save()`, `discard()` or `apply()` gives new drafts.
 */
final readonly class Drafts
{
    public const int MAX_DRAFTS = 10;

    public const int MAX_LABEL = 200;

    public const int MAX_TRIAL_BUDGET = 1_000_000_000;

    /**
     * @param array<string, Draft> $drafts
     */
    private function __construct(
        public Catalog $catalog,
        public ResourceReference $subject,
        public Build $applied,
        public ?Application $application,
        private array $drafts,
    ) {
    }

    public static function of(Catalog $catalog, ResourceReference $subject): self
    {
        return new self($catalog, $subject, Build::empty(), null, []);
    }

    /**
     * Drafts read back from a store: the build applied, how, and the drafts in their order.
     *
     * @throws InvalidProgression when there are more than `MAX_DRAFTS` drafts or a name twice, or the application and
     *                            the build applied do not go together
     */
    public static function restored(Catalog $catalog, ResourceReference $subject, Build $applied, ?Application $application, Draft ...$drafts): self
    {
        if (!$application instanceof Application && [] !== $applied->ranks) {
            throw InvalidProgression::because('Only a build the game master applied holds ranks.');
        }

        $restored = new self($catalog, $subject, $applied, $application, []);

        foreach ($drafts as $draft) {
            if ($restored->has($draft->name)) {
                throw InvalidProgression::because(\sprintf('Draft "%s" comes twice.', $draft->name));
            }

            if ($draft->version < 1) {
                throw InvalidProgression::because(\sprintf('The version of draft "%s" is 1 or more.', $draft->name));
            }

            $restored = $restored->put($draft);
        }

        return $restored;
    }

    /**
     * Saves a draft: a new one at version 1, or the next version of the one of that name. A trial character spends
     * its own budget, from nothing.
     *
     * @throws InvalidProgression when the name is malformed, the label blank or longer than `MAX_LABEL` characters, the
     *                            budget out of 0 to `MAX_TRIAL_BUDGET`, or there would be more than `MAX_DRAFTS` drafts
     */
    public function save(string $name, string $label, Build $build, DateTimeImmutable $at, ?int $trialBudget = null): self
    {
        return $this->put(new Draft($name, $label, ($this->drafts[$name]->version ?? 0) + 1, $build, $at, $trialBudget));
    }

    private function put(Draft $draft): self
    {
        $name = $draft->name;
        $label = $draft->label;
        $trialBudget = $draft->trialBudget;
        Names::check($name, 'draft');

        if ('' === trim($label) || 1 !== preg_match('/^.{1,'.self::MAX_LABEL.'}$/Du', $label)) {
            throw InvalidProgression::because(\sprintf('The label of draft "%s" is one line of 1 to %d characters, not blank.', $name, self::MAX_LABEL));
        }

        if (null !== $trialBudget && ($trialBudget < 0 || $trialBudget > self::MAX_TRIAL_BUDGET)) {
            throw InvalidProgression::because(\sprintf('The budget of trial character "%s" is 0 to %d.', $name, self::MAX_TRIAL_BUDGET));
        }

        if (!$this->has($name) && self::MAX_DRAFTS === \count($this->drafts)) {
            throw InvalidProgression::because(\sprintf('A character has %d drafts at most: discard one first.', self::MAX_DRAFTS));
        }

        $drafts = $this->drafts;
        $drafts[$name] = $draft;

        return new self($this->catalog, $this->subject, $this->applied, $this->application, $drafts);
    }

    public function discard(string $name): self
    {
        $drafts = $this->drafts;
        unset($drafts[$name]);

        return new self($this->catalog, $this->subject, $this->applied, $this->application, $drafts);
    }

    public function has(string $name): bool
    {
        return isset($this->drafts[$name]);
    }

    /**
     * @throws InvalidProgression when there is no such draft
     */
    public function draft(string $name): Draft
    {
        return $this->drafts[$name] ?? throw InvalidProgression::because(\sprintf('There is no draft "%s".', $name));
    }

    /**
     * @return list<Draft>
     */
    public function drafts(): array
    {
        return array_values($this->drafts);
    }

    /**
     * The experience the applied build leaves free.
     */
    public function unspent(int $experience): int
    {
        return $experience - $this->applied->cost($this->catalog);
    }

    /**
     * Why the draft does not hold together, against the experience of the character on the track — or its own budget
     * for a trial character —; none when it does.
     *
     * @return list<Problem>
     *
     * @throws InvalidProgression when there is no such draft
     */
    public function problems(string $name, int $experience): array
    {
        $draft = $this->draft($name);
        $build = $draft->build;
        $problems = [];

        foreach ($build->ranks as $purchaseName => $rank) {
            if (!$this->catalog->has($purchaseName)) {
                $problems[] = new Problem(Flaw::Unknown, $purchaseName, \sprintf('The catalog of "%s" has no "%s".', $this->catalog->track, $purchaseName));

                continue;
            }

            $purchase = $this->catalog->purchase($purchaseName);

            if ($rank > $purchase->maxRanks) {
                $problems[] = new Problem(Flaw::TooManyRanks, $purchaseName, \sprintf('"%s" has %d ranks at most, not %d.', $purchaseName, $purchase->maxRanks, $rank));
            }

            foreach ($purchase->requires as $required) {
                if (0 === $build->rank($required)) {
                    $problems[] = new Problem(Flaw::Unmet, $purchaseName, \sprintf('"%s" requires "%s".', $purchaseName, $required));
                }
            }
        }

        if (!$draft->isTrial() && !$this->catalog->refunds) {
            foreach ($this->applied->ranks as $purchaseName => $rank) {
                if ($build->rank($purchaseName) < $rank) {
                    $problems[] = new Problem(Flaw::Refund, $purchaseName, \sprintf('"%s" keeps the %d ranks applied: the game does not refund.', $purchaseName, $rank));
                }
            }
        }

        $budget = $draft->trialBudget ?? $experience;
        $cost = $build->cost($this->catalog);

        if ($cost > $budget) {
            $problems[] = new Problem(Flaw::OverBudget, null, \sprintf('The build costs %d, more than the %d experience it spends.', $cost, $budget));
        }

        return $problems;
    }

    /**
     * The game master applies the draft: its build becomes the character's, and the draft is gone; the other drafts
     * stay, to be checked against the new build.
     *
     * @throws InvalidProgression when there is no such draft
     * @throws DraftRefused       when the draft is a trial character or does not hold together
     */
    public function apply(string $name, int $experience, ResourceReference $by, DateTimeImmutable $at): self
    {
        $draft = $this->draft($name);

        if ($draft->isTrial()) {
            throw DraftRefused::trial($name);
        }

        $problems = $this->problems($name, $experience);

        if ([] !== $problems) {
            throw DraftRefused::flawed($name, $problems);
        }

        $drafts = $this->drafts;
        unset($drafts[$name]);

        return new self($this->catalog, $this->subject, $draft->build, new Application($name, $draft->version, $by, $at), $drafts);
    }
}
