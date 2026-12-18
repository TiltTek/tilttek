<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Exception\UnknownField;

/**
 * The sheet a game declares: its sections and their fields, in the order they are printed, under the identifier of the
 * game and a version. Each game declares its own fields, as articy:draft types its entities, rather than filling a
 * fixed schema; a new version of the template is a new value, and the characters move to it by `Character::rebasedOn()`.
 */
final readonly class SheetTemplate
{
    public const int MAX_SECTIONS = 50;

    public const int MAX_FIELDS = 300;

    public const int MAX_VERSION = 1_000_000;

    /**
     * @param list<Section>        $sections
     * @param array<string, Field> $fields
     */
    private function __construct(
        public string $game,
        public int $version,
        public array $sections,
        private array $fields,
    ) {
    }

    /**
     * @throws InvalidLarpCharacters when the game or the version is out of its shape, there are no sections or too
     *                               many, too many fields, or a key twice
     */
    public static function of(string $game, int $version, Section ...$sections): self
    {
        Text::identifier($game, 'A game identifier');

        if ($version < 1 || $version > self::MAX_VERSION) {
            throw InvalidLarpCharacters::because(\sprintf('The version of a sheet template is 1 to %d.', self::MAX_VERSION));
        }

        if ([] === $sections || \count($sections) > self::MAX_SECTIONS) {
            throw InvalidLarpCharacters::because(\sprintf('A sheet template holds 1 to %d sections.', self::MAX_SECTIONS));
        }

        $keys = [];
        $fields = [];

        foreach ($sections as $section) {
            if (isset($keys[$section->key])) {
                throw InvalidLarpCharacters::because(\sprintf('The sheet template of "%s" has the section "%s" twice.', $game, $section->key));
            }

            $keys[$section->key] = $section->key;

            foreach ($section->fields as $field) {
                if (isset($fields[$field->key])) {
                    throw InvalidLarpCharacters::because(\sprintf('The sheet template of "%s" has the field "%s" twice.', $game, $field->key));
                }

                $fields[$field->key] = $field;
            }
        }

        if (\count($fields) > self::MAX_FIELDS) {
            throw InvalidLarpCharacters::because(\sprintf('A sheet template holds %d fields at most.', self::MAX_FIELDS));
        }

        return new self($game, $version, array_values($sections), $fields);
    }

    /**
     * @throws UnknownField when the template declares no such field
     */
    public function field(string $key): Field
    {
        return $this->fields[$key] ?? throw UnknownField::named($this->game, $key);
    }

    public function has(string $key): bool
    {
        return isset($this->fields[$key]);
    }

    /**
     * Every field, in the order they are printed.
     *
     * @return list<Field>
     */
    public function fields(): array
    {
        return array_values($this->fields);
    }

    /**
     * The same game at the same version: the template a character was written against.
     */
    public function isSameAs(self $other): bool
    {
        return $this->game === $other->game && $this->version === $other->version;
    }

    /**
     * A character of this game, without values yet.
     *
     * @throws InvalidLarpCharacters when the identifier, the name or the player is out of its shape
     */
    public function character(string $id, string $name, ?string $player = null): Character
    {
        return Character::of($this, $id, $name, $player);
    }

    /**
     * A character built from values written against another version of the template: each value this template holds
     * is kept, each other one set aside with its reason, never dropped unseen.
     *
     * @param array<mixed> $values
     *
     * @throws InvalidLarpCharacters when the identifier, the name or the player is out of its shape
     */
    public function rebase(string $id, string $name, ?string $player, array $values): Rebase
    {
        $character = $this->character($id, $name, $player);
        $setAside = [];

        foreach ($values as $key => $value) {
            $key = (string) $key;

            if (!$this->has($key)) {
                $setAside[] = new SetAside($key, $value, \sprintf('The sheet template of "%s" declares no field "%s".', $this->game, Text::shown($key)));

                continue;
            }

            try {
                $character = $character->with($key, $value);
            } catch (InvalidLarpCharacters $invalidLarpCharacters) {
                $setAside[] = new SetAside($key, $value, $invalidLarpCharacters->getMessage());
            }
        }

        return new Rebase($character, $setAside);
    }
}
