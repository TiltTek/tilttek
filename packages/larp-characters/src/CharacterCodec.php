<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;

/**
 * The stored form of a character, in plain values a JSON column or a file keeps: the game and the version of the
 * template it was written against, and its values by key. `fromArray()` reads it with that template and refuses any
 * value it does not hold; `rebase()` reads it with another version and sets such values aside.
 *
 * ```
 * ['version' => 1, 'game' => 'passes', 'template' => 3, 'id' => 'aldric', 'name' => 'Aldric the Grey',
 *  'player' => 'Marie' | null, 'values' => ['faction' => 'North', 'hit-points' => 3, 'skills' => ['Herbalism']]]
 * ```
 */
final readonly class CharacterCodec
{
    public const int VERSION = 1;

    private const array KEYS = ['version', 'game', 'template', 'id', 'name', 'player', 'values'];

    /**
     * @return array{version: int, game: string, template: int, id: string, name: string, player: ?string, values: array<string, string|int|bool|list<string>>}
     */
    public function toArray(Character $character): array
    {
        return [
            'version' => self::VERSION,
            'game' => $character->template->game,
            'template' => $character->template->version,
            'id' => $character->id,
            'name' => $character->name,
            'player' => $character->player,
            'values' => $character->values(),
        ];
    }

    /**
     * @param array<mixed> $data
     *
     * @throws InvalidLarpCharacters when the form is not one this version writes, was written against another game or
     *                               another version of the template, or holds a value the template refuses
     */
    public function fromArray(array $data, SheetTemplate $template): Character
    {
        $values = $this->checked($data, $template);

        if ($template->version !== $data['template']) {
            throw InvalidLarpCharacters::at('template', \sprintf('the character was written against another version than %d: rebase it.', $template->version));
        }

        $character = $this->character($data, $template);
        $accepted = [];

        foreach ($values as $key => $value) {
            $key = (string) $key;
            $place = \sprintf('values.%s', Text::shown($key));

            if (!$template->has($key)) {
                throw InvalidLarpCharacters::at($place, \sprintf('the sheet template of "%s" declares no such field.', $template->game));
            }

            $accepted[$key] = Stored::wrapped($place, static fn (): string|int|bool|array => $template->field($key)->accept($value));
        }

        return Stored::wrapped('values', static fn (): Character => $character->withValues($accepted));
    }

    /**
     * The character read with a template of its game, at any version: the values it holds are kept, the others set
     * aside.
     *
     * @param array<mixed> $data
     *
     * @throws InvalidLarpCharacters when the form is not one this version writes, or was written for another game
     */
    public function rebase(array $data, SheetTemplate $template): Rebase
    {
        $values = $this->checked($data, $template);
        Stored::int($data['template'], 'template');
        $character = $this->character($data, $template);

        return $template->rebase($character->id, $character->name, $character->player, $values);
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private function checked(array $data, SheetTemplate $template): array
    {
        Stored::keys($data, self::KEYS, 'character');

        if (self::VERSION !== $data['version']) {
            throw InvalidLarpCharacters::at('version', \sprintf('the stored form is version %d.', self::VERSION));
        }

        if ($template->game !== $data['game']) {
            throw InvalidLarpCharacters::at('game', \sprintf('the character is read with the template of "%s".', $template->game));
        }

        return Stored::map($data['values'], 'values');
    }

    /**
     * @param array<mixed> $data
     */
    private function character(array $data, SheetTemplate $template): Character
    {
        $id = Stored::string($data['id'], 'id');
        $name = Stored::string($data['name'], 'name');
        $player = Stored::nullableString($data['player'], 'player');

        return Stored::wrapped('character', static fn (): Character => $template->character($id, $name, $player));
    }
}
