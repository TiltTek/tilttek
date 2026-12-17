<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * One field a game declares on its sheets: a key, a label, a type, whether a sheet is complete without it, and who
 * reads it. A text has a maximum length, a number its bounds, a choice its options, a list its number of lines. It is
 * immutable: each `with…()` or `for…()` gives a new field.
 *
 * Its values are plain PHP values, never empty: a text is not blank, a list holds a line. A field without value is
 * left out of the sheet, not set to an empty value.
 */
final readonly class Field
{
    public const int MAX_LENGTH = 100_000;

    public const int MAX_NUMBER = 1_000_000_000;

    public const int MAX_OPTIONS = 100;

    public const int MAX_ITEMS = 500;

    /**
     * @param list<string> $options
     */
    private function __construct(
        public string $key,
        public string $label,
        public FieldType $type,
        public bool $required,
        public Visibility $visibility,
        public int $maxLength,
        public int $min,
        public int $max,
        public array $options,
        public int $maxItems,
    ) {
    }

    /**
     * One line of text, of at most `$maxLength` characters.
     *
     * @throws InvalidLarpCharacters when the key, the label or the length is out of its shape
     */
    public static function text(string $key, string $label, int $maxLength = 200): self
    {
        return self::make($key, $label, FieldType::Text, maxLength: $maxLength);
    }

    /**
     * A text on several lines, of at most `$maxLength` characters.
     *
     * @throws InvalidLarpCharacters when the key, the label or the length is out of its shape
     */
    public static function longText(string $key, string $label, int $maxLength = 10_000): self
    {
        return self::make($key, $label, FieldType::LongText, maxLength: $maxLength);
    }

    /**
     * A whole number from `$min` to `$max`, both within a billion of zero.
     *
     * @throws InvalidLarpCharacters when the key or the label is out of its shape, or the bounds are out of order or
     *                               of range
     */
    public static function number(string $key, string $label, int $min = 0, int $max = self::MAX_NUMBER): self
    {
        if ($min < -self::MAX_NUMBER || $max > self::MAX_NUMBER || $min > $max) {
            throw InvalidLarpCharacters::because(\sprintf('Field "%s" has bounds in order, within %d of zero.', $key, self::MAX_NUMBER));
        }

        return self::make($key, $label, FieldType::Number, min: $min, max: $max);
    }

    /**
     * One option of `$options`: 1 to 100 distinct lines of at most 100 characters.
     *
     * @param list<string> $options
     *
     * @throws InvalidLarpCharacters when the key, the label or the options are out of their shape
     */
    public static function choice(string $key, string $label, array $options): self
    {
        return self::make($key, $label, FieldType::Choice, options: $options);
    }

    /**
     * Some options of `$options`, each at most once, kept in the order of the options.
     *
     * @param list<string> $options
     *
     * @throws InvalidLarpCharacters when the key, the label or the options are out of their shape
     */
    public static function choices(string $key, string $label, array $options): self
    {
        return self::make($key, $label, FieldType::Choices, options: $options);
    }

    /**
     * Yes or no.
     *
     * @throws InvalidLarpCharacters when the key or the label is out of its shape
     */
    public static function yesNo(string $key, string $label): self
    {
        return self::make($key, $label, FieldType::YesNo);
    }

    /**
     * 1 to `$maxItems` lines, each of at most `$maxLength` characters.
     *
     * @throws InvalidLarpCharacters when the key, the label, the number of lines or the length is out of its shape
     */
    public static function list(string $key, string $label, int $maxItems = 20, int $maxLength = 200): self
    {
        if ($maxItems < 1 || $maxItems > self::MAX_ITEMS) {
            throw InvalidLarpCharacters::because(\sprintf('Field "%s" holds 1 to %d lines at most.', $key, self::MAX_ITEMS));
        }

        return self::make($key, $label, FieldType::List, maxLength: $maxLength, maxItems: $maxItems);
    }

    /**
     * A field without which a sheet is not complete, and not printed unless the batch says so.
     */
    public function required(bool $required = true): self
    {
        return new self($this->key, $this->label, $this->type, $required, $this->visibility, $this->maxLength, $this->min, $this->max, $this->options, $this->maxItems);
    }

    /**
     * A field the organisers read, left out of the player's copy.
     */
    public function forTeam(): self
    {
        return $this->withVisibility(Visibility::Team);
    }

    public function withVisibility(Visibility $visibility): self
    {
        return new self($this->key, $this->label, $this->type, $this->required, $visibility, $this->maxLength, $this->min, $this->max, $this->options, $this->maxItems);
    }

    /**
     * @throws InvalidLarpCharacters when the label is out of its shape
     */
    public function withLabel(string $label): self
    {
        return new self($this->key, Text::line($label, \sprintf('The label of field "%s"', $this->key)), $this->type, $this->required, $this->visibility, $this->maxLength, $this->min, $this->max, $this->options, $this->maxItems);
    }

    /**
     * The value checked, and put in its canonical form: the options picked in the order of the options.
     *
     * @return string|int|bool|list<string>
     *
     * @throws InvalidLarpCharacters when the value is not one this field holds
     */
    public function accept(mixed $value): string|int|bool|array
    {
        return match ($this->type) {
            FieldType::Text => \is_string($value) && Text::isLine($value, $this->maxLength) ? $value : throw $this->refused(\sprintf('one line of 1 to %d characters, not blank', $this->maxLength)),
            FieldType::LongText => \is_string($value) && Text::isText($value, $this->maxLength) ? $value : throw $this->refused(\sprintf('a text of 1 to %d characters, not blank', $this->maxLength)),
            FieldType::Number => \is_int($value) && $value >= $this->min && $value <= $this->max ? $value : throw $this->refused(\sprintf('a whole number from %d to %d', $this->min, $this->max)),
            FieldType::Choice => \is_string($value) && \in_array($value, $this->options, true) ? $value : throw $this->refused('one of its options'),
            FieldType::Choices => $this->picks($value),
            FieldType::YesNo => \is_bool($value) ? $value : throw $this->refused('true or false'),
            FieldType::List => $this->lines($value),
        };
    }

    /**
     * @param list<string> $options
     */
    private static function make(string $key, string $label, FieldType $type, int $maxLength = 0, int $min = 0, int $max = 0, array $options = [], int $maxItems = 1): self
    {
        Text::identifier($key, 'A field key');
        Text::line($label, \sprintf('The label of field "%s"', $key));

        if (\in_array($type, [FieldType::Text, FieldType::LongText, FieldType::List], true) && ($maxLength < 1 || $maxLength > self::MAX_LENGTH)) {
            throw InvalidLarpCharacters::because(\sprintf('Field "%s" holds texts of 1 to %d characters at most.', $key, self::MAX_LENGTH));
        }

        if (\in_array($type, [FieldType::Choice, FieldType::Choices], true)) {
            self::options($key, $options);
        }

        return new self($key, $label, $type, false, Visibility::Player, $maxLength, $min, $max, $options, $maxItems);
    }

    /**
     * @param list<string> $options
     */
    private static function options(string $key, array $options): void
    {
        if ([] === $options || \count($options) > self::MAX_OPTIONS) {
            throw InvalidLarpCharacters::because(\sprintf('Field "%s" has a list of 1 to %d options.', $key, self::MAX_OPTIONS));
        }

        $seen = [];

        foreach ($options as $option) {
            Text::line($option, \sprintf('An option of field "%s"', $key), 100);

            if (isset($seen[$option])) {
                throw InvalidLarpCharacters::because(\sprintf('Field "%s" has the option "%s" twice.', $key, $option));
            }

            $seen[$option] = $option;
        }
    }

    /**
     * @return list<string>
     */
    private function picks(mixed $value): array
    {
        $refused = $this->refused('a list of its options, each once, at least one');

        if (!\is_array($value) || [] === $value || !array_is_list($value)) {
            throw $refused;
        }

        $picked = array_values(array_filter($this->options, static fn (string $option): bool => \in_array($option, $value, true)));

        if (\count($picked) !== \count($value)) {
            throw $refused;
        }

        return $picked;
    }

    /**
     * @return list<string>
     */
    private function lines(mixed $value): array
    {
        $refused = $this->refused(\sprintf('a list of 1 to %d lines of 1 to %d characters, not blank', $this->maxItems, $this->maxLength));

        if (!\is_array($value) || [] === $value || \count($value) > $this->maxItems || !array_is_list($value)) {
            throw $refused;
        }

        foreach ($value as $line) {
            if (!\is_string($line) || !Text::isLine($line, $this->maxLength)) {
                throw $refused;
            }
        }

        return $value;
    }

    private function refused(string $expected): InvalidLarpCharacters
    {
        return InvalidLarpCharacters::because(\sprintf('Field "%s" holds %s.', $this->key, $expected));
    }
}
