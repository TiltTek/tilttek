<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Exception\UnknownField;

/**
 * A character of a game: an identifier, a name, perhaps the name of its player, and the values of the fields its
 * template declares, each checked when it is set. It is immutable: each `with…()` gives a new character.
 */
final readonly class Character
{
    /**
     * @param array<string, string|int|bool|list<string>> $values
     */
    private function __construct(
        public SheetTemplate $template,
        public string $id,
        public string $name,
        public ?string $player,
        private array $values,
    ) {
    }

    /**
     * @throws InvalidLarpCharacters when the identifier, the name or the player is out of its shape
     */
    public static function of(SheetTemplate $template, string $id, string $name, ?string $player = null): self
    {
        Text::identifier($id, 'A character identifier');

        return new self($template, $id, self::name($name), self::player($player), []);
    }

    /**
     * @throws InvalidLarpCharacters when the name is out of its shape
     */
    public function withName(string $name): self
    {
        return new self($this->template, $this->id, self::name($name), $this->player, $this->values);
    }

    /**
     * The name of the player who plays the character, or null while it is not cast.
     *
     * @throws InvalidLarpCharacters when the name is out of its shape
     */
    public function withPlayer(?string $player): self
    {
        return new self($this->template, $this->id, $this->name, self::player($player), $this->values);
    }

    /**
     * @throws UnknownField          when the template declares no such field
     * @throws InvalidLarpCharacters when the field does not hold the value, or a requirement of the template would not be
     *                               met
     */
    public function with(string $key, mixed $value): self
    {
        return $this->withValues([$key => $value]);
    }

    /**
     * Several values set at once, the requirements of the template checked only then: a class and its spells change
     * together, in any order.
     *
     * @param array<mixed> $values by field key
     *
     * @throws UnknownField          when the template declares no such field
     * @throws InvalidLarpCharacters when a field does not hold its value, or a requirement of the template would not be
     *                               met
     */
    public function withValues(array $values): self
    {
        $set = $this->values;

        foreach ($values as $key => $value) {
            $key = (string) $key;
            $set[$key] = $this->template->field($key)->accept($value);
        }

        return $this->holding($set);
    }

    /**
     * @throws UnknownField          when the template declares no such field
     * @throws InvalidLarpCharacters when another value the character holds requires this one
     */
    public function without(string $key): self
    {
        $this->template->field($key);
        $values = $this->values;
        unset($values[$key]);

        return $this->holding($values);
    }

    /**
     * The value of a field, or null when it has none.
     *
     * @return string|int|bool|list<string>|null
     *
     * @throws UnknownField when the template declares no such field
     */
    public function value(string $key): string|int|bool|array|null
    {
        $this->template->field($key);

        return $this->values[$key] ?? null;
    }

    /**
     * The values set, in the order of the template.
     *
     * @return array<string, string|int|bool|list<string>>
     */
    public function values(): array
    {
        $values = [];

        foreach ($this->template->fields() as $field) {
            if (\array_key_exists($field->key, $this->values)) {
                $values[$field->key] = $this->values[$field->key];
            }
        }

        return $values;
    }

    /**
     * The required fields without value, in the order of the template.
     *
     * @return list<Field>
     */
    public function missing(): array
    {
        return array_values(array_filter($this->template->fields(), fn (Field $field): bool => $field->required && !\array_key_exists($field->key, $this->values)));
    }

    /**
     * Every required field has its value: the sheet may be printed.
     */
    public function isComplete(): bool
    {
        return [] === $this->missing();
    }

    /**
     * The character moved to another template of its game, perhaps another version: the values it holds are kept, the
     * others set aside.
     *
     * @throws InvalidLarpCharacters when the template is of another game
     */
    public function rebasedOn(SheetTemplate $template): Rebase
    {
        if ($template->game !== $this->template->game) {
            throw InvalidLarpCharacters::because(\sprintf('Character "%s" is of the game "%s", not "%s".', $this->id, $this->template->game, $template->game));
        }

        return $template->rebase($this->id, $this->name, $this->player, $this->values());
    }

    /**
     * @param array<string, string|int|bool|list<string>> $values
     */
    private function holding(array $values): self
    {
        $unmet = $this->template->unmetBy($values);

        if ($unmet instanceof Requirement) {
            throw InvalidLarpCharacters::because($unmet->reason());
        }

        return new self($this->template, $this->id, $this->name, $this->player, $values);
    }

    private static function name(string $name): string
    {
        return Text::line($name, 'The name of a character');
    }

    private static function player(?string $player): ?string
    {
        return null === $player ? null : Text::line($player, 'The name of a player');
    }
}
