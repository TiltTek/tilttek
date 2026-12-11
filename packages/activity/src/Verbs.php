<?php

declare(strict_types=1);

namespace Tilttek\Activity;

use Tilttek\Activity\Exception\InvalidActivity;
use Tilttek\Activity\Exception\UnknownVerb;

/**
 * The verbs an application declares, as patterns, and the rules some of them follow. No pattern lets every verb
 * through; with patterns, a verb none of them matches is refused before it is recorded. A rule declares its pattern
 * too: declaring a single rule makes every other verb undeclared, unless `*` or its own pattern is declared as well.
 */
final readonly class Verbs
{
    /**
     * @var list<VerbPattern>
     */
    public array $patterns;

    /**
     * @var list<VerbRule>
     */
    public array $rules;

    public function __construct(VerbPattern|VerbRule ...$declared)
    {
        $patterns = [];
        $rules = [];

        foreach ($declared as $item) {
            if ($item instanceof VerbRule) {
                if (array_any($rules, static fn (VerbRule $rule): bool => $rule->pattern->value === $item->pattern->value)) {
                    throw InvalidActivity::because(\sprintf('The verb "%s" has two rules.', $item->pattern->value));
                }

                $rules[] = $item;
                $item = $item->pattern;
            }

            $patterns[$item->value] = $item;
        }

        $this->patterns = array_values($patterns);
        $this->rules = $rules;
    }

    /**
     * @param array<array-key, string>                  $patterns
     * @param array<array-key, array<array-key, mixed>> $rules    the settings of `VerbRule::fromArray()`, by pattern
     */
    public static function of(array $patterns, array $rules = []): self
    {
        $declared = array_map(VerbPattern::fromString(...), $patterns);

        foreach ($rules as $pattern => $values) {
            $declared[] = VerbRule::fromArray((string) $pattern, $values);
        }

        return new self(...$declared);
    }

    /**
     * The verbs as `of()` reads them back, for an export: the patterns without a rule, and the rules by pattern.
     *
     * @return array{verbs: list<string>, rules: array<string, array{source: string, min: int, max: int, measure: bool, max_step: ?int}>}
     */
    public function toArray(): array
    {
        $rules = [];

        foreach ($this->rules as $rule) {
            $rules[$rule->pattern->value] = $rule->toArray();
        }

        $verbs = array_map(static fn (VerbPattern $pattern): string => $pattern->value, $this->patterns);

        return ['verbs' => array_values(array_diff($verbs, array_keys($rules))), 'rules' => $rules];
    }

    public function allows(Verb $verb): bool
    {
        if ([] === $this->patterns) {
            return true;
        }

        return array_any($this->patterns, static fn (VerbPattern $pattern): bool => $pattern->matches($verb));
    }

    /**
     * @throws UnknownVerb
     */
    public function check(Verb $verb): void
    {
        if (!$this->allows($verb)) {
            throw UnknownVerb::named($verb);
        }
    }

    /**
     * The rule the verb follows: the most specific one whose pattern matches it, or, when none does, the default —
     * recorded by the server only, any quantity.
     */
    public function ruleFor(Verb $verb): VerbRule
    {
        $matching = array_filter($this->rules, static fn (VerbRule $rule): bool => $rule->pattern->matches($verb));
        usort($matching, static fn (VerbRule $one, VerbRule $other): int => $other->specificity() <=> $one->specificity());

        return $matching[0] ?? new VerbRule(VerbPattern::fromString($verb->value));
    }
}
