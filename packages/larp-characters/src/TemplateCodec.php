<?php

declare(strict_types=1);

namespace Tilttek\LarpCharacters;

use Tilttek\LarpCharacters\Exception\InvalidLarpCharacters;
use Tilttek\LarpCharacters\Exception\UnknownField;

/**
 * The stored form of a sheet template, in plain values a JSON column or a file keeps. Each type of field has its own
 * keys; reading checks every key and every value, and says where a refused value lies.
 *
 * ```
 * ['version' => 1, 'game' => 'passes', 'template' => 3, 'sections' => [[
 *     'key' => 'identity', 'title' => 'Identity', 'fields' => [
 *         ['key' => 'faction', 'label' => 'Faction', 'type' => 'choice', 'required' => true, 'visibility' => 'player',
 *          'options' => ['North', 'South']],
 *         ['key' => 'secret', 'label' => 'Secret', 'type' => 'long-text', 'required' => false, 'visibility' => 'team',
 *          'max_length' => 10000],
 *     ],
 * ]]]
 * ```
 *
 * A text and a long text add `max_length`, a number `min` and `max`, a choice and its picks `options`, a list
 * `max_items` and `max_length`; yes or no adds nothing. A template whose choices require one another adds
 * `requirements`.
 */
final readonly class TemplateCodec
{
    public const int VERSION = 1;

    private const array KEYS = ['version', 'game', 'template', 'sections'];

    private const array SECTION_KEYS = ['key', 'title', 'fields'];

    private const array REQUIREMENT_KEYS = ['field', 'option', 'needs', 'options'];

    private const array FIELD_KEYS = ['key', 'label', 'type', 'required', 'visibility'];

    /**
     * @return array{version: int, game: string, template: int, sections: list<array<string, mixed>>, requirements?: list<array{field: string, option: string, needs: string, options: list<string>}>}
     */
    public function toArray(SheetTemplate $template): array
    {
        $data = [
            'version' => self::VERSION,
            'game' => $template->game,
            'template' => $template->version,
            'sections' => array_map(fn (Section $section): array => [
                'key' => $section->key,
                'title' => $section->title,
                'fields' => array_map($this->field(...), $section->fields),
            ], $template->sections),
        ];

        if ([] !== $template->requirements) {
            $data['requirements'] = array_map(static fn (Requirement $requirement): array => [
                'field' => $requirement->field,
                'option' => $requirement->option,
                'needs' => $requirement->needs,
                'options' => $requirement->options,
            ], $template->requirements);
        }

        return $data;
    }

    /**
     * @param array<mixed> $data
     *
     * @throws InvalidLarpCharacters when the form is not one this version writes, or holds a value the library refuses
     */
    public function fromArray(array $data): SheetTemplate
    {
        // The forms written before the requirements have no such key.
        Stored::keys($data, \array_key_exists('requirements', $data) ? [...self::KEYS, 'requirements'] : self::KEYS, 'template');

        if (self::VERSION !== $data['version']) {
            throw InvalidLarpCharacters::at('version', \sprintf('the stored form is version %d.', self::VERSION));
        }

        $sections = [];

        foreach (Stored::list($data['sections'], 'sections') as $index => $value) {
            $sections[] = $this->section($value, \sprintf('sections[%d]', $index));
        }

        $template = Stored::wrapped('template', static fn (): SheetTemplate => SheetTemplate::of(Stored::string($data['game'], 'game'), Stored::int($data['template'], 'template'), ...$sections));
        $requirements = [];

        foreach (Stored::list($data['requirements'] ?? [], 'requirements') as $index => $value) {
            $requirements[] = $this->requirement($value, \sprintf('requirements[%d]', $index));
        }

        try {
            return $template->withRequirements(...$requirements);
        } catch (InvalidLarpCharacters|UnknownField $refusal) {
            throw InvalidLarpCharacters::at('requirements', $refusal->getMessage());
        }
    }

    private function requirement(mixed $value, string $place): Requirement
    {
        $value = Stored::map($value, $place);
        Stored::keys($value, self::REQUIREMENT_KEYS, $place);

        return Stored::wrapped($place, static fn (): Requirement => Requirement::of(
            Stored::string($value['field'], $place.'.field'),
            Stored::string($value['option'], $place.'.option'),
            Stored::string($value['needs'], $place.'.needs'),
            ...Stored::strings($value['options'], $place.'.options'),
        ));
    }

    /**
     * @return array<string, mixed>
     */
    private function field(Field $field): array
    {
        return [
            'key' => $field->key,
            'label' => $field->label,
            'type' => $field->type->value,
            'required' => $field->required,
            'visibility' => $field->visibility->value,
            ...match ($field->type) {
                FieldType::Text, FieldType::LongText => ['max_length' => $field->maxLength],
                FieldType::Number => ['min' => $field->min, 'max' => $field->max],
                FieldType::Choice, FieldType::Choices => ['options' => $field->options],
                FieldType::YesNo => [],
                FieldType::List => ['max_items' => $field->maxItems, 'max_length' => $field->maxLength],
            },
        ];
    }

    private function section(mixed $value, string $place): Section
    {
        $value = Stored::map($value, $place);
        Stored::keys($value, self::SECTION_KEYS, $place);
        $fields = [];

        foreach (Stored::list($value['fields'], $place.'.fields') as $index => $field) {
            $fields[] = $this->readField($field, \sprintf('%s.fields[%d]', $place, $index));
        }

        return Stored::wrapped($place, static fn (): Section => Section::of(Stored::string($value['key'], $place.'.key'), Stored::string($value['title'], $place.'.title'), ...$fields));
    }

    private function readField(mixed $value, string $place): Field
    {
        $value = Stored::map($value, $place);
        $type = FieldType::tryFrom(\is_string($value['type'] ?? null) ? $value['type'] : '') ?? throw InvalidLarpCharacters::at($place.'.type', \sprintf('one of %s.', implode(', ', array_map(static fn (FieldType $type): string => $type->value, FieldType::cases()))));
        $extra = match ($type) {
            FieldType::Text, FieldType::LongText => ['max_length'],
            FieldType::Number => ['min', 'max'],
            FieldType::Choice, FieldType::Choices => ['options'],
            FieldType::YesNo => [],
            FieldType::List => ['max_items', 'max_length'],
        };
        Stored::keys($value, [...self::FIELD_KEYS, ...$extra], $place);
        $visibility = Visibility::tryFrom(\is_string($value['visibility']) ? $value['visibility'] : '') ?? throw InvalidLarpCharacters::at($place.'.visibility', '"player" or "team".');
        $required = \is_bool($value['required']) ? $value['required'] : throw InvalidLarpCharacters::at($place.'.required', 'true or false.');

        return Stored::wrapped($place, static function () use ($value, $place, $type, $visibility, $required): Field {
            $key = Stored::string($value['key'], $place.'.key');
            $label = Stored::string($value['label'], $place.'.label');
            $field = match ($type) {
                FieldType::Text => Field::text($key, $label, Stored::int($value['max_length'], $place.'.max_length')),
                FieldType::LongText => Field::longText($key, $label, Stored::int($value['max_length'], $place.'.max_length')),
                FieldType::Number => Field::number($key, $label, Stored::int($value['min'], $place.'.min'), Stored::int($value['max'], $place.'.max')),
                FieldType::Choice => Field::choice($key, $label, Stored::strings($value['options'], $place.'.options')),
                FieldType::Choices => Field::choices($key, $label, Stored::strings($value['options'], $place.'.options')),
                FieldType::YesNo => Field::yesNo($key, $label),
                FieldType::List => Field::list($key, $label, Stored::int($value['max_items'], $place.'.max_items'), Stored::int($value['max_length'], $place.'.max_length')),
            };

            return $field->required($required)->withVisibility($visibility);
        });
    }
}
