<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * An option of the sheet that asks for another one: such a spell for such a class. A character holds `$option` in
 * `$field` only while it holds one of `$options` in `$needs`. Several requirements of one option must all be met.
 */
final readonly class Requirement
{
    /**
     * @param list<string> $options
     */
    private function __construct(
        public string $field,
        public string $option,
        public string $needs,
        public array $options,
    ) {
    }

    /**
     * The template checks that both fields offer these options, in `SheetTemplate::withRequirements()`.
     *
     * @throws InvalidLarpCharacters when no option is needed
     */
    public static function of(string $field, string $option, string $needs, string ...$options): self
    {
        if ([] === $options) {
            throw InvalidLarpCharacters::because(\sprintf('The requirement of option "%s" of field "%s" names at least one option.', Text::shown($option), Text::shown($field)));
        }

        return new self($field, $option, $needs, array_values(array_unique($options)));
    }

    /**
     * Whether these values, by field key, keep to the requirement.
     *
     * @param array<string|int|bool|list<string>> $values
     */
    public function isMetBy(array $values): bool
    {
        return !\in_array($this->option, $this->picked($values, $this->field), true)
            || [] !== array_intersect($this->options, $this->picked($values, $this->needs));
    }

    /**
     * The refusal of values that do not meet it.
     */
    public function reason(): string
    {
        return \sprintf('Field "%s" holds "%s" only with one of these in field "%s": %s.', $this->field, $this->option, $this->needs, Text::shown(implode(', ', $this->options)));
    }

    /**
     * @param array<string|int|bool|list<string>> $values
     *
     * @return list<string|int|bool>
     */
    private function picked(array $values, string $key): array
    {
        $value = $values[$key] ?? [];

        return \is_array($value) ? $value : [$value];
    }
}
