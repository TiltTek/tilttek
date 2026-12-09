<?php

declare(strict_types=1);

namespace Tilttek\LarpCheckin;

use Phil\Checkin\CheckpointId;
use Phil\Checkin\Exception\InvalidCheckin;
use Tilttek\LarpCheckin\Exception\InvalidLarpCheckin;

/**
 * The entry rules of each checkpoint of a game — the main gate, the camp of a faction, the team's tent — as the
 * admission rules of `phil/checkin-bundle`, through `CheckinBundle\RulebookAdmissionRules`: each checkpoint named here is
 * guarded by its {@see EntryRules}, and one not named admits on the admission policy alone. The team edits them as values, never
 * as expressions, and stores them with {@see self::toArray()}.
 *
 * Immutable.
 */
final readonly class EntryRulebook
{
    /** The most checkpoints a rulebook guards. */
    public const int MAX_CHECKPOINTS = 100;

    /** The version of the stored form. */
    public const int VERSION = 1;

    /**
     * @param array<array-key, EntryRules> $checkpoints the rules by checkpoint name, a numeric name kept as an integer key
     */
    private function __construct(
        private array $checkpoints,
    ) {
    }

    /**
     * A rulebook that guards no checkpoint.
     */
    public static function empty(): self
    {
        return new self([]);
    }

    /**
     * The rulebook read back from {@see self::toArray()}, each key checked.
     *
     * @param array<mixed> $stored
     *
     * @throws InvalidLarpCheckin when the form is not one a rulebook writes
     */
    public static function fromArray(array $stored): self
    {
        if (['version', 'checkpoints'] !== array_keys($stored) || self::VERSION !== $stored['version']) {
            throw InvalidLarpCheckin::at('rulebook', \sprintf('a map of version %d and checkpoints, in this order.', self::VERSION));
        }

        if (!\is_array($stored['checkpoints']) || !array_is_list($stored['checkpoints'])) {
            throw InvalidLarpCheckin::at('checkpoints', 'a list of checkpoints and their entry rules.');
        }

        $rulebook = self::empty();

        foreach ($stored['checkpoints'] as $index => $entry) {
            $place = \sprintf('checkpoints[%d]', $index);

            if (!\is_array($entry) || ['checkpoint', 'rules'] !== array_keys($entry) || !\is_string($entry['checkpoint']) || !\is_array($entry['rules'])) {
                throw InvalidLarpCheckin::at($place, 'a map of checkpoint and rules, in this order.');
            }

            if ($rulebook->rulesOfName($entry['checkpoint']) instanceof EntryRules) {
                throw InvalidLarpCheckin::at($place.'.checkpoint', 'a checkpoint named once.');
            }

            $rulebook = $rulebook->with($entry['checkpoint'], EntryRules::fromArray($entry['rules'], $place.'.rules'), $place.'.checkpoint');
        }

        return $rulebook;
    }

    /**
     * The rulebook with a checkpoint guarded by these rules, in place of those it had.
     *
     * @throws InvalidLarpCheckin when the name is not a checkpoint's, or the rulebook already guards {@see self::MAX_CHECKPOINTS}
     */
    public function with(string $checkpoint, EntryRules $rules, string $place = 'checkpoint'): self
    {
        try {
            $name = CheckpointId::of($checkpoint)->value;
        } catch (InvalidCheckin $invalidCheckin) {
            throw InvalidLarpCheckin::at($place, $invalidCheckin->getMessage());
        }

        if (!isset($this->checkpoints[$name]) && \count($this->checkpoints) >= self::MAX_CHECKPOINTS) {
            throw InvalidLarpCheckin::at($place, \sprintf('a rulebook guards %d checkpoints at most.', self::MAX_CHECKPOINTS));
        }

        $checkpoints = $this->checkpoints;
        $checkpoints[$name] = $rules;

        return new self($checkpoints);
    }

    /**
     * The rulebook without the rules of a checkpoint, which then admits on the admission policy alone.
     */
    public function without(string $checkpoint): self
    {
        $checkpoints = $this->checkpoints;
        unset($checkpoints[$checkpoint]);

        return new self($checkpoints);
    }

    /**
     * The rules of a checkpoint, or null for one the rulebook does not guard.
     */
    public function rulesOf(CheckpointId $checkpoint): ?EntryRules
    {
        return $this->rulesOfName($checkpoint->value);
    }

    /**
     * The expression of a checkpoint, as phil/checkin-bundle evaluates it, or null for one the rulebook does not guard.
     */
    public function ruleFor(CheckpointId $checkpoint): ?string
    {
        return $this->rulesOf($checkpoint)?->expression();
    }

    /**
     * The names of the checkpoints guarded, in the order they were first given.
     *
     * @return list<string>
     */
    public function checkpoints(): array
    {
        return array_map(strval(...), array_keys($this->checkpoints));
    }

    /**
     * The rulebook as values a store keeps.
     *
     * @return array{version: int, checkpoints: list<array{checkpoint: string, rules: array{rules_quiz: bool, waiver: bool, adult: bool, roles: list<string>|null, factions: list<string>|null}}>}
     */
    public function toArray(): array
    {
        $checkpoints = [];

        foreach ($this->checkpoints as $name => $rules) {
            $checkpoints[] = ['checkpoint' => (string) $name, 'rules' => $rules->toArray()];
        }

        return ['version' => self::VERSION, 'checkpoints' => $checkpoints];
    }

    private function rulesOfName(string $checkpoint): ?EntryRules
    {
        return $this->checkpoints[$checkpoint] ?? null;
    }
}
