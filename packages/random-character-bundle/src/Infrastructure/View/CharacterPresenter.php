<?php

declare(strict_types=1);

namespace Tilttek\RandomCharacterBundle\Infrastructure\View;

use Symfony\Contracts\Translation\TranslatorInterface;
use Tilttek\Generator\Generator;
use Tilttek\RandomCharacter\CreationRules;
use Tilttek\RandomCharacter\Exception\InvalidEdit;
use Tilttek\RandomCharacter\Exception\InvalidRules;
use Tilttek\RandomCharacter\Exception\RollFailed;
use Tilttek\RandomCharacter\FieldKind;
use Tilttek\RandomCharacter\RandomCharacter;
use Tilttek\RpgSystems\Attribute;
use Tilttek\RpgSystems\Attribution\AttributionRenderer;
use Tilttek\RpgSystems\Exception\UnknownRecord;
use Tilttek\RpgSystems\GameSystem;
use Tilttek\RpgSystems\Provenance;
use Tilttek\RpgSystems\Systems;

/**
 * Turns a character rolled by its rules into what the page shows, in the language of the page: the names of the
 * attributes from the system, the points left, and the sources of the system and of the tables, which their licences
 * often ask to be shown.
 */
final readonly class CharacterPresenter
{
    /** The field that names the character, as `SheetFiller` reads it. */
    private const string NAME = 'name';

    /**
     * @param string $tablesLocale the language of the generators that do not name theirs
     */
    public function __construct(
        private Systems $systems,
        private Generator $generator,
        private Labels $labels,
        private TranslatorInterface $translator,
        private string $tablesLocale = 'en',
        private AttributionRenderer $notices = new AttributionRenderer(),
    ) {
    }

    /**
     * @throws UnknownRecord|InvalidEdit|InvalidRules|RollFailed when the character was not rolled by these rules
     */
    public function present(RandomCharacter $character, CreationRules $rules): CharacterView
    {
        $locale = $this->translator->getLocale();
        $system = $this->systems->get($rules->system);
        $attributes = [];
        $records = [];

        foreach ($rules->stats->attributes ?? [] as $key) {
            $record = $system->attribute($key);
            $records[] = $record;
            $attributes[] = new AttributeView(Wording::of($record->names, $locale) ?? new Wording($key), Wording::of($record->abbreviations, $locale), $character->stat($key));
        }

        $fields = [];

        foreach ($character->fields as $key => $value) {
            $fields[$key] = new FieldView($this->labels->field($key), $value, $this->language($rules, $key, $character, $locale));
        }

        $name = $fields[self::NAME] ?? null;

        return new CharacterView(
            $rules->key,
            $character->seed,
            $name instanceof FieldView && \is_string($name->value) && '' !== trim($name->value) ? new Wording($name->value, $name->lang) : new Wording($this->labels->rules($rules->key)),
            $attributes,
            array_values($fields),
            $rules->stats?->pointBuy?->left($character->stats),
            $character->attributions,
            $this->notices->html($this->sources($system, $records, $locale, $attributes)),
            str_replace('_', '-', $locale),
        );
    }

    /**
     * The language of the generator that gave a field, when it is not that of the page; none for dice.
     *
     * @throws InvalidRules|RollFailed
     */
    private function language(CreationRules $rules, string $key, RandomCharacter $character, string $locale): ?string
    {
        $field = $rules->field($key);

        if (FieldKind::Generated !== $field->kind) {
            return null;
        }

        return Wording::language($this->generator->catalog()->generator($field->generatorFor($character->fields))->locale ?? $this->tablesLocale, $locale);
    }

    /**
     * The sources of what the page shows of the system: the system, the attributes, and the translations of their names,
     * those of another language too when the page falls back on it.
     *
     * @param list<Attribute>     $attributes
     * @param list<AttributeView> $views
     *
     * @return list<Provenance>
     */
    private function sources(GameSystem $system, array $attributes, string $locale, array $views): array
    {
        $sources = [$system->provenance, ...array_map(static fn (Attribute $attribute): Provenance => $attribute->provenance, $attributes)];

        $locale = Wording::locale($locale);
        $shown = [$locale, explode('_', $locale)[0]];

        foreach ($views as $view) {
            foreach ([$view->name->lang, $view->abbreviation?->lang] as $lang) {
                if (null !== $lang) {
                    $shown[] = Wording::locale($lang);
                }
            }
        }

        foreach (array_unique($shown) as $translated) {
            $sources = [...$sources, ...$system->translationSources[$translated] ?? []];
        }

        return $sources;
    }
}
